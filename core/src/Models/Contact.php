<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 *
 * @property mixed $name
 * @property mixed $email
 * @property mixed $phone
 * @property mixed $input
 */
class Contact extends Model
{
    protected $table = 'contacts';

    protected $fillable
        = [
            'name', 'email', 'phone', 'input',
        ];

    public function images(): HasMany
    {
        return $this->hasMany(ContactImage::class);
    }
}
