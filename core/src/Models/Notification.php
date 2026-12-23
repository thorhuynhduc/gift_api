<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static create(array $array)
 * @method static findOrFail($id)
 * @method static where(string $string, int|string|null $id)
 */
class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable
        = [
            'user_id', 'title', 'content',
        ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
