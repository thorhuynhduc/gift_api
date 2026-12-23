<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 */
class ColorTone extends Model
{
    use \Core\Models\Concerns\Translatable;

    /** Trường có cột dịch <field>_<mã> (en, ko, zh, ru, ja, es). */
    public const TRANSLATABLE = ['name'];

    protected $table = 'color_tones';

    protected $fillable
        = [
            'name', 'name_en', 'description', 'status',
        ];
}
