<?php

namespace App\Services;

use Core\Models\Ingredient;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

/**
 * Danh mục loài hoa trong kho, khớp theo TÊN và TÊN GỌI KHÁC (`ingredients.aliases`).
 *
 * Một loài hay có nhiều tên ("Cát tường" = "Lisianthus" = "Cánh bướm"). AI và form sản phẩm
 * đều tra qua đây để dùng lại loài đã có thay vì tạo bản trùng.
 */
class IngredientCatalog
{
    /** Khớp mờ từ ngưỡng này (% giống nhau) mới tính là cùng loài. */
    public const FUZZY_PERCENT = 88.0;

    /** @var array<string, Ingredient> khoá đã chuẩn hoá (tên + từng tên gọi khác) → loài */
    private array $index = [];

    /** @param Collection<int, Ingredient> $ingredients */
    public function __construct(private Collection $ingredients)
    {
        foreach ($ingredients as $ing) {
            $this->add($ing);
        }
    }

    public static function load(): self
    {
        return new self(Ingredient::query()->get(['id', 'name', 'aliases', 'unit', 'kind']));
    }

    public static function norm(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::lower(Str::ascii($s))));
    }

    /** @return list<string> */
    public static function aliasesOf(?string $aliases): array
    {
        $out = [];
        foreach (preg_split('/[,;|\n]+/u', (string) $aliases) ?: [] as $a) {
            $a = trim($a);
            if ($a !== '') {
                $out[] = $a;
            }
        }

        return array_values(array_unique($out));
    }

    private function add(Ingredient $ing): void
    {
        foreach ([$ing->name, ...self::aliasesOf($ing->aliases)] as $n) {
            $this->index[self::norm($n)] ??= $ing;
        }
    }

    /** Khớp chính xác (không dấu) theo tên hoặc tên gọi khác. */
    public function findExact(string $name): ?Ingredient
    {
        return $this->index[self::norm($name)] ?? null;
    }

    /** Chính xác trước, rồi khớp mờ ("hoa " đầu tên bị bỏ khi so). */
    public function find(string $name): ?Ingredient
    {
        if ($ing = $this->findExact($name)) {
            return $ing;
        }

        $bare = preg_replace('/^hoa /', '', self::norm($name));
        $best = null;
        $bestPct = 0.0;
        foreach ($this->index as $key => $ing) {
            similar_text($bare, preg_replace('/^hoa /', '', $key), $pct);
            if ($pct > $bestPct) {
                $best = $ing;
                $bestPct = $pct;
            }
        }

        return $bestPct >= self::FUZZY_PERCENT ? $best : null;
    }

    /**
     * Dùng khi LƯU sản phẩm: loài đã có (theo tên/tên gọi khác) thì dùng lại, chưa có mới tạo.
     * Loài mới giá 0, chưa ảnh — chủ shop tự lọc và nhập sau.
     */
    public function findOrCreate(string $name, ?string $unit = null, ?string $aliases = null): Ingredient
    {
        if ($ing = $this->findExact($name)) {
            return $ing;
        }

        $ing = Ingredient::create([
            'uuid' => (string) Uuid::uuid4(),
            'name' => $name,
            'aliases' => trim((string) $aliases) ?: null,
            'unit' => in_array($unit, ['bông', 'nhánh'], true) ? $unit : 'bông',
            'status' => 1,
        ]);
        $this->add($ing);

        return $ing;
    }

    /** Tên chung chung (loài "Lá" trơ trọi…) không cho AI chọn: nó gộp mọi loại lá vào một dòng. */
    private const GENERIC = ['la', 'hoa', 'la xanh', 'canh', 'cay'];

    /**
     * Phần danh sách gửi kèm câu hỏi cho AI, chia nhóm theo loại để AI thấy rõ kho đã có những
     * loại lá nào: "- Tên (còn gọi: a; b) — đơn vị". `$withAccessories = false` bỏ cả nhóm phụ kiện
     * (trang tính giá nhanh chỉ cần hoa/lá): danh sách ngắn hơn nên AI đọc nhanh và rẻ hơn.
     */
    public function promptList(bool $withAccessories = true): string
    {
        $titles = ['hoa' => 'HOA', 'la' => 'LÁ / CÀNH XANH / QUẢ TRANG TRÍ', 'phu_kien' => 'PHỤ KIỆN'];
        $groups = ['hoa' => [], 'la' => [], 'phu_kien' => []];
        foreach ($this->ingredients as $ing) {
            if (in_array(self::norm($ing->name), self::GENERIC, true)) {
                continue;
            }
            if (! $withAccessories && $ing->kind === 'phu_kien') {
                continue;
            }
            $alias = self::aliasesOf($ing->aliases);
            $kind = isset($groups[$ing->kind]) ? $ing->kind : 'hoa';
            $groups[$kind][] = '- '.$ing->name.($alias ? ' (còn gọi: '.implode('; ', $alias).')' : '').' — '.($ing->unit ?: 'bông');
        }

        $out = [];
        foreach ($groups as $kind => $lines) {
            if ($lines) {
                $out[] = '## '.$titles[$kind]."\n".implode("\n", $lines);
            }
        }

        return implode("\n\n", $out);
    }

    /**
     * Gắn từng dòng công thức AI trả về với loài trong kho. Dòng không khớp được giữ lại
     * với id = null: loài mới, sẽ được tạo khi lưu sản phẩm (xem findOrCreate).
     *
     * @param  array<int, array{name:string,quantity:int,unit:string,aliases?:string[]}>  $recipe
     * @return array<int, array{id:?int,name:string,quantity:int,unit:string,aliases:string}>
     */
    public function resolveRecipe(array $recipe): array
    {
        $rows = [];
        foreach ($recipe as $r) {
            $ing = $this->find($r['name']);
            $key = $ing ? 'i'.$ing->id : 'n'.self::norm($r['name']);
            if (isset($rows[$key])) {
                $rows[$key]['quantity'] += $r['quantity'];

                continue;
            }
            $rows[$key] = [
                'id' => $ing?->id,
                'name' => $ing?->name ?? $r['name'],
                'quantity' => $r['quantity'],
                'unit' => $ing?->unit ?: $r['unit'],
                'aliases' => $ing ? '' : implode(', ', array_slice($r['aliases'] ?? [], 0, 4)),
            ];
        }

        return array_values($rows);
    }
}
