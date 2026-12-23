<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Chất liệu của mẫu hoa: hoa tươi, hoa lụa, hoa sáp…
 *
 * Khác danh mục và tông màu ở chỗ các chất liệu LOẠI TRỪ nhau — một bó không thể
 * vừa là hoa tươi vừa là hoa lụa — nên quan hệ là một-nhiều qua
 * `products.material_id`, không có bảng trung gian.
 *
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class Material extends Model
{
    use \Core\Models\Concerns\Translatable;

    /** Trường có cột dịch <field>_<mã> (en, ko, zh, ru, ja, es). */
    public const TRANSLATABLE = ['name'];

    protected $table = 'materials';

    protected $fillable
        = [
            'name', 'name_en', 'description', 'status',
        ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
