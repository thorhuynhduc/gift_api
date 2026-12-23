<?php

namespace App\Modules\Workshop;

use App\Services\WorkshopBookingService;
use Core\Http\Controllers\Controller;
use Core\Models\Workshop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Workshop cắm hoa: khách xem + đăng ký (thu đủ qua PayOS), admin quản lý buổi
 * và học viên. Logic ở WorkshopFeature / App\Services\WorkshopBookingService.
 */
class WorkshopController extends Controller
{
    public function __construct(private WorkshopFeature $feature) {}

    public function index(Request $request): JsonResponse
    {
        // Admin (all=1) xem cả nháp, buổi đã qua và doanh thu — chỉ vai trò admin
        if ($request->boolean('all') && \App\Services\RolePermissions::isAdmin(auth('api')->user()?->role)) {
            return $this->success($this->feature->adminList());
        }

        return $this->success($this->feature->publicList());
    }

    public function show(string $slug): JsonResponse
    {
        return $this->success($this->feature->publicDetail($slug));
    }

    public function store(Request $request): JsonResponse
    {
        return $this->success($this->feature->store($this->validated($request, true)));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $this->validated($request, false);
        // Đổi đường dẫn: chỉ chữ thường/số/gạch ngang, không trùng buổi nào (kể cả đã xoá mềm)
        $data += $request->validate([
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('workshops', 'slug')->ignore($id)],
        ]);

        return $this->success($this->feature->update($id, $data));
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->success($this->feature->delete($id));
    }

    public function book(Request $request, string $slug): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]{8,20}$/'],
            'email' => 'nullable|email|max:190',
            'quantity' => 'required|integer|min:1|max:'.WorkshopBookingService::MAX_PER_BOOKING,
            'note' => 'nullable|string|max:1000',
        ]);

        return $this->success($this->feature->book($slug, $data, (string) app()->getLocale()));
    }

    public function booking(string $uuid): JsonResponse
    {
        return $this->success($this->feature->bookingPublic($uuid));
    }

    public function bookings(Request $request, int $id): JsonResponse
    {
        return $this->success($this->feature->bookingsOf($id, $request->boolean('all')));
    }

    public function addBooking(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:190',
            'quantity' => 'required|integer|min:1|max:50',
            'amount' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:1000',
        ]);

        return $this->success($this->feature->addManual($id, $data));
    }

    public function checkIn(Request $request, int $bookingId): JsonResponse
    {
        $request->validate(['checked_in' => 'required|boolean']);

        return $this->success($this->feature->checkIn($bookingId, $request->boolean('checked_in')));
    }

    private function validated(Request $request, bool $tao): array
    {
        $bat = $tao ? 'required' : 'sometimes';

        return $request->validate([
            // Bản dịch en/ko/zh/ru/ja/es của chữ hiển thị — trống = hiện tiếng Việt
            ...array_fill_keys(\Core\Enums\Language::columns(['title']), 'nullable|string|max:190'),
            ...array_fill_keys(\Core\Enums\Language::columns(['summary']), 'nullable|string|max:2000'),
            ...array_fill_keys(\Core\Enums\Language::columns(['description']), 'nullable|string'),
            ...array_fill_keys(\Core\Enums\Language::columns(['takeaway']), 'nullable|string|max:255'),
            'title' => "$bat|string|max:190",
            'summary' => 'nullable|string|max:2000',
            'description' => 'nullable|string',
            'takeaway' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'starts_at' => "$bat|date",
            'duration_minutes' => 'nullable|integer|min:15|max:1440',
            'price' => "$bat|integer|min:2000",
            'capacity' => "$bat|integer|min:1|max:500",
            'status' => ['sometimes', Rule::in(Workshop::STATUSES)],
            'images' => 'nullable|array',
            'images.*' => 'string',
            'banner' => 'nullable|string',
        ]);
    }
}
