<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class Product extends Model
{
    use \Core\Models\Concerns\Translatable;

    /** Trường có cột dịch <field>_<mã> (en, ko, zh, ru, ja, es). */
    public const TRANSLATABLE = ['name', 'short_description', 'description'];

    use SoftDeletes;

    protected $table = 'products';

    protected $fillable
        = [
            'uuid',
            'name',
            'name_en',
            'short_description_en',
            'description_en',
            'short_description',
            'description',
            'additional_information',
            'status',
            'price',
            'sizes',
            'price_auto',
            'complex_wrap',
            'hidden_reason',
            'is_sale',
            'is_new',
            'is_sold',
            'is_sellable',
            'lead_days',
            'featured_order',
            'material_id',
        ];

    // Phân tích nội bộ (gợi ý giảm chi phí…) — không bao giờ ra JSON công khai.
    // Admin đăng nhập xem qua GET /products/{id} (DetailFeature::makeVisible).
    // `ai_recipe` (đề xuất công thức của AI) cũng nội bộ: chờ admin duyệt, khách không thấy.
    protected $hidden = ['florist_analysis', 'ai_recipe'];

    protected $casts = ['florist_analysis' => 'array', 'ai_recipe' => 'array', 'ai_recipe_analyzed_at' => 'datetime', 'sizes' => 'array'];

    /**
     * `price` ra JSON là GIÁ BÁN (đã cộng bậc khi bật tăng giá — App\Services\PriceRaise),
     * `base_price` là giá gốc trong DB để admin sửa. Chỉ đổi lúc xuất JSON:
     * thuộc tính `price` của model vẫn là giá gốc, lưu lại không bị cộng dồn.
     */
    public function toArray()
    {
        $data = parent::toArray();

        if (array_key_exists('price', $data)) {
            $data['base_price'] = $data['price'] === null ? null : (int) $data['price'];
            $data['price'] = $data['price'] === null ? null : \App\Services\PriceRaise::apply($data['price']);
        }

        // Mỗi size kèm `price` = giá BÁN của size (giá gốc + phụ thu, qua PriceRaise) để
        // website khỏi tự tính — xem App\Services\ProductSizes.
        if (! empty($data['sizes']) && is_array($data['sizes'])) {
            $data['sizes'] = array_map(
                fn ($s) => $s + ['price' => \App\Services\ProductSizes::salePrice($this, $s)],
                $data['sizes']
            );
        }

        return $data;
    }

    /**
     * Chất liệu của mẫu — mỗi sản phẩm chỉ MỘT (hoa tươi hoặc hoa lụa hoặc hoa
     * sáp), khác hẳn danh mục và tông màu vốn là quan hệ nhiều-nhiều.
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function colorTones(): BelongsToMany
    {
        return $this->belongsToMany(ColorTone::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'product_ingredients')->withPivot('quantity');
    }

    public function evaluates(): HasMany
    {
        return $this->hasMany(Evaluate::class);
    }

    /**
     * Ảnh & video của sản phẩm, VIDEO LUÔN XẾP CUỐI.
     *
     * Rất nhiều nơi lấy `images[0]` làm ảnh đại diện — thẻ sản phẩm, ảnh trong
     * giỏ, og:image, JSON-LD, danh sách ở admin. Để video lọt lên đầu là những
     * chỗ đó hỏng hết. Trang chi tiết muốn video thì tự tìm theo cờ `is_video`.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('is_video')->orderBy('id');
    }
}
