<?php

namespace App\Modules\Order\Invoice;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Services\AmountInWords;
use Core\Enums\Language;
use Core\Models\Invoice;
use Core\Models\Order;
use Core\Models\OrderItem;
use Core\Models\Setting;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hoá đơn bán hàng cho khách lẻ (không phải hoá đơn VAT).
 *
 * Cấp số ở lần xuất đầu (bảng `invoices`, một đơn một số), các lần sau trả lại
 * đúng số + ngày cũ. Số tiền là số HIỆN TẠI của đơn — sửa đơn rồi in lại thì
 * tiền đổi theo, số hoá đơn giữ nguyên. Admin dựng trang in từ dữ liệu này
 * (admin/src/views/orders/InvoiceView.vue), nhãn chữ dịch ở phía admin.
 */
class InvoiceFeature
{
    /** Đơn chưa trả tiền / đã huỷ / đã hoàn không có hoá đơn bán hàng. */
    public const BLOCKED_STATUSES = ['pending_payment', 'cancelled', 'refunded'];

    public function handle(int $orderId, ?string $lang, ?string $issuedBy): array
    {
        $lang = self::lang($lang);
        $order = Order::with(['orderItems.product', 'promoRedemption'])->findOrFail($orderId);

        throw_if(
            in_array($order->order_status, self::BLOCKED_STATUSES, true),
            BusinessException::class,
            'Đơn đang chờ thanh toán, đã huỷ hoặc đã hoàn tiền nên không xuất hoá đơn.',
            ExceptionCode::BAD_REQUEST,
            Response::HTTP_UNPROCESSABLE_ENTITY
        );

        $invoice = $this->capSo($order->id, $issuedBy);
        $items = $order->orderItems->map(fn (OrderItem $i) => $this->dong($i, $lang))->values();
        $total = (int) $order->total_amount;
        $payment = DB::table('payments')->where('order_id', $order->id)->latest('id')->first();

        return [
            'number' => $invoice->number,
            'issued_at' => $invoice->issued_at->toIso8601String(),
            'lang' => $lang,
            'shop' => $this->shop(),
            'order' => [
                'id' => $order->id,
                'created_at' => $order->created_at?->toIso8601String(),
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'delivery_address' => $order->delivery_address,
                'delivery_time' => $order->delivery_time?->toIso8601String(),
                'card_message' => $order->card_message,
            ],
            'items' => $items,
            'subtotal' => $items->sum('amount'),
            'shipping_fee' => (int) $order->shipping_fee,
            'discount' => (int) ($order->promoRedemption?->discount_amount ?? 0),
            'promo_code' => $order->promoRedemption?->code,
            // Tổng lấy đúng số trên đơn, không cộng lại từ các dòng (sàn 2.000₫, đơn sửa tay…)
            'total' => $total,
            'paid' => (int) $order->paid_amount,
            'remaining' => (int) $order->remaining_amount,
            'payment' => [
                'method' => in_array($payment?->method, ['payos', 'paypal', 'manual'], true) ? $payment->method : 'other',
                'usd' => $payment?->method === 'paypal' && $payment->status === 'PAID' ? $payment->charged_amount : null,
                'status' => $order->payment_status,
            ],
            'amount_in_words' => match ($lang) {
                'vi' => AmountInWords::vi($total),
                'en' => AmountInWords::en($total),
                default => null,
            },
            'track_url' => config('site.url').($lang === 'vi' ? '' : '/'.$lang).'/don-hang/'.$order->uuid,
        ];
    }

    /** `vi` hoặc một mã trong Core\Enums\Language; mã lạ → `vi`. */
    public static function lang(?string $lang): string
    {
        return in_array($lang, Language::codes(), true) ? $lang : 'vi';
    }

    /** Lấy hoá đơn đã có hoặc cấp số mới; hai request cùng lúc vẫn chỉ ra một số. */
    private function capSo(int $orderId, ?string $issuedBy): Invoice
    {
        try {
            $invoice = Invoice::firstOrCreate(['order_id' => $orderId], ['issued_at' => now(), 'issued_by' => $issuedBy]);
        } catch (UniqueConstraintViolationException) {
            $invoice = Invoice::where('order_id', $orderId)->firstOrFail();
        }

        if (! $invoice->number) {
            $invoice->update(['number' => Invoice::numberFor($invoice->id)]);
        }

        return $invoice;
    }

    private function dong(OrderItem $i, string $lang): array
    {
        $p = $i->product;
        $size = is_array($i->size) ? ($i->size['name'] ?? null) : null;
        $dich = $p && $lang !== 'vi' ? $p->getAttribute('name_'.$lang) : null;

        // Mẫu có size: tên dòng đơn đã kèm "– Size X", tách ra để in cột size riêng
        $name = match (true) {
            $size !== null && $p !== null => $dich ?: $p->name,
            // Đơn admin chọn sản phẩm không lưu tên ở dòng đơn → lấy tên sản phẩm
            default => $dich ?: ($i->name ?: $p?->name),
        };

        return [
            'name' => $name,
            'size' => $size,
            'quantity' => (int) $i->quantity,
            'unit_price' => (int) $i->unit_price,
            'amount' => (int) $i->unit_price * (int) $i->quantity,
        ];
    }

    private function shop(): array
    {
        $s = Setting::query()->whereIn('type', ['address', 'phone', 'email'])->pluck('value', 'type');

        return [
            'name' => 'Gift Da Nang',
            // Tên pháp lý + mã số trên Giấy chứng nhận đăng ký hộ kinh doanh
            'legal_name' => config('site.business.legal_name'),
            'reg_no' => config('site.business.reg_no'),
            'address' => $s['address'] ?? config('site.business.address'),
            'phone' => $s['phone'] ?? null,
            'email' => $s['email'] ?? null,
            'website' => preg_replace('#^https?://#', '', (string) config('site.url')),
        ];
    }
}
