<?php

namespace App\Services;

use Core\Helpers\DateHelper;
use Core\Models\Florist;
use Core\Models\Order;
use Core\Models\OrderFloristOffer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Mời thợ nhận đơn: tạo phiếu mời cho mọi thợ khớp thế mạnh rồi bắn Telegram
 * riêng cho từng người. Ai bấm "Tôi nhận đơn" trước thì đơn về người đó
 * (FloristClaimService xử lý phần tranh chấp).
 */
class FloristDispatcher
{
    public function __construct(
        private FloristMatcher $matcher,
        private TelegramService $telegram,
        private OrderPhotos $photos
    ) {}

    /**
     * @return array{moi: int, gui: int, nhom_du_phong: bool}
     */
    public function moiNhanDon(Order $order): array
    {
        $order->loadMissing('orderItems.product');

        // Đơn đã có người nhận thì không mời nữa — tránh gửi trùng khi admin bấm
        // "mời lại" hoặc khi webhook thanh toán chạy hai lần.
        if ($order->florist_id) {
            return ['moi' => 0, 'gui' => 0, 'nhom_du_phong' => false];
        }

        $thoList = $this->matcher->forOrder($order);

        if ($thoList->isEmpty()) {
            $this->banNhomDuPhong($order, 'Không có thợ nào khớp thế mạnh với đơn này.');

            return ['moi' => 0, 'gui' => 0, 'nhom_du_phong' => true];
        }

        $gui = 0;
        // Ảnh mẫu đọc một lần cho cả đơn, gửi cho từng thợ trước tin có nút nhận đơn
        $anh = null;
        foreach ($thoList as $tho) {
            $offer = $this->layHoacTaoPhieu($order, $tho);

            if (! $tho->telegram_chat_id) {
                // Thợ khớp nhưng chưa kết nối Telegram: vẫn tạo phiếu (admin gửi
                // link tay được) nhưng không tính là đã gửi.
                continue;
            }

            // Ảnh trước, tin có nút sau: Telegram không gắn được nút vào album,
            // và tin cuối cùng (có nút) là thứ thợ thấy ngay khi mở chat.
            $anh ??= $this->photos->forOrder($order);
            if ($anh) {
                $this->telegram->sendPhotos((string) $tho->telegram_chat_id, $anh);
            }

            $daGui = $this->telegram->sendWithLink(
                $tho->telegram_chat_id,
                $this->soanTin($order),
                '📋 Xem đơn & nhận đơn',
                $this->linkXemDon($offer->token)
            );

            if ($daGui) {
                $offer->update(['notified_at' => now()]);
                $gui++;
            }
        }

        // Có thợ khớp nhưng không gửi được cho ai (chưa kết nối / Telegram lỗi) —
        // phải cho người thật biết, không thì đơn nằm im.
        if ($gui === 0) {
            $this->banNhomDuPhong(
                $order,
                'Có '.$thoList->count().' thợ khớp nhưng chưa gửi được tin cho ai (chưa kết nối Telegram?).'
            );
        }

        Log::info('FloristDispatcher: da moi tho', [
            'order_id' => $order->id,
            'moi' => $thoList->count(),
            'gui' => $gui,
        ]);

        return ['moi' => $thoList->count(), 'gui' => $gui, 'nhom_du_phong' => $gui === 0];
    }

    /** Báo cho những thợ còn lại là đơn đã có người nhận, đỡ bấm vào rồi thất vọng. */
    public function baoDaCoNguoiNhan(Order $order, Florist $nguoiNhan): void
    {
        $order->loadMissing('floristOffers.florist');

        foreach ($order->floristOffers as $offer) {
            if ($offer->florist_id === $nguoiNhan->id || ! $offer->florist?->telegram_chat_id) {
                continue;
            }

            $this->telegram->send(
                $offer->florist->telegram_chat_id,
                '❌ Đơn <b>#'.$order->id.'</b> đã có <b>'.e($nguoiNhan->name).'</b> nhận. Cảm ơn bạn!'
            );
        }
    }

    private function layHoacTaoPhieu(Order $order, Florist $tho): OrderFloristOffer
    {
        return OrderFloristOffer::firstOrCreate(
            ['order_id' => $order->id, 'florist_id' => $tho->id],
            ['token' => OrderFloristOffer::newToken()]
        );
    }

    private function banNhomDuPhong(Order $order, string $lyDo): void
    {
        $this->telegram->sendToGroup(
            "⚠️ <b>Đơn chưa gửi được cho thợ nào</b>\n".$lyDo."\n\n".$this->soanTin($order)
        );
    }

    private function linkXemDon(string $token): string
    {
        return config('site.url').'/tho/'.$token;
    }

    /**
     * Nội dung tin đơn mới. `$choTho` = tin mời thợ (thêm dòng "ai bấm nhận trước");
     * false = tin báo nhóm shop (NotifyNewOrderJob).
     */
    public function soanTin(Order $order, bool $choTho = true): string
    {
        $items = DB::table('order_items')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('order_items.order_id', $order->id)
            ->get(['order_items.quantity', 'order_items.name as ten_custom', 'order_items.size', 'products.name as ten_sp']);

        $dsMau = $items
            ->map(function ($i) {
                $size = $i->size ? json_decode($i->size, true) : null;
                $chuSize = $size ? ' – Size '.($size['name'] ?? '').(! empty($size['dimension']) ? ' ('.$size['dimension'].')' : '') : '';

                return '• '.e(($i->ten_sp ?? $i->ten_custom ?? 'Mẫu tự thiết kế').$chuSize).' × '.$i->quantity;
            })
            ->implode("\n");

        // Giờ giao lưu UTC, thợ đọc theo giờ VN — sai chỗ này là thợ làm hoa lệch
        // 7 tiếng. Mọi chỗ hiển thị delivery_time đều phải ghim Asia/Ho_Chi_Minh.
        $gioGiao = $order->delivery_time
            ? DateHelper::toVn($order->delivery_time)->format('H:i d/m/Y')
            : 'chưa có';

        $dong = [
            '🌸 <b>ĐƠN MỚI #'.$order->id.'</b>',
            '',
            $dsMau,
            '',
            '💰 '.number_format((float) $order->total_amount, 0, ',', '.').'₫',
            '🕒 Giao: <b>'.$gioGiao.'</b>',
            '📍 '.e($order->delivery_address ?: 'chưa có địa chỉ'),
        ];

        if ($order->card_message) {
            $dong[] = '💌 Thiệp: '.e($order->card_message);
        }

        if ($order->note) {
            $dong[] = '📝 Ghi chú: '.e($order->note);
        }

        if ($choTho) {
            $dong[] = '';
            $dong[] = '<i>Ai bấm nhận trước thì đơn về người đó.</i>';
        }

        return implode("\n", $dong);
    }
}
