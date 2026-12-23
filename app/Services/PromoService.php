<?php

namespace App\Services;

use App\Enums\ExceptionCode;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use Core\Models\Order;
use Core\Models\Promo;
use Core\Models\PromoCode;
use Core\Models\PromoRedemption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Kiểm tra và ghi nhận việc dùng mã giảm giá.
 *
 * Có HAI loại mã, khách nhập vào cùng một ô nên service này tra cả hai:
 *
 *   1. Mã riêng (`promo_codes`) — admin tạo cho từng khách, dùng đúng MỘT lần
 *      rồi chết hẳn, bất kể ai dùng. Dùng cho chiến dịch follow mạng xã hội.
 *   2. Thẻ ưu đãi dùng chung (`promos`) — một mã cho mọi khách, giới hạn theo
 *      số điện thoại (`per_phone_limit`), có thể chỉ dành cho khách mua lần đầu.
 *
 * Mã riêng được tra TRƯỚC vì nó cụ thể hơn.
 * Cả hai loại đều không có hạn sử dụng (theo yêu cầu), chỉ bật/tắt bằng `status`.
 */
class PromoService
{
    /** Chuẩn hoá số điện thoại về dạng chỉ chữ số để so khớp ổn định. */
    public static function normalizePhone(?string $phone): string
    {
        return preg_replace('/\D/', '', (string) $phone);
    }

    /**
     * Tìm mã và kiểm tra mọi điều kiện. Ném BusinessException nếu không dùng được.
     *
     * @return Promo|PromoCode cả hai đều có discountFor() nhờ trait CalculatesDiscount
     *
     * @throws BusinessException
     */
    public function validate(string $code, string $phone): Model
    {
        $code = trim($code);
        $phone = self::normalizePhone($phone);

        $promoCode = $this->findPromoCode($code);

        if ($promoCode) {
            $this->assertPromoCodeUsable($promoCode, $code);

            return $promoCode;
        }

        return $this->validateSharedPromo($code, $phone);
    }

