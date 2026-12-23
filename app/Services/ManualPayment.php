<?php

namespace App\Services;

use Core\Models\PaymentSetting;

/**
 * Thanh toán CHUYỂN KHOẢN THỦ CÔNG (cả website tiếng Việt lẫn /en): khách chuyển
 * tiền vào thẻ Visa debit của shop (app ngân hàng, Visa Direct qua Remitly/MoneyGram,
 * hoặc Wise), tải ảnh xác nhận lên, admin kiểm tra tiền đã về rồi bấm xác nhận.
 *
 * Luồng trạng thái ở bảng `payments` (method = 'manual'):
 *   PENDING  — vừa đặt, chờ khách chuyển + tải ảnh (hết hạn sau HOLD_HOURS,
 *              orders:expire-pending dọn và nhả mã giảm giá như đơn PayOS)
 *   REVIEW   — khách đã tải ảnh, chờ admin kiểm tra (không tự hết hạn)
 *   PAID     — admin xác nhận → PaymentReconciler::markPaid, đơn lên 'new'
 *   REJECTED — admin không thấy tiền → markCancelled, nhả mã giảm giá
 *
 * Thông tin thẻ nằm ở `payment_settings` (không phải `settings`) vì GET /settings
 * là công khai; số thẻ chỉ trả cho khách ĐÃ đặt đơn qua GET /orders/track/{uuid}.
 */
class ManualPayment
{
    public const METHOD = 'manual';

    public const STATUS_REVIEW = 'REVIEW';

    /** Khách không tải ảnh trong ngần này giờ thì đơn tự hết hạn. */
    public const HOLD_HOURS = 48;

    /** Ghi chú theo ngôn ngữ: manual_note_en, manual_note_ko… */
    public const NOTE_KEYS = ['manual_note_en', 'manual_note_ko', 'manual_note_zh', 'manual_note_ru', 'manual_note_ja', 'manual_note_es'];

    public const KEYS = ['manual_enabled', 'manual_card_number', 'manual_card_holder', 'manual_bank_name', 'manual_note', ...self::NOTE_KEYS];

    public static function config(): array
    {
        $v = PaymentSetting::whereIn('key', self::KEYS)->pluck('value', 'key');

        return [
            'enabled' => (string) ($v['manual_enabled'] ?? '0') === '1',
            'card_number' => (string) ($v['manual_card_number'] ?? ''),
            'card_holder' => (string) ($v['manual_card_holder'] ?? ''),
            'bank_name' => (string) ($v['manual_bank_name'] ?? ''),
            // Ghi chú cho khách: note ở bản tiếng Việt, note_<mã> ở /<mã> (trống thì dùng note)
            'note' => (string) ($v['manual_note'] ?? ''),
            ...collect(\Core\Enums\Language::codes())->mapWithKeys(fn ($l) => ['note_'.$l => (string) ($v['manual_note_'.$l] ?? '')])->all(),
        ];
    }

    /** Bật VÀ đã nhập số thẻ — thiếu số thẻ thì khách đặt xong cũng không biết chuyển vào đâu. */
    public static function available(): bool
    {
        $c = self::config();

        return $c['enabled'] && preg_replace('/\D/', '', $c['card_number']) !== '';
    }

    /** Thông tin hiện cho khách để chuyển tiền (không gồm cờ bật/tắt). */
    public static function instructions(): array
    {
        $c = self::config();
        unset($c['enabled']);

        return $c;
    }
}
