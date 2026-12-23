<?php

namespace App\Modules\Payment\Manual;

use App\Services\ManualPayment;
use App\Services\PayPalService;
use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chuyển khoản thủ công — xem App\Services\ManualPayment. Gom các bước nhỏ vào
 * một controller (mỗi bước chỉ vài dòng), logic nằm ở ManualPaymentFeature.
 */
class ManualPaymentController extends Controller
{
    public function __construct(private ManualPaymentFeature $feature) {}

    /** Public — website hỏi có hiện lựa chọn chuyển khoản không. Không trả số thẻ. */
    public function methods(): JsonResponse
    {
        return $this->success([
            'payos' => true,
            // Chuyển khoản thủ công đã gỡ khỏi website: luôn false để trang cũ
            // còn trong bộ nhớ trình duyệt không hiện lựa chọn này nữa
            'manual' => false,
            // PayPal: Client ID là khoá CÔNG KHAI (nạp PayPal JS SDK), secret không bao giờ ra ngoài
            'paypal' => PayPalService::configured(),
            // Phí PayPal (percent, fixed USD, fx) — website dùng để báo trước số USD
            'paypal_fee' => PayPalService::fees(),
        ]);
    }

    /** Public theo UUID đơn — khách tải ảnh xác nhận chuyển khoản. */
    public function uploadProof(Request $request, string $uuid): JsonResponse
    {
        $request->validate(
            ['file' => 'required|file|mimes:jpg,jpeg,png,webp,heic,heif,pdf|max:10240'],
            [
                'file.required' => __('Vui lòng chọn ảnh xác nhận chuyển khoản.'),
                'file.mimes' => __('Chỉ nhận ảnh (JPG, PNG, WEBP, HEIC) hoặc PDF.'),
                'file.max' => __('Ảnh quá lớn (tối đa 10MB).'),
            ]
        );

        return $this->success($this->feature->uploadProof($uuid, $request->file('file')));
    }

    public function index(Request $request): JsonResponse
    {
        $status = strtoupper((string) $request->query('status', ManualPayment::STATUS_REVIEW));

        return $this->success($this->feature->list($status === 'ALL' ? 'all' : $status));
    }

    public function proof(string $orderCode): Response
    {
        return Storage::response($this->feature->proofPath($orderCode), null, ['Cache-Control' => 'private, no-store']);
    }

    public function confirm(string $orderCode): JsonResponse
    {
        return $this->success($this->feature->confirm($orderCode));
    }

    public function reject(string $orderCode): JsonResponse
    {
        return $this->success($this->feature->reject($orderCode));
    }

    public function settings(): JsonResponse
    {
        return $this->success($this->feature->settings());
    }

    public function saveSettings(Request $request): JsonResponse
    {
        $request->validate([
            'enabled' => 'sometimes|boolean',
            'card_number' => 'sometimes|nullable|string|max:40',
            'card_holder' => 'sometimes|nullable|string|max:100',
            'bank_name' => 'sometimes|nullable|string|max:100',
            'note' => 'sometimes|nullable|string|max:2000',
            ...array_fill_keys(array_map(fn ($l) => 'note_'.$l, \Core\Enums\Language::codes()), 'sometimes|nullable|string|max:2000'),
        ]);

        return $this->success($this->feature->saveSettings($request->only(['enabled', 'card_number', 'card_holder', 'bank_name', 'note', ...array_map(fn ($l) => 'note_'.$l, \Core\Enums\Language::codes())])));
    }
}
