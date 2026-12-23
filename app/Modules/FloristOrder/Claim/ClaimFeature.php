<?php

namespace App\Modules\FloristOrder\Claim;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Services\FloristClaimService;
use Core\Models\OrderFloristOffer;
use Core\Services\BaseFeatures;

class ClaimFeature extends BaseFeatures
{
    public function __construct(private FloristClaimService $claims) {}

    public function handle(string $token): array
    {
        $offer = OrderFloristOffer::with('order.florist')->where('token', $token)->firstOrFail();

        $kq = $this->claims->nhan($offer);

        throw_if(
            ! $kq['ok'],
            BusinessException::class,
            $kq['ly_do'],
            ExceptionCode::BAD_REQUEST
        );

        return ['claimed' => true];
    }
}
