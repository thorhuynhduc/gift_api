<?php

namespace App\Services;

use App\Exceptions\DeepSeekUnavailableException;
use Core\Enums\Language;
use Core\Models\Category;
use Core\Models\ColorTone;
use Core\Models\Material;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Nút "Phân tích bằng AI" ở form sản phẩm: đọc ảnh → công thức + tên + mô tả + gợi ý danh mục /
 * tông màu / chất liệu, rồi dịch tên và mô tả sang các ngôn ngữ của website.
 *
 * Chỉ TRẢ GỢI Ý, không ghi gì vào DB. Loài hoa AI thấy mà kho chưa có trả về id = null; chúng
 * chỉ được tạo (giá 0, chưa ảnh) khi người dùng bấm Lưu sản phẩm — xem IngredientCatalog::findOrCreate.
 * Hai lần gọi DeepSeek: đọc ảnh (chậm, ~1–2 phút) rồi dịch chữ (nhanh), nên phải chạy nền (AnalyzeProductJob).
 */
class ProductAiAssistant
{
    public const LANG_NAMES = ['en' => 'English', 'ko' => 'Korean', 'zh' => 'Simplified Chinese', 'ru' => 'Russian', 'ja' => 'Japanese', 'es' => 'Spanish'];

    /**
     * @return array{
     *   recipe: array<int, array{id:?int,name:string,quantity:int,unit:string,aliases:string}>,
     *   name: string, short_description: string, description: string,
     *   translations: array<string,string>,
     *   category_ids: int[], color_tone_ids: int[], material_id: ?int
     * }
     */
    public function run(string $imageUrl): array
    {
        $catalog = IngredientCatalog::load();
        $categories = Category::where('status', 'active')->get(['id', 'name']);
        $tones = ColorTone::where('status', 'active')->get(['id', 'name']);
        $materials = Material::where('status', 'active')->get(['id', 'name']);

        $raw = $this->ask([
            ['type' => 'text', 'text' => $this->visionPrompt($catalog, $categories->pluck('name'), $tones->pluck('name'), $materials->pluck('name'))],
            ['type' => 'image_url', 'image_url' => ['url' => $imageUrl]],
        ], 0.0, 240);
        $data = self::parseObject($raw);

        $recipe = self::cleanRecipe($data['recipe'] ?? []);
        if ($recipe === []) {
            throw new RuntimeException('AI không nhận ra loài hoa nào trong ảnh');
        }

        $out = [
            'recipe' => $catalog->resolveRecipe($recipe),
            'name' => trim((string) ($data['name'] ?? '')),
            'short_description' => trim((string) ($data['short_description'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
            'translations' => [],
            'category_ids' => self::idsByName($categories, (array) ($data['categories'] ?? [])),
            'color_tone_ids' => self::idsByName($tones, (array) ($data['color_tones'] ?? [])),
            'material_id' => self::idsByName($materials, [(string) ($data['material'] ?? '')])[0] ?? null,
        ];

        if ($out['name'] !== '' || $out['short_description'] !== '' || $out['description'] !== '') {
            // Dịch hỏng thì vẫn trả phần tiếng Việt, đừng bắt người dùng chờ lại cả lượt đọc ảnh
            try {
                $out['translations'] = $this->translate($out['name'], $out['short_description'], $out['description']);
            } catch (DeepSeekUnavailableException $e) {
                throw $e;
            } catch (\Throwable) {
                $out['translations'] = [];
            }
        }

        return $out;
    }

    /**
     * Chỉ đọc công thức từ ảnh (không viết mô tả, không dịch) — nhanh và rẻ hơn run(). Dùng cho
     * trang tính giá nhanh. Trả các dòng đã gắn với loài trong kho; loài kho chưa có có id = null.
     *
     * @return array<int, array{id:?int,name:string,quantity:int,unit:string,aliases:string}>
     */
    public function recipeOnly(string $imageUrl): array
    {
        $catalog = IngredientCatalog::load();
        $raw = $this->ask([
            ['type' => 'text', 'text' => $this->recipePrompt($catalog)],
            ['type' => 'image_url', 'image_url' => ['url' => $imageUrl]],
        ], 0.0, 200);

        $recipe = self::cleanRecipe(self::parseObject($raw)['recipe'] ?? []);
        if ($recipe === []) {
            throw new RuntimeException('AI không nhận ra loài hoa nào trong ảnh');
        }

        return $catalog->resolveRecipe($recipe);
    }

    private function recipePrompt(IngredientCatalog $catalog): string
    {
        return 'Bạn là thợ cắm hoa của một shop hoa ở Đà Nẵng. Ảnh là MỘT mẫu hoa (bó, giỏ, hộp hoặc lẵng). '
            .'Hãy trả về DUY NHẤT một đối tượng JSON hợp lệ (không markdown, không giải thích) dạng '
            .'{"recipe": [{"name": "...", "quantity": số nguyên, "unit": "bông" hoặc "nhánh", "aliases": ["tên gọi khác", ...]}]}.'."\n\n"
            .self::recipeRules()."\n\n"
            ."DANH SÁCH LOÀI CỦA SHOP (chia nhóm; mỗi dòng: tên — đơn vị):\n".$catalog->promptList(withAccessories: false);
    }

    private function visionPrompt(IngredientCatalog $catalog, $categories, $tones, $materials): string
    {
        return 'Bạn là thợ cắm hoa kiêm người viết nội dung bán hàng của một shop hoa ở Đà Nẵng. Ảnh là MỘT mẫu hoa (bó, giỏ, hộp hoặc lẵng). '
            .'Hãy trả về DUY NHẤT một đối tượng JSON hợp lệ (không markdown, không giải thích) có các khoá: '
            .'"recipe": [{"name": "...", "quantity": số nguyên, "unit": "bông" hoặc "nhánh", "aliases": ["tên gọi khác", ...]}], '
            .'"name": tên sản phẩm gợi ý (ngắn gọn, vd "Bó Hồng Đỏ Ecuador"), '
            .'"short_description": 1–2 câu, tối đa 160 ký tự, '
            .'"description": 3–5 câu giới thiệu các loài hoa, màu sắc, cảm giác và dịp phù hợp (sinh nhật, kỷ niệm, khai trương…), '
            .'"categories": [tên danh mục], "color_tones": [tên tông màu], "material": tên chất liệu.'."\n\n"
            .self::recipeRules()
            .'QUY TẮC NỘI DUNG: tiếng Việt, giọng thân thiện, không nêu giá, không bịa thông tin không thấy trong ảnh. '
            .'"categories", "color_tones", "material" CHỈ được chọn đúng tên trong danh sách tương ứng (categories/color_tones chọn được nhiều, material chọn một, không phù hợp thì để rỗng).'."\n\n"
            ."DANH SÁCH LOÀI CỦA SHOP (chia nhóm; mỗi dòng: tên — đơn vị):\n".$catalog->promptList()."\n\n"
            .'DANH MỤC: '.$categories->implode('; ')."\n"
            .'TÔNG MÀU: '.$tones->implode('; ')."\n"
            .'CHẤT LIỆU: '.$materials->implode('; ');
    }

    /** Quy tắc đọc công thức — dùng chung cho phân tích đầy đủ và tính giá nhanh. */
    private static function recipeRules(): string
    {
        return 'QUY TẮC CÔNG THỨC: đếm kỹ số lượng nhìn thấy (ước lượng cả phần bị che). Liệt kê ĐẦY ĐỦ mọi thành phần sống/khô của mẫu: hoa, quả trang trí (vd mắt ngọc, hypericum, sơn tra), '
            .'và CẢ LÁ / CÀNH XANH — lá và cành xanh phải được nhận diện và liệt kê RIÊNG TỪNG LOẠI như hoa (vd cành thông noel/tùng, bách, lá dương xỉ, bạch đàn/eucalyptus, lá bạc, ruscus, lá măng tây…). '
            .'Lá/cành đã nhuộm hoặc phun màu (vd phun trắng, phun tuyết) thì ghi rõ trong tên, vd "Lá Dương Xỉ Phun Trắng". TUYỆT ĐỐI không gộp nhiều loại lá vào một dòng chung chung như "Lá" hay "Cành lá"; '
            .'chỉ khi thật sự không nhận ra loại nào mới dùng tên mô tả ngắn như "Lá xanh bản nhỏ". '
            .'Bỏ qua: giấy gói, ruy băng, thiệp, gấu bông, bóng/quả châu trang trí, mũ, đồ chơi và mọi vật trang trí không phải thực vật; không liệt kê giỏ/hộp đựng trừ khi có trong danh sách PHỤ KIỆN.'."\n"
            .'Loài đã có trong DANH SÁCH LOÀI bên dưới — kể cả khi bạn biết nó dưới một tên gọi khác (tên trong ngoặc "còn gọi") — thì BẮT BUỘC chép đúng tên chính trong danh sách, không tự đặt tên mới. '
            .'Hoa nhiều màu mà danh sách chỉ có một tên chung thì dùng tên chung đó. Loài (hoa hay lá) KHÔNG có trong danh sách thì ghi tên phổ biến nhất bằng tiếng Việt '
            .'kèm "aliases" (tối đa 3 tên gọi khác, gồm tên tiếng Anh); loài có trong danh sách thì để "aliases" rỗng. Lá là đơn vị "nhánh". '
            .'Hoa lụa/hoa sáp thì chỉ dùng loài có chữ "lụa"/"sáp" trong danh sách khi có.'."\n"
            .'PHÂN BIỆT HỒNG (rất hay nhầm): HỒNG ĐỎ/Ecuador = bông TO, búp cao thon, cánh trên xoè nhọn, đỉnh bông nhọn, 1 bông/cành. '
            .'HỒNG CHÙM (hồng bụi, spray, peony chùm) = bông NHỎ gọn tròn như chén/quả cầu, đỉnh bông phẳng hoặc lõm, rất nhiều cánh cuộn đều như mẫu đơn mini. '
            .'Nếu bông hồng nhỏ, tròn, đỉnh phẳng/lõm như mẫu đơn mini thì BẮT BUỘC chọn loài hồng CHÙM trong danh sách (cùng màu, vd "Hoa hồng chùm đỏ"), tuyệt đối không ghi Hoa Hồng Đỏ; '
            .'chỉ ghi Hoa Hồng Đỏ khi thấy rõ búp thon nhọn kiểu Ecuador. Hoa mao lương/ranunculus trắng nhiều lớp cánh nhìn giống hồng trắng thì dùng Hoa Hồng Trắng. '
            .'Hoa nhỏ xanh dương nhạt 5 cánh hình ngôi sao là Sao Xanh. '
            .'ĐẾM SỐ LƯỢNG: đếm từng bông thấy rõ trước, chỉ cộng tối đa khoảng 20% cho phần bị che, không làm tròn lên quá tay.'."\n";
    }

    /** @return array<string,string> {name_en: ..., short_description_ko: ...} chỉ gồm khoá có nội dung */
    private function translate(string $name, string $short, string $description): array
    {
        $langs = collect(self::LANG_NAMES)->map(fn ($n, $code) => "$code = $n")->implode(', ');
        $src = json_encode(['name' => $name, 'short_description' => $short, 'description' => $description], JSON_UNESCAPED_UNICODE);
        $raw = $this->ask([[
            'type' => 'text',
            'text' => "Translate this Vietnamese flower-shop product copy into: {$langs}. Keep the warm, natural marketing tone; keep flower names natural for each language (do not transliterate Vietnamese). "
                .'Return ONLY one valid JSON object (no markdown) shaped {"en": {"name": "", "short_description": "", "description": ""}, "ko": {...}, "zh": {...}, "ru": {...}, "ja": {...}, "es": {...}}. '
                ."Use an empty string for any field that is empty in the source.\n\nSOURCE:\n".$src,
        ]], 0.2, 120);

        $data = self::parseObject($raw);
        $out = [];
        foreach (Language::codes() as $code) {
            foreach (['name', 'short_description', 'description'] as $field) {
                $v = trim((string) data_get($data, "$code.$field", ''));
                if ($v !== '') {
                    $out["{$field}_{$code}"] = $v;
                }
            }
        }

        return $out;
    }

    /** @param array<int, array<string,mixed>> $content */
    private function ask(array $content, float $temperature, int $timeout): string
    {
        $cfg = config('services.deepseek');
        if (empty($cfg['api_key'])) {
            throw new RuntimeException('Chưa cấu hình DEEPSEEK_API_KEY');
        }

        $body = [
            'model' => $cfg['model'],
            'messages' => [['role' => 'user', 'content' => $content]],
            'temperature' => $temperature,
            'stream' => false,
        ];
        if (! config('services.deepseek.thinking')) {
            $body['thinking'] = ['type' => 'disabled'];
        }

        $last = '';
        for ($try = 1; $try <= 2; $try++) {
            $res = Http::withToken($cfg['api_key'])->timeout($timeout)->acceptJson()->post($cfg['url'], $body);
            if ($res->successful()) {
                return (string) data_get($res->json(), 'choices.0.message.content', '');
            }
            $reason = match ($res->status()) {
                402 => 'tài khoản DeepSeek hết số dư — nạp thêm tiền rồi thử lại',
                401 => 'DEEPSEEK_API_KEY sai hoặc đã bị thu hồi',
                403 => 'DeepSeek từ chối truy cập (key bị khoá hoặc không có quyền dùng model)',
                default => null,
            };
            if ($reason) {
                throw new DeepSeekUnavailableException($res->status(), "DeepSeek {$res->status()}: {$reason}");
            }
            $last = $res->status().': '.Str::limit($res->body(), 300);
            if (in_array($res->status(), [429, 500, 502, 503, 504], true) && $try < 2) {
                sleep(3);

                continue;
            }
            break;
        }

        throw new RuntimeException('DeepSeek lỗi '.$last);
    }

    /** Bỏ rào markdown, lấy đối tượng JSON đầu tiên. */
    public static function parseObject(string $text): array
    {
        $text = trim(preg_replace('/```(?:json)?/i', '', $text));
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end < $start) {
            throw new RuntimeException('Không tìm thấy JSON trong phản hồi: '.Str::limit($text, 150));
        }
        $data = json_decode(substr($text, $start, $end - $start + 1), true);
        if (! is_array($data)) {
            throw new RuntimeException('JSON không hợp lệ');
        }

        return $data;
    }

    /** @return array<int, array{name:string,quantity:int,unit:string,aliases:string[]}> */
    public static function cleanRecipe(mixed $rows): array
    {
        $out = [];
        foreach ((array) $rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $qty = $row['quantity'] ?? null;
            if ($name === '' || ! is_numeric($qty) || (int) $qty <= 0) {
                continue;
            }
            $unit = mb_strtolower(trim((string) ($row['unit'] ?? '')));
            $unit = in_array($unit, ['bông', 'nhánh'], true) ? $unit : (in_array($unit, ['cành', 'nhành'], true) ? 'nhánh' : 'bông');
            $aliases = array_values(array_filter(array_map(fn ($a) => trim((string) $a), (array) ($row['aliases'] ?? []))));
            $out[] = ['name' => $name, 'quantity' => (int) $qty, 'unit' => $unit, 'aliases' => $aliases];
        }

        return $out;
    }

    /** @return int[] id của các tên khớp (không dấu) — tên AI bịa ra không có trong danh sách thì bỏ */
    public static function idsByName($rows, array $names): array
    {
        $byNorm = [];
        foreach ($rows as $r) {
            $byNorm[IngredientCatalog::norm($r->name)] = (int) $r->id;
        }
        $ids = [];
        foreach ($names as $n) {
            $id = $byNorm[IngredientCatalog::norm((string) $n)] ?? null;
            if ($id && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
