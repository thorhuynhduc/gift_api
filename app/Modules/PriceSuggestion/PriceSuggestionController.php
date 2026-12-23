<?php

namespace App\Modules\PriceSuggestion;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Giá đề xuất: xem, áp dụng (có log), xem log. Logic ở PriceSuggestionFeature.
 */
class PriceSuggestionController extends Controller
{
    public function __construct(private PriceSuggestionFeature $feature) {}

    public function index(): JsonResponse
    {
        return $this->success($this->feature->list());
    }

    public function apply(Request $request): JsonResponse
    {
        $request->validate([
            'product_ids' => 'required|array|min:1|max:1000',
            'product_ids.*' => 'integer',
        ]);

        return $this->success($this->feature->apply(
            array_map('intval', $request->input('product_ids')),
            auth()->id()
        ));
    }

    public function auto(Request $request): JsonResponse
    {
        $request->validate([
            'product_ids' => 'required|array|min:1|max:1000',
            'product_ids.*' => 'integer',
            'enabled' => 'required|boolean',
        ]);

        return $this->success($this->feature->setAuto(
            array_map('intval', $request->input('product_ids')),
            $request->boolean('enabled'),
            auth()->id()
        ));
    }

    public function laborTiers(Request $request): JsonResponse
    {
        $request->validate(['tiers' => 'required|array']);

        try {
            return $this->success($this->feature->setLaborTiers($request->input('tiers'), auth()->id()));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['tiers' => $e->getMessage()]);
        }
    }

    /** Bậc markup F theo tổng chi phí: [{from, percent}] */
    public function markupTiers(Request $request): JsonResponse
    {
        $request->validate(['tiers' => 'required|array']);

        try {
            return $this->success($this->feature->setMarkupTiers($request->input('tiers'), auth()->id()));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['tiers' => $e->getMessage()]);
        }
    }

    /** Công thức A–F: hệ số nhân, túi + thiệp, phí nền tảng %, markup %. */
    public function formula(Request $request): JsonResponse
    {
        $request->validate([
            'multipliers' => 'sometimes|array',
            'multipliers.*' => 'integer',
            'bag_card_cost' => 'sometimes|integer',
            'platform_percent' => 'sometimes|integer',
            'markup_percent' => 'sometimes|integer',
            'complex_wrap_cost' => 'sometimes|integer',
        ]);

        try {
            return $this->success($this->feature->setFormula(
                $request->only(\App\Services\PricingConfig::FORMULA_KEYS),
                auth()->id()
            ));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['formula' => $e->getMessage()]);
        }
    }

    /** Phụ kiện tự cộng theo danh mục: [{category_id, accessory_cost}] */
    public function categoryAccessories(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => 'required|array|min:1|max:200',
            'items.*.category_id' => 'required|integer|exists:categories,id',
            'items.*.accessory_cost' => 'required|integer|min:0|max:100000000',
        ]);

        return $this->success($this->feature->setCategoryAccessories($data['items'], auth()->id()));
    }

    public function logs(Request $request): JsonResponse
    {
        return $this->success($this->feature->logs((int) $request->input('per_page', 50), $request->input('product_id')));
    }
}
