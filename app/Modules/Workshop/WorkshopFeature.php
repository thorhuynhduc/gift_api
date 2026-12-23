<?php

namespace App\Modules\Workshop;

use App\Services\WorkshopBookingService;
use Core\Helpers\DateHelper;
use Core\Models\Workshop;
use Core\Models\WorkshopBooking;
use Core\Models\WorkshopImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class WorkshopFeature
{
    public function __construct(private WorkshopBookingService $bookings) {}

    /** Danh sách cho khách: buổi đang mở, chưa diễn ra, sớm nhất trước. */
    public function publicList(): array
    {
        return Workshop::with(['images', 'banner'])
            ->where('status', Workshop::STATUS_OPEN)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get()
            ->map(fn ($w) => $this->present($w))
            ->all();
    }

    /** Admin: mọi buổi (cả nháp, đã qua), mới nhất trước, kèm số đăng ký. */
    public function adminList(): array
    {
        $paid = DB::table('workshop_bookings')->where('status', WorkshopBooking::STATUS_PAID)
            ->groupBy('workshop_id')->selectRaw('workshop_id, SUM(quantity) q, SUM(amount) a')->get()->keyBy('workshop_id');

        return Workshop::with(['images', 'banner'])->orderByDesc('starts_at')->get()
            ->map(fn ($w) => $this->present($w) + [
                'paid_seats' => (int) ($paid[$w->id]->q ?? 0),
                'revenue' => (int) ($paid[$w->id]->a ?? 0),
            ])->all();
    }

    /** Chi tiết công khai theo slug (bản nháp không lộ ra). */
    public function publicDetail(string $slug): array
    {
        $w = Workshop::with(['images', 'banner'])->where('slug', $slug)->where('status', '!=', Workshop::STATUS_DRAFT)->firstOrFail();

        return $this->present($w);
    }

    public function store(array $data): array
    {
        $w = DB::transaction(function () use ($data) {
            $w = Workshop::create($this->fields($data) + [
                'uuid' => (string) Uuid::uuid4(),
                'slug' => $this->slug($data['title'], $data['starts_at']),
            ]);
            $this->syncImages($w, $data['images'] ?? [], $data['banner'] ?? null);

            return $w;
        });

        return $this->present($w->fresh(['images', 'banner']));
    }

    public function update(int $id, array $data): array
    {
        $w = Workshop::findOrFail($id);
        DB::transaction(function () use ($w, $data) {
            $w->update($this->fields($data));
            if (! empty($data['slug'])) {
                $w->update(['slug' => $data['slug']]);
            }
            if (array_key_exists('images', $data) || array_key_exists('banner', $data)) {
                $this->syncImages(
                    $w,
                    array_key_exists('images', $data) ? ($data['images'] ?? []) : $w->images()->pluck('uuid')->all(),
                    array_key_exists('banner', $data) ? $data['banner'] : $w->banner()->value('uuid'),
                );
            }
        });

        return $this->present($w->fresh(['images', 'banner']));
    }

    public function delete(int $id): bool
    {
        return (bool) Workshop::findOrFail($id)->delete();
    }

    public function book(string $slug, array $data, string $locale): array
    {
        $w = Workshop::where('slug', $slug)->firstOrFail();

        return $this->bookings->create($w, $data, $locale);
    }

    /** Trang xác nhận của khách — tra bằng uuid (không đoán được), không lộ số điện thoại. */
    public function bookingPublic(string $uuid): array
    {
        $b = $this->bookings->sync(WorkshopBooking::with(['workshop.images', 'workshop.banner'])->where('uuid', $uuid)->firstOrFail());
        $w = $b->workshop;

        return [
            'uuid' => $b->uuid,
            'code' => 'WS'.str_pad((string) $b->id, 5, '0', STR_PAD_LEFT),
            'name' => $b->name,
            'quantity' => $b->quantity,
            'amount' => $b->amount,
            'status' => $b->status,
            'checkout_url' => $b->status === WorkshopBooking::STATUS_PENDING && $b->hold_until?->isFuture() ? $b->checkout_url : null,
            'hold_until' => $b->hold_until?->toIso8601String(),
            'workshop' => $w ? $this->present($w) : null,
        ];
    }

    /** Admin: học viên của một buổi. Mặc định chỉ lượt đã trả; all=1 kèm cả lượt bỏ dở. */
    public function bookingsOf(int $workshopId, bool $all): array
    {
        $q = WorkshopBooking::where('workshop_id', $workshopId)->orderBy('id');
        if (! $all) {
            $q->where('status', WorkshopBooking::STATUS_PAID);
        }

        return $q->get()->map(fn ($b) => [
            'id' => $b->id,
            'code' => 'WS'.str_pad((string) $b->id, 5, '0', STR_PAD_LEFT),
            'name' => $b->name, 'phone' => $b->phone, 'email' => $b->email,
            'quantity' => $b->quantity, 'note' => $b->note, 'amount' => $b->amount,
            'status' => $b->status, 'source' => $b->source, 'locale' => $b->locale,
            'paid_at' => $b->paid_at?->toIso8601String(),
            'checked_in_at' => $b->checked_in_at?->toIso8601String(),
            'created_at' => $b->created_at?->toIso8601String(),
        ])->all();
    }

    public function addManual(int $workshopId, array $data): array
    {
        $b = $this->bookings->createManual(Workshop::findOrFail($workshopId), $data);

        return ['id' => $b->id];
    }

    public function checkIn(int $bookingId, bool $on): array
    {
        $b = WorkshopBooking::findOrFail($bookingId);
        $b->update(['checked_in_at' => $on ? now() : null]);

        return ['checked_in_at' => $b->checked_in_at?->toIso8601String()];
    }

    private function present(Workshop $w): array
    {
        $taken = WorkshopBookingService::seatsTaken($w->id);

        return [
            'id' => $w->id,
            'slug' => $w->slug,
            'title' => $w->title,
            'summary' => $w->summary,
            'description' => $w->description,
            'takeaway' => $w->takeaway,
            ...collect(\Core\Enums\Language::columns(['title', 'summary', 'description', 'takeaway']))
                ->mapWithKeys(fn ($c) => [$c => $w->{$c}])->all(),
            'location' => $w->location,
            'starts_at' => $w->starts_at->toIso8601String(),
            'duration_minutes' => $w->duration_minutes,
            'price' => $w->price,
            'capacity' => $w->capacity,
            'seats_left' => max(0, $w->capacity - $taken),
            'status' => $w->status,
            'bookable' => WorkshopBookingService::openForBooking($w) && $taken < $w->capacity,
            'images' => $w->images->map(fn ($i) => [
                'uuid' => $i->uuid, 'url' => $i->url, 'url_medium' => $i->url_medium, 'url_thumbnail' => $i->url_thumbnail,
            ])->values(),
            'banner' => $w->banner ? [
                'uuid' => $w->banner->uuid, 'url' => $w->banner->url, 'url_medium' => $w->banner->url_medium, 'url_thumbnail' => $w->banner->url_thumbnail,
            ] : null,
        ];
    }

    private function fields(array $d): array
    {
        $f = array_intersect_key($d, array_flip([
            'title', 'summary', 'description', 'takeaway',
            ...\Core\Enums\Language::columns(['title', 'summary', 'description', 'takeaway']),
            'location', 'duration_minutes', 'price', 'capacity', 'status',
        ]));
        if (! empty($d['starts_at'])) {
            // Admin nhập giờ VN — gotcha #3
            $f['starts_at'] = DateHelper::parseVnInput($d['starts_at']);
        }

        return $f;
    }

    private function slug(string $title, string $startsAt): string
    {
        $goc = Str::slug($title).'-'.DateHelper::parseVnInput($startsAt)->setTimezone('Asia/Ho_Chi_Minh')->format('dmY');
        $slug = $goc;
        for ($i = 2; Workshop::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = $goc.'-'.$i;
        }

        return $slug;
    }

    /**
     * Giữ đúng các ảnh trong danh sách uuid + ảnh banner (tải lên trước qua POST /file/upload for=workshop).
     * Ảnh không còn trong danh sách nào thì xoá.
     */
    private function syncImages(Workshop $w, array $uuids, ?string $banner): void
    {
        $uuids = array_values(array_diff($uuids, [$banner]));
        $giu = array_filter([...$uuids, $banner]);
        WorkshopImage::where('workshop_id', $w->id)->whereNotIn('uuid', $giu)->delete();
        WorkshopImage::whereIn('uuid', $uuids)->update(['workshop_id' => $w->id, 'is_banner' => false]);
        if ($banner) {
            WorkshopImage::where('uuid', $banner)->update(['workshop_id' => $w->id, 'is_banner' => true]);
        }
    }
}
