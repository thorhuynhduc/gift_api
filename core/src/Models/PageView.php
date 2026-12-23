<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static create(array $array)
 *
 * @property mixed $path
 * @property mixed $referrer
 * @property mixed $session_id
 * @property mixed $is_bot
 */
class PageView extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'page_views';

    protected $fillable
        = [
            'path', 'referrer', 'session_id', 'is_bot',
            'device', 'browser', 'os', 'user_agent', 'ip', 'country', 'city',
        ];

    protected $casts
        = [
            'is_bot' => 'boolean',
        ];
}
