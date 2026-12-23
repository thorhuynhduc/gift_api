<?php

namespace Database\Seeders;

use Core\Models\Blog;
use Core\Models\BlogImage;
use Core\Models\BlogTranslation;
use Database\Seeders\Support\AnhMau;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

/**
 * Bài blog mẫu về quà Tết (tiếng Việt + bản tiếng Anh). Ảnh bìa lấy từ ảnh sản phẩm mẫu.
 * Chạy lại an toàn: khớp theo slug, đã có thì bỏ qua.
 */
class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $tao = 0;

        foreach ($this->baiViet() as $b) {
            $daCo = Blog::withTrashed()->where('slug', $b['slug'])->first();
            if ($daCo) {
                $this->themAnh($daCo, $b['anh']); // lần chạy trước lỗi giữa chừng có thể thiếu ảnh

                continue;
            }

            $blog = Blog::create([
                'uuid' => (string) Uuid::uuid4(),
                'title' => $b['title'],
                'slug' => $b['slug'],
                'excerpt' => $b['excerpt'],
                'content' => $b['content'],
                'category' => $b['category'],
                'status' => 'published',
                'published_at' => now()->subDays($b['ngay']),
                'meta_title' => mb_substr($b['title'], 0, 70),
                'meta_description' => mb_substr($b['excerpt'], 0, 170),
                'keywords' => $b['keywords'],
                'faq' => $b['faq'],
            ]);

            BlogTranslation::create(['blog_id' => $blog->id, 'locale' => 'en'] + $b['en'] + [
                'meta_title' => mb_substr($b['en']['title'], 0, 70),
                'meta_description' => mb_substr($b['en']['excerpt'], 0, 170),
            ]);

            $this->themAnh($blog, $b['anh']);

            $tao++;
        }

        $this->command->info("BlogSeeder: đã tạo {$tao} bài viết.");
    }

    private function themAnh(Blog $blog, string $slugAnh): void
    {
        $anh = __DIR__.'/assets/products/'.$slugAnh.'.webp';
        if (is_file($anh) && ! BlogImage::where('blog_id', $blog->id)->exists()) {
            BlogImage::create(AnhMau::luu($anh, 'blog') + ['blog_id' => $blog->id]);
        }
    }

    private function baiViet(): array
    {
        return [
            [
                'slug' => 'goi-y-qua-tet-2027-theo-ngan-sach',
                'title' => 'Gợi ý quà Tết 2027 theo ngân sách: từ 300 nghìn đến trên 2 triệu',
                'excerpt' => 'Chọn quà Tết vừa túi tiền mà vẫn tinh tế: gợi ý theo từng mức ngân sách cho gia đình, bạn bè và đối tác.',
                'category' => 'Cẩm nang quà Tết',
                'keywords' => 'quà tết 2027, giỏ quà tết, quà tết giá rẻ, quà tết cao cấp',
                'anh' => 'gio-qua-an-khang',
                'ngay' => 6,
                'content' => '<p>Mỗi dịp Tết đến, câu hỏi “tặng gì cho vừa ý” lại khiến nhiều người đau đầu. Dưới đây là gợi ý theo ngân sách để bạn chọn nhanh hơn.</p>'
                    .'<h2>Dưới 500 nghìn: nhỏ mà có võ</h2><p>Hộp bánh kẹo hạt, một hũ mứt gừng Huế hay túi chả bò Đà Nẵng là món quà gần gũi cho đồng nghiệp, hàng xóm. Hãy chọn bao bì đỏ – vàng để không khí Tết thêm rộn ràng.</p>'
                    .'<h2>500 nghìn – 1 triệu: quà biếu gia đình</h2><p>Giỏ quà gồm rượu vang, bánh quy, hạt dinh dưỡng và trà là lựa chọn an toàn. Nếu người nhận lớn tuổi, ưu tiên trà, hạt và mứt ít ngọt.</p>'
                    .'<h2>1 – 2 triệu: quà cho sếp, đối tác</h2><p>Hộp quà cứng cao cấp với vang Pháp, socola, yến sào thể hiện sự trân trọng. Đừng quên thiệp viết tay — chi tiết nhỏ nhưng được nhớ lâu.</p>'
                    .'<h2>Trên 2 triệu: quà VIP</h2><p>Hộp gỗ sơn mài, trà Shan Tuyết cổ thụ, yến tinh chế… vừa sang vừa có thể giữ lại hộp để dùng.</p>',
                'faq' => [
                    ['q' => 'Nên đặt quà Tết trước bao lâu?', 'a' => 'Nên đặt trước 3–7 ngày, nhất là tuần cuối tháng Chạp khi đơn hàng tăng mạnh.'],
                    ['q' => 'Có ghi thiệp theo yêu cầu không?', 'a' => 'Có, bạn ghi lời chúc ở bước thanh toán, shop viết tay và gửi kèm.'],
                ],
                'en' => [
                    'title' => 'Tet 2027 gift ideas by budget: from 300k to over 2 million VND',
                    'slug' => 'tet-2027-gift-ideas-by-budget',
                    'excerpt' => 'Thoughtful Tet gifts for every budget — for family, friends and business partners.',
                    'content' => '<p>Not sure what to give this Tet? Here are ideas by budget.</p><h2>Under 500k</h2><p>Candy and nut boxes, Hue candied ginger or Da Nang beef sausage make warm gifts for colleagues and neighbours.</p><h2>500k – 1M</h2><p>A basket with wine, cookies, nuts and tea is a safe choice for families.</p><h2>1 – 2M</h2><p>Premium boxes with French wine, chocolate and bird’s nest show real appreciation.</p><h2>Over 2M</h2><p>Lacquered wooden boxes with ancient tea and refined bird’s nest — elegant and reusable.</p>',
                    'keywords' => 'tet gifts 2027, tet gift basket, vietnamese new year gifts',
                ],
            ],
            [
                'slug' => 'y-nghia-mon-qua-tet-truyen-thong',
                'title' => 'Ý nghĩa những món quà Tết truyền thống của người Việt',
                'excerpt' => 'Bánh chưng, mứt Tết, trà, rượu… mỗi món quà Tết đều gửi gắm một lời chúc riêng cho năm mới.',
                'category' => 'Văn hoá Tết',
                'keywords' => 'ý nghĩa quà tết, bánh chưng, mứt tết, phong tục tết',
                'anh' => 'banh-chung-gac',
                'ngay' => 12,
                'content' => '<p>Tặng quà ngày Tết là cách người Việt gửi lời cảm ơn và cầu chúc một năm mới đủ đầy.</p>'
                    .'<h2>Bánh chưng – lòng biết ơn tổ tiên</h2><p>Chiếc bánh vuông tượng trưng cho đất, gói ghém sự tri ân với ông bà, tổ tiên. Bánh chưng gấc đỏ còn mang thêm ý nghĩa may mắn.</p>'
                    .'<h2>Mứt Tết – ngọt ngào, sum vầy</h2><p>Khay mứt ngũ quả bày trên bàn tiếp khách là lời chúc năm mới ngọt ngào, gia đình đoàn viên.</p>'
                    .'<h2>Trà và rượu – kính trọng, hanh thông</h2><p>Trà ngon biếu người lớn tuổi thể hiện sự kính trọng; rượu vang đỏ mang sắc may mắn, chúc công việc hanh thông.</p>',
                'faq' => [
                    ['q' => 'Quà Tết nên tránh món gì?', 'a' => 'Nhiều nơi kiêng tặng dao kéo, đồ màu đen hoặc đồng hồ dịp đầu năm.'],
                ],
                'en' => [
                    'title' => 'The meaning of traditional Vietnamese Tet gifts',
                    'slug' => 'meaning-of-traditional-tet-gifts',
                    'excerpt' => 'Chung cake, candied fruit, tea and wine — each Tet gift carries its own new-year wish.',
                    'content' => '<p>Giving gifts at Tet is how Vietnamese people say thank you and wish a prosperous year.</p><h2>Chung cake – gratitude</h2><p>The square cake symbolises the earth and gratitude to ancestors.</p><h2>Candied fruit – sweetness and reunion</h2><p>A five-fruit tray wishes guests a sweet new year.</p><h2>Tea and wine – respect and success</h2><p>Fine tea shows respect for elders; red wine brings luck and success.</p>',
                    'keywords' => 'meaning of tet gifts, vietnamese new year traditions',
                ],
            ],
            [
                'slug' => 'kinh-nghiem-dat-qua-tet-doanh-nghiep',
                'title' => 'Kinh nghiệm đặt quà Tết doanh nghiệp số lượng lớn',
                'excerpt' => 'Lên ngân sách, chọn mẫu, in logo và giao theo danh sách — checklist để đặt quà Tết cho nhân viên, đối tác suôn sẻ.',
                'category' => 'Quà doanh nghiệp',
                'keywords' => 'quà tết doanh nghiệp, quà tết nhân viên, in logo hộp quà',
                'anh' => 'set-qua-doanh-nghiep-thinh-vuong',
                'ngay' => 20,
                'content' => '<p>Quà Tết doanh nghiệp là dịp gắn kết nhân viên và tri ân khách hàng. Một vài kinh nghiệm giúp việc đặt hàng nhẹ nhàng hơn:</p>'
                    .'<h2>1. Chốt ngân sách và số lượng sớm</h2><p>Chia nhóm người nhận (nhân viên, khách hàng, đối tác VIP) để chọn mức quà phù hợp cho từng nhóm.</p>'
                    .'<h2>2. In logo cần thời gian</h2><p>Hộp in logo cần 3–5 ngày sản xuất. Gửi file logo dạng vector (AI, PDF, SVG) để in sắc nét.</p>'
                    .'<h2>3. Giao theo danh sách</h2><p>Chuẩn bị file danh sách người nhận gồm tên, số điện thoại, địa chỉ và lời chúc riêng nếu có.</p>'
                    .'<h2>4. Hoá đơn VAT</h2><p>Báo thông tin xuất hoá đơn ngay khi đặt để kế toán xử lý kịp trước kỳ nghỉ Tết.</p>',
                'faq' => [
                    ['q' => 'Đặt tối thiểu bao nhiêu hộp thì được in logo?', 'a' => 'Từ 30 hộp trở lên; số lượng ít hơn vui lòng liên hệ hotline.'],
                    ['q' => 'Có xuất hoá đơn VAT không?', 'a' => 'Có, shop xuất hoá đơn VAT cho mọi đơn doanh nghiệp.'],
                ],
                'en' => [
                    'title' => 'Tips for ordering corporate Tet gifts in bulk',
                    'slug' => 'tips-for-corporate-tet-gifts',
                    'excerpt' => 'Budget, choose sets, print your logo and deliver by list — a checklist for smooth corporate Tet gifting.',
                    'content' => '<p>Corporate Tet gifts strengthen ties with staff and clients.</p><h2>1. Set budget and quantity early</h2><p>Group recipients and choose a gift level for each.</p><h2>2. Logo printing takes time</h2><p>Allow 3–5 days and send a vector logo file.</p><h2>3. Delivery by list</h2><p>Prepare names, phones, addresses and personal messages.</p><h2>4. VAT invoice</h2><p>Send invoice details when ordering.</p>',
                    'keywords' => 'corporate tet gifts, employee tet gifts, logo gift box',
                ],
            ],
        ];
    }
}
