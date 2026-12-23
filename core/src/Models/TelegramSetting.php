<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cấu hình bot Telegram. Bảng RIÊNG, không nhét vào `settings`.
 *
 * `GET /settings` là endpoint CÔNG KHAI và chỉ loại các dòng `flag_*` — nhét
 * bot token vào đó là công bố token cho cả internet, ai lấy được cũng gửi tin
 * và đọc tin của bot. Mô hình ở đây theo đúng `payment_settings`: bảng riêng,
 * chỉ đọc/ghi qua endpoint có `['auth','verified']`.
 *
 * @method static updateOrCreate(array $attributes, array $values)
 * @method static where(string $column, mixed $value)
 */
class TelegramSetting extends Model
{
    protected $table = 'telegram_settings';

    protected $fillable = ['key', 'value'];

    /**
     * `bot_token`         — token do @BotFather cấp.
     * `group_chat_id`     — nhóm dự phòng, nhận đơn không khớp thợ nào.
     * `webhook_secret`    — chuỗi bí mật Telegram gửi lại ở header mỗi lần gọi
     *                       webhook, để chặn người ngoài giả request.
     */
    public const KEYS = ['bot_token', 'group_chat_id', 'webhook_secret'];

    /** Khoá không bao giờ trả ra ngoài nguyên văn. */
    public const SECRET_KEYS = ['bot_token', 'webhook_secret'];

    public static function value(string $key, $default = null)
    {
        return static::where('key', $key)->value('value') ?? $default;
    }
}
