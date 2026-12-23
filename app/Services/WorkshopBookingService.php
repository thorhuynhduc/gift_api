<?php

namespace App\Services;

use Core\Helpers\DateHelper;
use Core\Models\Workshop;
use Core\Models\WorkshopBooking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Ramsey\Uuid\Uuid;
use Throwable;

/**
 * Đăng ký workshop: thu ĐỦ tiền qua PayOS, không hoàn tiền.
 *
 * Giữ chỗ: tạo lượt `pending` giữ chỗ HOLD_MINUTES phút (link PayOS hết hạn
 * cùng lúc). Chỗ đã chiếm = lượt `paid` + lượt `pending` còn trong hạn giữ —
 * hết hạn là tự nhả, không cần chờ lệnh dọn. Tạo lượt khoá dòng workshop
 * (lockForUpdate) để hai người bấm cùng lúc không bán quá số chỗ.
 *
 * Tiền về qua đúng hai đường như đơn hoa (webhook PayOS và trang kết quả hỏi
 * trạng thái) — cả hai đi qua PaymentReconciler, nó nhận ra mã thuộc workshop
 * (handles()) rồi gọi markPaid()/markCancelled() ở đây.
 *
 * Trả tiền trễ sau khi hết giữ chỗ vẫn ghi `paid` (tiền đã thu) — nếu lúc đó
 * buổi đã đủ người thì báo Telegram để shop xử lý.
 */
class WorkshopBookingService
{
    public const HOLD_MINUTES = 15;

    public const MAX_PER_BOOKING = 10;

    public function __construct(private PayOSService $payOS, private TelegramService $telegram) {}

    /** Số chỗ đã chiếm: đã trả + đang giữ chỗ còn hạn. */
    public static function seatsTaken(int $workshopId): int
    {
        return (int) DB::table('workshop_bookings')
            ->where('workshop_id', $workshopId)
            ->where(fn ($q) => $q->where('status', WorkshopBooking::STATUS_PAID)
                ->orWhere(fn ($q2) => $q2->where('status', WorkshopBooking::STATUS_PENDING)->where('hold_until', '>', now())))
            ->sum('quantity');
    }

    /** Buổi còn nhận đăng ký không (mở, chưa bắt đầu). */
    public static function openForBooking(Workshop $w): bool
    {
        return $w->status === Workshop::STATUS_OPEN && $w->starts_at->isFuture();
    }

    /**
     * Tạo lượt đăng ký + link PayOS. Lỗi PayOS thì rollback, không để lượt mồ côi giữ chỗ.
     *
     * @return array{uuid: string, checkout_url: string, order_code: int, amount: int}
     */
    public function create(Workshop $workshop, array $data, string $locale): array
    {
        return DB::transaction(function () use ($workshop, $data, $locale) {
            $w = Workshop::whereKey($workshop->id)->lockForUpdate()->firstOrFail();

            if (! self::openForBooking($w)) {
                throw ValidationException::withMessages(['workshop' => __('Buổi workshop này đã ngừng nhận đăng ký.')]);
            }
            $sl = (int) $data['quantity'];
            $conLai = $w->capacity - self::seatsTaken($w->id);
            if ($sl > $conLai) {
                throw ValidationException::withMessages(['quantity' => $conLai > 0
                    ? __('Chỉ còn :n chỗ.', ['n' => $conLai])
                    : __('Buổi workshop này đã hết chỗ.')]);
            }

            $hold = now()->addMinutes(self::HOLD_MINUTES);
            $b = WorkshopBooking::create([
                'uuid' => (string) Uuid::uuid4(),
                'workshop_id' => $w->id,
                'name' => trim($data['name']),
                'phone' => trim($data['phone']),
                'email' => $data['email'] ?? null,
                'quantity' => $sl,
                'note' => $data['note'] ?? null,
                'amount' => $w->price * $sl,
                'status' => WorkshopBooking::STATUS_PENDING,
                'hold_until' => $hold,
                'locale' => \Core\Enums\Language::fromLocale($locale)?->value ?? 'vi',
            ]);

            $trang = config('site.url').($b->locale !== 'vi' ? '/'.$b->locale : '').'/workshop/dat-cho/'.$b->uuid;
            $link = $this->payOS->createPaymentLink([
                'order_code' => $this->payOS->newOrderCode(),
                'amount' => $b->amount,
                'description' => 'WS '.$b->id,
                'items' => [['name' => mb_substr('Workshop '.$w->title, 0, 50), 'quantity' => $sl, 'price' => $w->price]],
                'return_url' => $trang,
                'cancel_url' => $trang,
                'expired_at' => $hold->getTimestamp(),
            ]);

            $b->update(['order_code' => $link['orderCode'], 'checkout_url' => $link['checkoutUrl']]);

            return ['uuid' => $b->uuid, 'checkout_url' => $link['checkoutUrl'], 'order_code' => (int) $link['orderCode'], 'amount' => $b->amount];
        });
    }

