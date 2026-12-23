<?php

namespace App\Jobs;

use Core\Models\PageView;
use Core\Services\BaseJob;
use Illuminate\Support\Facades\Http;

class ResolveVisitGeoJob extends BaseJob
{
    public int $tries = 2;

    public function __construct(
        private readonly int $pageViewId,
        private readonly string $ip,
    ) {
    }

    public function handle(): void
    {
        // IP đã có vị trí trong 30 ngày qua → dùng lại, khỏi gọi API
        $cached = PageView::where('ip', $this->ip)
            ->whereNotNull('country')
            ->where('created_at', '>=', now()->subDays(30))
            ->orderByDesc('id')
            ->first(['country', 'city']);

        if ($cached) {
            PageView::where('id', $this->pageViewId)
                ->update(['country' => $cached->country, 'city' => $cached->city]);
            return;
        }

        $response = Http::timeout(5)
            ->get("http://ip-api.com/json/{$this->ip}", [
                'fields' => 'status,country,city',
                'lang'   => 'en',
            ]);

        if (!$response->ok() || $response->json('status') !== 'success') {
            return;
        }

        PageView::where('id', $this->pageViewId)->update([
            'country' => mb_substr((string) $response->json('country'), 0, 64) ?: null,
            'city'    => mb_substr((string) $response->json('city'), 0, 64) ?: null,
        ]);
    }
}
