<?php

namespace App\Modules\Setting\Update;

use App\Services\SeasonTheme;
use App\Services\ShippingService;
use Core\Helpers\LeadTimeHelper;
use Core\Http\Requests\FormRequest;
use Core\Models\Setting;

class UpdateRequest extends FormRequest
{
    /**
     * Dòng cấu hình thường (địa chỉ, hotline…) không ràng buộc gì — value là chữ tự do.
     *
     * Riêng các dòng SỐ (thời gian đặt trước, bảng giá ship) thì value BẮT BUỘC là
     * số nguyên: validate đơn và tính phí ship đọc thẳng con số này, gõ nhầm thành
     * chữ là cả website âm thầm rơi về mức mặc định. Cũng không cho đổi `type` của
     * chúng sang loại khác, vì Checkout và website tìm chúng theo đúng type.
     */
    public function rules(): array
    {
        // Dòng giao diện mùa lễ: value là JSON, kiểm cấu trúc ở SeasonTheme
        if ($this->laSeasonTheme()) {
            return self::seasonThemeRules();
        }

        $type = $this->numericType();

        if (! $type) {
            return [];
        }

        $max = self::numericMax()[$type];

        return [
            'value' => ['required', 'integer', 'min:0', 'max:'.$max],
            'type' => ['nullable', 'in:'.$type],
        ];
    }

    public function messages(): array
    {
        return [
            'value.required' => 'Vui lòng nhập số',
            'value.integer' => 'Giá trị phải là số nguyên',
            'value.min' => 'Giá trị không được nhỏ hơn 0',
            'value.max' => 'Giá trị vượt quá mức cho phép',
            'type.in' => 'Không đổi được loại của dòng cấu hình này',
        ];
    }

    /** @return array<string, int> type dòng cấu hình kiểu số → giá trị tối đa */
    public static function numericMax(): array
    {
        return [
            LeadTimeHelper::TYPE_DAYS => LeadTimeHelper::MAX_DAYS,
            LeadTimeHelper::TYPE_HOURS => LeadTimeHelper::MAX_HOURS,
        ] + ShippingService::MAX;
    }

    /** Rule cho value của dòng `season_theme` (dùng chung với StoreRequest). */
    public static function seasonThemeRules(): array
    {
        return [
            'value' => ['required', function ($attr, $value, $fail) {
                if ($loi = SeasonTheme::loi($value)) {
                    $fail($loi);
                }
            }],
            'type' => ['nullable', 'in:'.SeasonTheme::TYPE],
        ];
    }

    /** Như numericType(): xét cả type trong DB để không né được bằng cách gửi type khác. */
    private function laSeasonTheme(): bool
    {
        $current = Setting::query()->whereKey($this->route('id'))->value('type');

        return $current === SeasonTheme::TYPE || $this->input('type') === SeasonTheme::TYPE;
    }

    /**
     * Xét theo type ĐANG lưu trong DB chứ không chỉ type client gửi lên — nếu chỉ
     * tin client thì gửi kèm `type=other` là né sạch ràng buộc bên trên.
     */
    private function numericType(): ?string
    {
        $current = Setting::query()->whereKey($this->route('id'))->value('type');

        foreach ([$current, $this->input('type')] as $type) {
            if (is_string($type) && array_key_exists($type, self::numericMax())) {
                return $type;
            }
        }

        return null;
    }
}