    /** Shop tự thêm học viên đã thu tiền ngoài (tiền mặt, chuyển khoản tay). Không chặn theo số chỗ. */
    public function createManual(Workshop $w, array $data): WorkshopBooking
    {
        return WorkshopBooking::create([
            'uuid' => (string) Uuid::uuid4(),
            'workshop_id' => $w->id,
            'name' => trim($data['name']),
            'phone' => trim($data['phone']),
            'email' => $data['email'] ?? null,
            'quantity' => (int) $data['quantity'],
            'note' => $data['note'] ?? null,
            'amount' => isset($data['amount']) ? (int) $data['amount'] : $w->price * (int) $data['quantity'],
            'status' => WorkshopBooking::STATUS_PAID,
            'source' => 'admin',
            'paid_at' => now(),
        ]);
    }

    public function handles(int|string $orderCode): bool
    {
        return DB::table('workshop_bookings')->where('order_code', $orderCode)->exists();
    }

    /** Ghi nhận đã thu tiền. true = vừa đổi trạng thái (gọi trùng thì false). */
    public function markPaid(int|string $orderCode): bool
    {
        $doi = DB::table('workshop_bookings')->where('order_code', $orderCode)
            ->where('status', '!=', WorkshopBooking::STATUS_PAID)
            ->update(['status' => WorkshopBooking::STATUS_PAID, 'paid_at' => now(), 'updated_at' => now()]) > 0;

        if ($doi) {
            $b = WorkshopBooking::with('workshop')->where('order_code', $orderCode)->first();
            Log::info('Workshop: da thu tien', ['orderCode' => $orderCode, 'booking_id' => $b?->id]);
            $this->baoTelegram($b);
        }

        return $doi;
    }

    public function markCancelled(int|string $orderCode, string $status = 'CANCELLED'): bool
    {
        return DB::table('workshop_bookings')->where('order_code', $orderCode)
            ->where('status', WorkshopBooking::STATUS_PENDING)
            ->update([
                'status' => $status === 'EXPIRED' ? WorkshopBooking::STATUS_EXPIRED : WorkshopBooking::STATUS_CANCELLED,
                'updated_at' => now(),
            ]) > 0;
    }

    /** Lượt còn `pending` thì hỏi PayOS để cập nhật (trang xác nhận gọi). */
    public function sync(WorkshopBooking $b): WorkshopBooking
    {
        if ($b->status !== WorkshopBooking::STATUS_PENDING || ! $b->order_code) {
            return $b;
        }
        try {
            $st = strtoupper((string) ($this->payOS->getPaymentInfo($b->order_code)['status'] ?? ''));
            if ($st === 'PAID') {
                $this->markPaid($b->order_code);
            } elseif (in_array($st, ['CANCELLED', 'EXPIRED'], true)) {
                $this->markCancelled($b->order_code, $st);
            }
        } catch (Throwable $e) {
            Log::warning('Workshop: khong hoi duoc PayOS', ['orderCode' => $b->order_code, 'e' => $e->getMessage()]);
        }

        return $b->refresh();
    }

    private function baoTelegram(?WorkshopBooking $b): void
    {
        if (! $b || ! $b->workshop) {
            return;
        }
        $w = $b->workshop;
        $daChiem = self::seatsTaken($w->id);
        $text = "🌸 <b>Đăng ký workshop mới</b>\n"
            .e($w->title).' — '.DateHelper::toVn($w->starts_at)->format('H:i d/m/Y')."\n"
            .e($b->name).' · '.e($b->phone).' · '.$b->quantity." người\n"
            .'Đã thu: '.number_format($b->amount, 0, ',', '.')."₫\n"
            ."Đã kín {$daChiem}/{$w->capacity} chỗ"
            .($daChiem > $w->capacity ? "\n⚠️ Vượt số chỗ (khách trả tiền sau khi hết hạn giữ chỗ)" : '');
        try {
            $this->telegram->sendToGroup($text);
        } catch (Throwable $e) {
            Log::warning('Workshop: khong gui duoc Telegram', ['e' => $e->getMessage()]);
        }
    }
}
