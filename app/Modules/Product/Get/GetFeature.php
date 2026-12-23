<?php

namespace App\Modules\Product\Get;

use App\Services\PriceRaise;
use App\Services\ProductVisibilityService;
use Core\Models\CategoryProduct;
use Core\Models\Product;
use Core\Models\ProductTag;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class GetFeature extends BaseFeatures
{
    /**
     * Những trường bị cắt khi `light=1`. Xem chú thích ở `handle()` để biết vì sao.
     *
     * @var array<string, string[]>
     */
    private const LIGHT_HIDDEN
        = [
            // `featured_order` cố ý KHÔNG bị cắt: website dựa vào nó để tự kiểm
            // lại rằng API đã hiểu tham số `featured=1`. Bản API cũ chưa biết
            // tham số đó thì lặng lẽ trả về 12 mẫu id lớn nhất — không có cột
            // này để đối chiếu là trang chủ nhận nhầm cả 12, mà không lỗi gì.
            'product' => ['uuid', 'description', 'description_en', 'description_ko', 'description_zh', 'description_ru', 'description_ja', 'description_es', 'additional_information', 'status', 'is_sellable', 'created_at', 'updated_at', 'deleted_at'],
            'image' => ['id', 'product_id', 'name', 'uuid', 'extension', 'path', 'key', 'path_thumbnail', 'path_medium', 'created_at', 'updated_at'],
            'taxonomy' => ['description', 'status', 'created_at', 'updated_at', 'pivot'],
            'material' => ['description', 'status', 'created_at', 'updated_at'],
        ];

    public function handle(GetRequest $request): LengthAwarePaginator
    {
        /*
         * `light=1`: bản rút gọn chỉ đủ vẽ THẺ SẢN PHẨM (ảnh, tên, giá, danh mục,
         * tông màu, chất liệu).
         *
         * Bản đầy đủ nặng ~1,4 MB cho 316 mẫu vì mỗi dòng kèm cả `ingredients`
         * (có pivot), mô tả HTML, mô tả của từng danh mục, đường dẫn gốc của
         * từng ảnh và 3 mốc thời gian. Website tải danh sách này ở /san-pham,
         * /danh-muc/* và /thanh-toan trong khi chỉ dùng đúng phần thẻ — số còn
         * lại vừa tốn băng thông vừa nằm nguyên trong HTML SSR.
         *
         * Chỉ cắt khi client CHỦ ĐỘNG xin: admin không gửi tham số này nên vẫn
         * nhận đủ như cũ, không phải sửa gì bên đó.
         */
        $light = $request->boolean('light');

        $relations = ['categories', 'images', 'tags', 'colorTones', 'material'];
        // `ingredients` chỉ dùng để dựng `bouquets` cho trang chi tiết — bản rút
        // gọn không nạp, vừa bớt một truy vấn vừa bớt ~220 KB.
        if (! $light) {
            $relations[] = 'ingredients';
        }

        $query = Product::query()->select('products.id')
            ->leftJoin('category_product', 'products.id', '=', 'category_product.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'category_product.category_id')
            ->leftJoin('product_tag', 'products.id', '=', 'product_tag.product_id')
            ->leftJoin('tags', 'tags.id', '=', 'product_tag.tag_id')
            ->leftJoin('color_tone_product', 'products.id', '=', 'color_tone_product.product_id');

        if (! empty($request->input('category'))) {
            $query->where('category_product.category_id', $request->input('category'));
        }

        if (! empty($request->input('tag'))) {
            $query->where('tags.id', $request->input('tag'));
        }

        if (! empty($request->input('color_tone'))) {
            /*
             * Nhận MỘT id, hoặc nhiều id ngăn bởi dấu phẩy ("9,1") — giống hệt
             * cách `material_id` đã làm ở GetCriteria. Nhiều id là HOẶC: mẫu
             * mang tông nào trong danh sách cũng được lấy.
             *
             * Trước đây chỉ nhận một id, gửi "9,1" thì MySQL ép chuỗi về số và
             * âm thầm chỉ lọc theo 9 — ra kết quả thiếu mà không báo lỗi gì.
             */
            $toneIds = array_filter(array_map('intval', explode(',', (string) $request->input('color_tone'))));

            if ($toneIds) {
                $query->whereIn('color_tone_product.color_tone_id', $toneIds);
            }
        }

        /*
         * `featured=1`: chỉ lấy mẫu chủ shop đã ghim ra mặt tiền. Trang chủ gọi
         * riêng bằng tham số này chứ không kèm khoảng giá / tông màu — ghim là
         * ý muốn rõ ràng của chủ shop, ghim rồi mà vẫn bị bộ lọc "mẫu đẹp" loại
         * ra thì bấm ghim xong không thấy gì, không hiểu vì sao.
         */
        // `ingredient_id`: mẫu có loài hoa này trong công thức (trang chi tiết loài hoa ở admin)
        if (! empty($request->input('ingredient_id'))) {
            $query->whereIn('products.id', fn ($q) => $q->select('product_id')->from('product_ingredients')
                ->where('ingredient_id', (int) $request->input('ingredient_id')));
        }

        if ($request->boolean('featured')) {
            $query->whereNotNull('products.featured_order');
        }

        if (! empty($request->input('search'))) {
            $query->where(function (Builder $query) use ($request) {
                $search = $request->input('search');
                $query->where('products.name', 'like', '%'.$search.'%');
                // Khách ở bản dịch gõ "rose", "튤립", "玫瑰"… phải ra được mẫu
                foreach (\Core\Enums\Language::columns(['name']) as $cot) {
                    $query->orWhere('products.'.$cot, 'like', '%'.$search.'%');
                }
                $query->orWhere('tags.name', 'like', '%'.$search.'%')
                    ->orWhere('categories.name', 'like', '%'.$search.'%')
                    ->orWhere('products.id', $search);
            });
        }

        if (! empty($request->input('priceMin'))) {
            // So theo giá BÁN (đã cộng bậc nếu đang bật tăng giá) — khớp số khách thấy
            $query->whereRaw(PriceRaise::sqlExpr().' >= ?', [(int) $request->input('priceMin')]);
        }

        if (! empty($request->input('priceMax'))) {
            $query->whereRaw(PriceRaise::sqlExpr().' <= ?', [(int) $request->input('priceMax')]);
        }

        $idsProductRelation = [];
        if (! empty($request->input('detail_id'))) {
            $productIdRelation = $request->input('detail_id');
            $productDetail = Product::with(['categories', 'tags'])->where('id', $productIdRelation)->first();
            if (! empty($productDetail)) {
                $tags = $productDetail->tags->pluck('id')->toArray();
                $categories = $productDetail->categories->pluck('id')->toArray();

                $productIdsFromTags = ProductTag::whereIn('tag_id', $tags)->where('product_id', '<>', $productIdRelation)->pluck('product_id')->toArray();
                $productIdsFromCategories = CategoryProduct::whereIn('category_id', $categories)->where('product_id', '<>', $productIdRelation)->pluck('product_id')->toArray();

                $idsProductRelation = array_unique(array_merge($productIdsFromTags, $productIdsFromCategories));
            }
        }

        (new GetCriteria($request->query()))->apply($query);

        $queryResult = Product::query()->with($relations)->select('products.*');

        if ($request->boolean('available')) {
            $queryResult->where('products.is_sold', 0)
                ->whereDoesntHave('ingredients', function (Builder $query) {
                    $query->where('in_stock', 0);
                });

            // Sản phẩm chưa bật bán chỉ ẩn với KHÁCH (available=1 là lời gọi từ
            // website). Admin không gửi tham số này nên vẫn thấy đủ để còn sửa.
            if (ProductVisibilityService::mustFilter()) {
                $queryResult->where('products.is_sellable', 1);
            }
        }

        if (empty($idsProductRelation)) {
            $queryResult->whereIn('id', $query->groupBy('products.id'));
        } else {
            $queryResult->whereIn('id', $idsProductRelation);
        }

        if (! empty($request->input('ordering'))) {
            $ordering = $request->input('ordering');
            if ($ordering == 'price') {
                $queryResult->orderByRaw(PriceRaise::sqlExpr());
            } elseif ($ordering == 'price-desc') {
                $queryResult->orderByRaw(PriceRaise::sqlExpr().' DESC');
            } elseif ($ordering == 'popularity') {
                $queryResult->orderByDesc('products.updated_at');
            } elseif ($ordering == 'menu_order') {
                $queryResult->orderByDesc('products.created_at');
            } elseif ($ordering == 'featured') {
                /*
                 * Mẫu ghim lên trước theo số chủ shop đặt (nhỏ trước), phần còn
                 * lại giữ nguyên thứ tự cũ. MySQL xếp NULL lên đầu khi ASC nên
                 * phải đẩy NULL xuống bằng cột phụ, không thì mẫu KHÔNG ghim
                 * lại đứng trên mẫu ghim.
                 */
                $queryResult->orderByRaw('products.featured_order IS NULL')
                    ->orderBy('products.featured_order')
                    ->orderByDesc('products.updated_at');
            }
        } else {
            $queryResult->orderByDesc('products.created_at');
        }

        // Chốt thứ tự bằng id. Sản phẩm nhập hàng loạt có cùng `created_at` tới
        // từng giây (200 sản phẩm chỉ có 2 mốc giờ), sắp theo mỗi created_at thì
        // MySQL trả về thứ tự tuỳ ý — mỗi lần tải lại là danh sách xáo một kiểu,
        // đang soát tới đâu mất dấu tới đó.
        $queryResult->orderByDesc('products.id');

        $paginator = $queryResult->paginate($request->input('per_page', 100000));
        $paginator->getCollection()->transform(function ($product) use ($light) {
            if ($light) {
                return $this->slimDown($product);
            }

            $bouquets = [];
            foreach ($product->ingredients as $ingredient) {
                $bouquets[] = [
                    'id' => $ingredient->id,
                    'name' => $ingredient->name,
                    'price' => $ingredient->price,
                    'unit' => $ingredient->unit,
                    'quantity' => $ingredient->pivot->quantity,
                ];
            }
            $product->bouquets = $bouquets;

            return $product;
        });

        return $paginator;
    }

    /**
     * Giấu những trường thẻ sản phẩm không dùng tới.
     *
     * Dùng `makeHidden` chứ không `select()` từng cột: mấy accessor `url`,
     * `url_medium`, `url_thumbnail` của ảnh vẫn cần đọc `path*` trong bộ nhớ,
     * chỉ là không xuất ra JSON. Cắt cột ở SQL là ba đường dẫn ảnh thành null.
     */
    private function slimDown(Product $product): Product
    {
        $product->makeHidden(self::LIGHT_HIDDEN['product']);
        $product->images->each->makeHidden(self::LIGHT_HIDDEN['image']);
        $product->categories->each->makeHidden(self::LIGHT_HIDDEN['taxonomy']);
        $product->colorTones->each->makeHidden(self::LIGHT_HIDDEN['taxonomy']);
        $product->tags->each->makeHidden(self::LIGHT_HIDDEN['taxonomy']);
        $product->material?->makeHidden(self::LIGHT_HIDDEN['material']);

        return $product;
    }
}
