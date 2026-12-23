<?php

namespace App\Modules\FloristOrder\Decline;

use App\Services\FloristClaimService;
use Core\Models\OrderFloristOffer;
use Core\Services\BaseFeatures;

class DeclineFeature extends BaseFeatures
{
    public function __construct(private FloristClaimService $claims) {}

    public function handle(string $token): array
    {
        $offer = OrderFloristOffer::where('token', $token)->firstOrFail();

        $this->claims->tuChoi($offer);

        return ['declined' => true];
    }
}
