<?php

namespace App\Modules\Tracking\GetVisitStats;

use Core\Models\PageView;
use Core\Services\BaseFeatures;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class GetVisitStatsFeature extends BaseFeatures
{
    public function handle(GetVisitStatsRequest $request): array
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $day7 = $now->copy()->subDays(6)->startOfDay();
        $day30 = $now->copy()->subDays(29)->startOfDay();

        return [
            'today' => $this->totals($today),
            'last_7' => $this->totals($day7),
            'last_30' => $this->totals($day30),
            'series' => $this->series($day30),
            'top_paths' => $this->topPaths($day30),
            'top_referrers' => $this->topReferrers($day30),
            'devices' => $this->devices($day30),
            'browsers' => $this->browsers($day30),
            'locations' => $this->locations($day30),
        ];
    }

    private function devices(Carbon $from): array
    {
        return $this->human()
            ->where('created_at', '>=', $from)
            ->whereNotNull('device')
            ->selectRaw('device, COUNT(*) as views, COUNT(DISTINCT session_id) as visitors')
            ->groupBy('device')
            ->orderByDesc('views')
            ->get()
            ->map(fn ($r) => [
                'device' => (string) $r->device,
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
            ])
            ->all();
    }

    private function browsers(Carbon $from): array
    {
        return $this->human()
            ->where('created_at', '>=', $from)
            ->whereNotNull('browser')
            ->selectRaw('browser, COUNT(*) as views')
            ->groupBy('browser')
            ->orderByDesc('views')
            ->limit(6)
            ->get()
            ->map(fn ($r) => ['browser' => (string) $r->browser, 'views' => (int) $r->views])
            ->all();
    }

    private function locations(Carbon $from): array
    {
        return $this->human()
            ->where('created_at', '>=', $from)
            ->whereNotNull('country')
            ->selectRaw("CONCAT(COALESCE(NULLIF(city, ''), '—'), ', ', country) as location, COUNT(*) as views, COUNT(DISTINCT session_id) as visitors")
            ->groupBy('location')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'location' => (string) $r->location,
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
            ])
            ->all();
    }

    private function human(): Builder
    {
        return PageView::query()->where('is_bot', false);
    }

    private function totals(Carbon $from): array
    {
        return [
            'views' => $this->human()->where('created_at', '>=', $from)->count(),
            'visitors' => $this->human()->where('created_at', '>=', $from)
                ->distinct('session_id')->count('session_id'),
        ];
    }

    private function series(Carbon $from): array
    {
        return $this->human()
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as views, COUNT(DISTINCT session_id) as visitors')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn ($r) => [
                'date' => (string) $r->date,
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
            ])
            ->all();
    }

    private function topPaths(Carbon $from): array
    {
        return $this->human()
            ->where('created_at', '>=', $from)
            ->selectRaw('path, COUNT(*) as views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['path' => (string) $r->path, 'views' => (int) $r->views])
            ->all();
    }

    private function topReferrers(Carbon $from): array
    {
        return $this->human()
            ->where('created_at', '>=', $from)
            ->whereNotNull('referrer')
            ->where('referrer', '!=', '')
            ->where('referrer', 'not like', '%localhost:3998%')
            ->selectRaw('referrer, COUNT(*) as views')
            ->groupBy('referrer')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['referrer' => (string) $r->referrer, 'views' => (int) $r->views])
            ->all();
    }
}
