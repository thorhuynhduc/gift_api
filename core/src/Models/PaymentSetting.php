<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static create(array $array)
 * @method static updateOrCreate(array $attributes, array $values)
 * @method static where(string $string, mixed $value)
 */
class PaymentSetting extends Model
{
    protected $table = 'payment_settings';

    protected $fillable = ['key', 'value'];

    public const KEYS = ['client_id', 'api_key', 'checksum_key', 'return_url', 'cancel_url', 'webhook_url'];

    public static function value(string $key, $default = null)
    {
        return static::where('key', $key)->value('value') ?? $default;
    }
}
