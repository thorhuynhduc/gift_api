<?php

namespace Database\Seeders;

use App\Services\ProductSizes;
use Core\Models\Category;
use Core\Models\CategoryImage;
use Core\Models\Product;
use Core\Models\ProductImage;
use Core\Models\Tag;
use Database\Seeders\Support\AnhMau;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

/**
 * Sản phẩm quà Tết mẫu (30 mẫu / 6 danh mục) + tag + ảnh danh mục.
 *
 * Dữ liệu ở data/qua_tet.json, ảnh minh hoạ ở assets/products/<slug>.webp.
 * Chạy lại an toàn: sản phẩm khớp theo tên thì cập nhật, ảnh chỉ thêm khi chưa có.
 * Chạy riêng: php artisan db:seed --class=ProductSeeder
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        $data = json_decode(file_get_contents(__DIR__.'/data/qua_tet.json'), true, flags: JSON_THROW_ON_ERROR);
        $assets = __DIR__.'/assets/products/';

        $tags = [];
        foreach ($data['tags'] as $t) {
            $tags[$t['key']] = Tag::updateOrCreate(['name' => $t['name']], ['name_en' => $t['name_en'], 'status' => 'active'])->id;
        }

        $categories = Category::pluck('id', 'name');

        foreach ($data['products'] as $p) {
            $product = Product::withTrashed()->firstOrNew(['name' => $p['name']]);
            $product->fill([
                'uuid' => $product->uuid ?: (string) Uuid::uuid4(),
                'name_en' => $p['name_en'],
                'short_description' => $p['short'],
                'short_description_en' => $p['short_en'],
                'description' => $this->moTa($p['short'], $p['items'], 'vi'),
                'description_en' => $this->moTa($p['short_en'], $p['items_en'], 'en'),
                'additional_information' => $this->thongTinThem($p),
                'price' => $p['price'],
                'sizes' => ProductSizes::normalize($p['sizes'] ?? null),
                'price_auto' => 0,
                'complex_wrap' => 0,
                'is_sale' => $p['is_sale'] ?? 0,
                'is_new' => $p['is_new'] ?? 0,
                'is_sold' => 0,
                'is_sellable' => 1,
                'hidden_reason' => null,
                'lead_days' => $p['lead_days'] ?? null,
                'featured_order' => $p['featured'] ?? null,
                'status' => 'active',
            ]);
            $product->deleted_at = null;
            $product->save();

            $product->categories()->sync(collect($p['cat'])->map(fn ($c) => $categories[$c] ?? null)->filter()->all());
            $product->tags()->sync(collect($p['tags'] ?? [])->map(fn ($k) => $tags[$k] ?? null)->filter()->all());

            $anh = $assets.$p['slug'].'.webp';
            if (is_file($anh) && ! ProductImage::where('product_id', $product->id)->exists()) {
                ProductImage::create(AnhMau::luu($anh, 'product') + ['product_id' => $product->id, 'is_video' => 0]);
            }
        }

        // Ảnh đại diện danh mục = ảnh 1 sản phẩm tiêu biểu
        foreach ($data['category_images'] as $ten => $slug) {
            $id = $categories[$ten] ?? null;
            $anh = $assets.$slug.'.webp';
            if ($id && is_file($anh) && ! CategoryImage::where('category_id', $id)->exists()) {
                CategoryImage::create(AnhMau::luu($anh, 'category') + ['category_id' => $id]);
            }
        }

        $this->command->info('ProductSeeder: '.count($data['products']).' sản phẩm, '.count($tags).' tag.');
    }

    /** Mô tả HTML: câu giới thiệu + danh sách món trong bộ quà. */
    private function moTa(string $gioiThieu, array $mon, string $lang): string
    {
        $tieuDe = $lang === 'vi' ? 'Bộ quà gồm' : 'What’s inside';
        $cuoi = $lang === 'vi'
            ? 'Đóng gói kèm thiệp chúc Tết, có thể ghi lời chúc theo yêu cầu. Thành phần có thể thay bằng món tương đương khi hết hàng.'
            : 'Packed with a Tet greeting card; custom messages available. Items may be replaced with equivalents if out of stock.';
        $li = implode('', array_map(fn ($m) => '<li>'.e($m).'</li>', $mon));

        return '<p>'.e($gioiThieu).'</p><p><strong>'.$tieuDe.':</strong></p><ul>'.$li.'</ul><p>'.e($cuoi).'</p>';
    }

    private function thongTinThem(array $p): string
    {
        $dong = ['Giao nội thành Đà Nẵng, xuất hoá đơn VAT theo yêu cầu.'];
        if (! empty($p['lead_days'])) {
            $dong[] = 'Vui lòng đặt trước ít nhất '.$p['lead_days'].' ngày.';
        }
        if (in_array('Quà Tết Doanh Nghiệp', $p['cat'], true)) {
            $dong[] = 'Đặt số lượng lớn: liên hệ hotline để nhận báo giá và mẫu in logo.';
        }

        return implode("\n", $dong);
    }
}
