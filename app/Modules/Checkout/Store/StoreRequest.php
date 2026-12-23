<?php

namespace App\Modules\Checkout\Store;

use Closure;
use Core\Helpers\DateHelper;
use Core\Helpers\LeadTimeHelper;
use Core\Helpers\PhoneHelper;
use Core\Http\Requests\Concerns\NormalizesCustomerPhone;
use Core\Http\Requests\FormRequest;
use Core\Models\Setting;

class StoreRequest extends FormRequest
{
    use NormalizesCustomerPhone;

    /**
     * Khoảng chờ tối thiểu giữa lúc đặt và lúc giao — tiệm cần thời gian gom hoa,
     * bó và giao tới nơi. Hai con số (số ngày lịch, số tiếng) do admin đặt ở
     * /settings, đọc qua LeadTimeHelper.
     *
     * Chỉ áp dụng cho đơn khách tự đặt online qua giỏ hàng. Đơn lên tại quầy
     * (POST /orders/custom) và đơn admin tạo tay (POST /orders) KHÔNG bị chặn,
     * vì nhân viên biết rõ mình có kịp hay không.
     */
    private const VN_TZ = 'Asia/Ho_Chi_Minh';

    /** Dùng khi bảng settings chưa có số điện thoại nào (khớp fallback bên FE). */
    private const FALLBACK_HOTLINE = '0932452963';

    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'customer_phone' => ['required', 'regex:'.PhoneHelper::REGEX],
            'delivery_address' => 'required|string',
            // ref_id Vietmap khách chọn từ gợi ý địa chỉ — để tính km chính xác.
            // Không bắt buộc: khách gõ tay thì server tra theo chữ (xem ShippingService).
            'delivery_place_id' => 'nullable|string|max:300',
            'delivery_time' => ['required', 'date', $this->minimumLeadTime()],
            'card_message' => 'nullable|string|max:500',
            'promo_code' => 'nullable|string|max:50',
            'payment_mode' => 'nullable|in:full,deposit',
            // Chỉ còn PayOS (VietQR) và PayPal. Chuyển khoản thủ công ('manual') đã
            // gỡ khỏi website 05/12/2026 — đơn thủ công cũ vẫn xử lý ở admin.
            'payment_method' => 'nullable|in:payos,paypal',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            // Key size (App\Services\ProductSizes) — bắt buộc khi mẫu có bảng size, kiểm ở Feature
            'items.*.size' => 'nullable|string|max:20',
        ];
    }

    /**
     * Hai điều kiện cùng phải thoả, tính theo giờ Việt Nam:
     *
     *   1. NGÀY giao phải sau NGÀY đặt ít nhất `order_lead_days` ngày lịch — hoặc
     *      nhiều hơn, nếu trong giỏ có mẫu đặt riêng `products.lead_days` (hoa phải
     *      order từ nước ngoài về). Mẫu chờ lâu nhất quyết định cả đơn.
     *      Với mức mặc định 1: đặt ngày 28 (bất kể mấy giờ) thì sớm nhất giao
     *      là ngày 29. Admin đặt 0 thì bỏ hẳn điều kiện này (cho giao trong ngày).
     *   2. Cách lúc đặt ít nhất `order_lead_hours` tiếng.
     *      Điều kiện này vẫn cần dù đã có điều kiện 1: đặt lúc 23:59 ngày 28 mà
     *      chọn giao 00:01 ngày 29 thì qua được (1), nhưng chỉ cách 2 phút.
     *
     * KHÔNG dùng rule dựng sẵn `after:` của Laravel: nó parse chuỗi theo
     * APP_TIMEZONE (UTC), trong khi form gửi lên là giờ Việt Nam không kèm timezone
     * → lệch 7 tiếng, có thể lệch cả sang ngày khác. Mọi so sánh dưới đây đều quy
     * về giờ VN trước.
     */
    private function minimumLeadTime(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $deliveryAt = DateHelper::parseVnInput(is_string($value) ? $value : null);

            if (! $deliveryAt) {
                return; // định dạng sai — rule `date` đã báo rồi, không báo chồng
            }

            $productIds = $this->productIds();
            $leadDays = LeadTimeHelper::daysForProducts($productIds);
            $leadHours = LeadTimeHelper::hours();

            $deliveryVn = $deliveryAt->copy()->setTimezone(self::VN_TZ);
            $nowVn = now()->setTimezone(self::VN_TZ);
            $earliestDay = $nowVn->copy()->addDays($leadDays)->startOfDay();

            // (1) phải sang ngày khác
            if ($leadDays > 0 && $deliveryVn->lt($earliestDay)) {
                // Chờ lâu vì một mẫu cụ thể thì nói tên mẫu đó ra — khách đang nhìn
                // lịch khoá tới tận tuần sau mà không hiểu vì sao.
                $cham = LeadTimeHelper::slowProducts($productIds);

                $fail(__(':reason Bạn đặt ngày :today nên ngày giao sớm nhất là :earliest. Nếu cần gấp hơn, vui lòng gọi hotline :hotline để tiệm sắp xếp riêng cho bạn.', [
                    'reason' => $cham
                        ? __('Mẫu “:name” trong giỏ phải đặt trước :days ngày.', ['name' => $cham[0]['name'], 'days' => $cham[0]['lead_days']])
                        : __('Tiệm chỉ nhận đơn đặt trước ít nhất :days ngày.', ['days' => $leadDays]),
                    'today' => $nowVn->format('d/m/Y'),
                    'earliest' => $earliestDay->format('d/m/Y'),
                    'hotline' => $this->hotline(),
                ]));

                return; // báo một lỗi thôi, không chồng thêm lỗi giờ
            }

            // (2) vẫn phải cách đủ số tiếng chuẩn bị
            $earliestTime = $nowVn->copy()->addHours($leadHours);

            if ($deliveryVn->lt($earliestTime)) {
                $fail(__('Thời gian giao phải cách lúc đặt ít nhất :hours tiếng để tiệm kịp chuẩn bị hoa. Sớm nhất bạn có thể chọn là :earliest. Nếu cần giao gấp hơn, vui lòng gọi hotline :hotline để tiệm sắp xếp riêng cho bạn.', [
                    'hours' => $leadHours,
                    'earliest' => $earliestTime->format('H:i, d/m/Y'),
                    'hotline' => $this->hotline(),
                ]));
            }
        };
    }

    /**
     * Id sản phẩm trong giỏ, để tra xem mẫu nào cần đặt trước lâu hơn mức chung.
     * Bỏ qua dòng hỏng: rule `items.*.product_id` đã lo phần báo lỗi.
     */
    private function productIds(): array
    {
        $items = $this->input('items');

        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($item) => is_array($item) && isset($item['product_id']) && is_numeric($item['product_id'])
                ? (int) $item['product_id']
                : null,
            $items
        )));
    }

    /**
     * Hotline lấy từ bảng settings để admin đổi được mà không cần deploy —
     * cùng nguồn với useSiteSettings() bên FE. Chỉ truy vấn khi đơn bị từ chối.
     */
    private function hotline(): string
    {
        return Setting::query()
            ->where('type', 'phone')
            ->where('status', 1)
            ->orderBy('sort_order')
            ->value('value') ?: self::FALLBACK_HOTLINE;
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => __('Vui lòng nhập tên người nhận'),
            'customer_phone.required' => __('Vui lòng nhập số liên lạc'),
            'customer_phone.regex' => __('Số điện thoại không hợp lệ'),
            'delivery_address.required' => __('Vui lòng nhập địa chỉ giao hàng'),
            'delivery_time.required' => __('Vui lòng chọn thời gian nhận hàng'),
            'delivery_time.date' => __('Thời gian nhận hàng không hợp lệ'),
            'items.required' => __('Giỏ hàng đang trống'),
        ];
    }
}