    /**
     * Thẻ ưu đãi TỰ ĐỘNG áp cho số điện thoại này, hoặc null nếu không có.
     *
     * Khách đặt lần đầu thì hệ thống tự biết qua số điện thoại, không việc gì
     * bắt gõ mã — ai không thấy banner là mất ưu đãi, nhân viên lên đơn hộ thì
     * quên nhập (đã xảy ra với đơn #14 ngày 30/07).
     *
     * KHÔNG bao giờ ném lỗi: tự động giảm là phần thêm, hết suất hay khách cũ
     * thì chỉ đơn giản là không giảm. Ném lỗi ở đây sẽ chặn luôn việc đặt hàng
     * của khách không liên quan gì tới khuyến mãi.
     *
     * Thẻ KHÔNG CẦN có mã. Ban đầu hàm này lọc `whereNotNull('code')` nên khi
     * chủ shop xoá trắng ô "Mã giảm giá" (hợp lý thôi — đã tự áp thì cần mã làm
     * gì) thì ưu đãi im lặng tắt luôn. Đã xảy ra ngày 31/07/2026.
     */
    public function autoFor(?string $phone): ?Promo
    {
        $phone = self::normalizePhone($phone);

        if ($phone === '') {
            return null;
        }

        $ungVien = Promo::query()
            ->where('status', 1)
            ->where('auto_apply', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($ungVien as $promo) {
            try {
                $this->assertSharedPromoUsable($promo, $phone);

                return $promo;
            } catch (BusinessException) {
                // Thẻ này khách không đủ điều kiện — thử thẻ tiếp theo
                continue;
            }
        }

        return null;
    }

    /**
     * Tên gọi thẻ ưu đãi để đưa vào câu báo lỗi và lưu lượt dùng.
     * Thẻ tự áp có thể không có mã, khi đó dùng tem/tiêu đề cho người đọc hiểu.
     */
    public static function tenGoi(Promo $promo): string
    {
        return $promo->code
            ?: ($promo->tr('tag') ?: mb_substr(self::tieuDe($promo), 0, 60));
    }

    /** Tiêu đề ưu đãi theo ngôn ngữ của request (title_<mã> khi website bản dịch gọi, nếu có). */
    public static function tieuDe(Promo $promo): string
    {
        return (string) $promo->tr('title');
    }

    /** Mã riêng dùng một lần. Trả null nếu không có mã nào tên như vậy. */
    private function findPromoCode(string $code): ?PromoCode
    {
        /** @var PromoCode|null */
        return PromoCode::query()
            ->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)])
            ->first();
    }

    /**
     * @throws BusinessException
     */
    private function assertPromoCodeUsable(PromoCode $promoCode, string $typed): void
    {
        throw_if(
            ! $promoCode->status,
            BusinessException::class,
            __('Mã ":code" đã ngừng áp dụng.', ['code' => $typed]),
            ExceptionCode::PROMO_NOT_FOUND
        );

        throw_if(
            $promoCode->used_at !== null,
            BusinessException::class,
            __('Mã ":code" đã được sử dụng rồi. Mỗi mã chỉ dùng được một lần.', ['code' => $typed]),
            ExceptionCode::PROMO_ALREADY_USED
        );
    }

    /**
     * Thẻ ưu đãi dùng chung: giới hạn theo số điện thoại.
     *
     * @throws BusinessException
     */
    private function validateSharedPromo(string $code, string $phone): Promo
    {
        /** @var Promo|null $promo */
        $promo = Promo::query()
            ->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)])
            ->where('status', 1)
            ->first();

        throw_if(
            ! $promo,
            BusinessException::class,
            __('Mã ":code" không tồn tại hoặc đã ngừng áp dụng.', ['code' => $code]),
            ExceptionCode::PROMO_NOT_FOUND
        );

        $this->assertSharedPromoUsable($promo, $phone);

        return $promo;
    }

    /**
     * Các điều kiện của thẻ ưu đãi dùng chung, tách riêng khỏi việc tra theo mã
     * để `autoFor()` dùng lại được với thẻ không có mã.
     *
     * @throws BusinessException
     */
    private function assertSharedPromoUsable(Promo $promo, string $phone): void
    {
        $ten = self::tenGoi($promo);

        // Hết suất thì chặn trước, vì đây là chuyện của cả chương trình chứ
        // không phải lỗi của riêng khách — báo sớm cho dễ hiểu.
        $this->assertConSuat($promo);

        $used = PromoRedemption::query()
            ->where('promo_id', $promo->id)
            ->where('customer_phone', $phone)
            ->count();

        throw_if(
            $used >= max(1, (int) $promo->per_phone_limit),
            BusinessException::class,
            __('Số điện thoại này đã dùng ưu đãi ":name" rồi. Mỗi số chỉ được dùng một lần.', ['name' => $ten]),
            ExceptionCode::PROMO_ALREADY_USED
        );

        if ($promo->first_order_only) {
            // Đơn còn nằm ở `pending_payment` là đơn khách bấm thanh toán rồi bỏ
            // giữa chừng — chưa phải đơn thật, không được tính là "đã từng đặt
            // hàng". Không loại ra thì khách thử đặt hụt một lần là mất luôn ưu
            // đãi khách mới, dù shop chưa nhận đồng nào.
            $hasOrdered = Order::query()
                ->where('order_status', '!=', OrderStatus::PENDING_PAYMENT)
                ->whereRaw("REGEXP_REPLACE(customer_phone, '[^0-9]', '') = ?", [$phone])
                ->exists();

            throw_if(
                $hasOrdered,
                BusinessException::class,
                __('Ưu đãi ":name" chỉ dành cho khách đặt đơn lần đầu. Số điện thoại này đã từng đặt hàng tại tiệm.', ['name' => $ten]),
                ExceptionCode::PROMO_FIRST_ONLY
            );
        }
    }

    /**
     * Thẻ ưu đãi còn suất không (null = không giới hạn).
     *
     * @throws BusinessException
     */
    private function assertConSuat(Promo $promo): void
    {
        if ($promo->max_redemptions === null) {
            return;
        }

        $daDung = PromoRedemption::where('promo_id', $promo->id)->count();

        throw_if(
            $daDung >= $promo->max_redemptions,
            BusinessException::class,
            __('Ưu đãi ":name" đã hết suất (:max lượt).', ['name' => self::tenGoi($promo), 'max' => $promo->max_redemptions]),
            ExceptionCode::PROMO_ALREADY_USED
        );
    }

    /**
     * Ghi nhận đã dùng mã. Gọi TRONG cùng transaction với việc tạo đơn để hai
     * việc này không bao giờ lệch nhau.
     *
     * @param  Promo|PromoCode  $source  thứ mà validate() vừa trả về
     *
     * @throws BusinessException
     */
    public function redeem(Model $source, string $phone, int $discount, ?int $orderId = null): PromoRedemption
    {
        $phone = self::normalizePhone($phone);

        if ($source instanceof PromoCode) {
            $this->burnPromoCode($source, $phone, $discount, $orderId);

            return PromoRedemption::create([
                'promo_id' => null,
                'promo_code_id' => $source->id,
                'code' => $source->code,
                'customer_phone' => $phone,
                'order_id' => $orderId,
                'discount_amount' => $discount,
            ]);
        }

        // Khoá dòng thẻ ưu đãi rồi ĐẾM LẠI: validate() chạy trước transaction nên
        // hai người đặt cùng lúc đều thấy "còn suất" và cùng ghi, thành ra vượt
        // số suất. Khoá ở đây buộc họ xếp hàng, người sau đếm lại sẽ thấy hết.
        if ($source->max_redemptions !== null) {
            /** @var Promo $khoa */
            $khoa = Promo::whereKey($source->id)->lockForUpdate()->first();
            $this->assertConSuat($khoa);
        }

        // Thẻ ưu đãi dùng chung: unique index (promo_id, customer_phone) ở DB là
        // chốt chặn cuối — hai request cùng lúc có thể cùng vượt qua validate(),
        // nhưng chỉ một cái ghi được.
        return PromoRedemption::create([
            'promo_id' => $source->id,
            'promo_code_id' => null,
            // Cột `code` là NOT NULL, mà thẻ tự áp có thể không có mã — ghi tem
            // hoặc tiêu đề vào để admin vẫn đọc được đơn này được giảm vì cái gì.
            'code' => self::tenGoi($source),
            'customer_phone' => $phone,
            'order_id' => $orderId,
            'discount_amount' => $discount,
        ]);
    }

    /**
     * Tiêu mã riêng: đánh dấu đã dùng bằng MỘT câu UPDATE có điều kiện
     * `used_at IS NULL`.
     *
     * Đây mới là chốt chặn thật của "mỗi mã một lần", không phải bước kiểm tra ở
     * validate(): hai đơn đặt gần như cùng lúc với cùng một mã đều vượt qua được
     * validate(), nhưng câu UPDATE này khoá dòng — cái thứ hai phải chờ, rồi
     * thấy used_at đã có giá trị nên sửa được 0 dòng và bị chặn tại đây.
     *
     * @throws BusinessException
     */
    /**
     * Nhả lại mã giảm giá của một đơn KHÔNG thành hình (khách bỏ ở màn PayOS).
     *
     * Lượt dùng được ghi ngay lúc tạo đơn để giữ chỗ trong lúc khách trả tiền —
     * nếu không giữ thì hai khách cùng tranh suất cuối đều thấy "còn suất". Đổi
     * lại, đơn chết mà không nhả ra thì khách mất mã oan: mã riêng đã `used_at`
     * nên gõ lại báo "đã dùng", còn mã chung dính unique (promo_id, phone).
     *
     * @return bool có nhả được lượt dùng nào không
     */
    public function releaseForOrder(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId) {
            $redemption = PromoRedemption::where('order_id', $orderId)->first();

            if (! $redemption) {
                return false;
            }

            // Mã riêng: trả về đúng trạng thái chưa tiêu. Ràng `used_order_id`
            // để không lỡ tay hồi sinh mã mà đơn khác đã dùng thật.
            if ($redemption->promo_code_id) {
                DB::table('promo_codes')
                    ->where('id', $redemption->promo_code_id)
                    ->where('used_order_id', $orderId)
                    ->update([
                        'used_at' => null,
                        'used_by_phone' => null,
                        'used_order_id' => null,
                        'used_discount_amount' => null,
                        'updated_at' => now(),
                    ]);
            }

            // Mã chung không có cột đếm riêng: số suất đã dùng đếm bằng số dòng
            // redemption, nên xoá dòng này là suất tự trả về.
            $redemption->delete();

            return true;
        });
    }

    private function burnPromoCode(PromoCode $promoCode, string $phone, int $discount, ?int $orderId): void
    {
        $affected = DB::table('promo_codes')
            ->where('id', $promoCode->id)
            ->whereNull('used_at')
            ->update([
                'used_at' => now(),
                'used_by_phone' => $phone,
                'used_order_id' => $orderId,
                'used_discount_amount' => $discount,
                'updated_at' => now(),
            ]);

        throw_if(
            $affected === 0,
            BusinessException::class,
            __('Mã ":code" vừa được sử dụng. Mỗi mã chỉ dùng được một lần.', ['code' => $promoCode->code]),
            ExceptionCode::PROMO_ALREADY_USED
        );
    }
}
