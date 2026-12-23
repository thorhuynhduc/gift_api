<?php

namespace App\Modules\Tracking\RecordVisit;

use App\Jobs\ResolveVisitGeoJob;
use Core\Models\PageView;
use Core\Services\BaseFeatures;

class RecordVisitFeature extends BaseFeatures
{
    /**
     * Chặn theo TÊN BOT cụ thể, không chặn theo từ khoá chung.
     *
     * Bản cũ chặn cả `zalo`, `facebook`, `google`, `preview`, `fetch` — nghe thì
     * hợp lý nhưng khách thật mở link trong app Zalo có User-Agent chứa chữ
     * "Zalo", nên bị coi là bot và biến mất khỏi thống kê. Đó lại đúng là nguồn
     * khách chính của shop.
     *
     * Nguyên tắc khi thêm mẫu mới: chỉ thêm chuỗi mà CON BOT tự xưng
     * (`facebookexternalhit`), đừng bao giờ thêm tên hãng trần (`facebook`) —
     * trình duyệt nhúng trong app của hãng đó cũng mang tên hãng.
     *
     * `\bbot[\/;\s)]` là lưới vét cuối: khớp "Bot/1.0", "xyz bot;" nhưng KHÔNG
     * khớp điện thoại Cubot (trước chữ "bot" là chữ cái nên không có ranh giới từ).
     */
    private const BOT_PATTERN = '/
        googlebot|google-inspectiontool|adsbot-google|mediapartners-google|apis-google|
        bingbot|yandexbot|duckduckbot|baiduspider|applebot|petalbot|sogou|exabot|
        facebookexternalhit|facebookcatalog|meta-externalagent|
        twitterbot|telegrambot|slackbot|discordbot|linkedinbot|redditbot|whatsapp|
        embedly|quora\ link\ preview|zalo\ link\ preview|zalobot|
        ahrefsbot|semrushbot|mj12bot|dotbot|dataforseo|serpstat|screaming\ frog|
        crawler|crawling|spider|slurp|scrapy|
        headlesschrome|phantomjs|puppeteer|playwright|lighthouse|pagespeed|gtmetrix|
        curl\/|wget\/|python-requests|go-http-client|node-fetch|okhttp|java\/|libwww|
        uptimerobot|pingdom|statuscake|site24x7|newrelicpinger|
        \bbot[\/;\s)]
    /ix';

    public function handle(RecordVisitRequest $request): bool
    {
        $agent = (string) $request->userAgent();
        $isBot = $agent === '' || (bool) preg_match(self::BOT_PATTERN, $agent);
        $ip = $this->clientIp($request);

        $view = PageView::create([
            'path' => $request->input('path'),
            'referrer' => $request->input('referrer'),
            'session_id' => $request->input('session_id'),
            'is_bot' => $isBot,
            'device' => $this->device($agent),
            'browser' => $this->browser($agent),
            'os' => $this->os($agent),
            // Giữ chuỗi gốc để sau này còn phân loại lại được nếu bộ lọc sai
            'user_agent' => $agent !== '' ? mb_substr($agent, 0, 500) : null,
            'ip' => $ip,
        ]);

        if (! $isBot && $ip && ! $this->isPrivateIp($ip)) {
            ResolveVisitGeoJob::dispatch($view->id, $ip);
        }

        return true;
    }

    private function clientIp(RecordVisitRequest $request): ?string
    {
        // Sau reverse proxy (host Nginx → Docker Nginx), IP thật nằm ở đầu X-Forwarded-For
        $forwarded = $request->header('X-Forwarded-For');
        if ($forwarded) {
            $ip = trim(explode(',', $forwarded)[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }

        return $request->ip();
    }

    private function isPrivateIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    private function device(string $agent): string
    {
        if ($agent === '') {
            return 'unknown';
        }
        if (preg_match('/iPad|Tablet|Kindle|Silk|PlayBook/i', $agent)) {
            return 'tablet';
        }
        if (preg_match('/Android(?!.*Mobile)/i', $agent)) {
            return 'tablet';
        }
        if (preg_match('/Mobi|iPhone|Android|Windows Phone|IEMobile|BlackBerry/i', $agent)) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function browser(string $agent): ?string
    {
        return match (true) {
            (bool) preg_match('/Zalo/i', $agent) => 'Zalo',
            (bool) preg_match('/FBAN|FBAV|FB_IAB/i', $agent) => 'Facebook',
            (bool) preg_match('/TikTok/i', $agent) => 'TikTok',
            (bool) preg_match('/Edg\//i', $agent) => 'Edge',
            (bool) preg_match('/OPR\/|Opera/i', $agent) => 'Opera',
            (bool) preg_match('/CocCoc/i', $agent) => 'Cốc Cốc',
            (bool) preg_match('/SamsungBrowser/i', $agent) => 'Samsung Internet',
            (bool) preg_match('/Firefox\//i', $agent) => 'Firefox',
            (bool) preg_match('/Chrome\/|CriOS/i', $agent) => 'Chrome',
            (bool) preg_match('/Safari\//i', $agent) => 'Safari',
            default => null,
        };
    }

    private function os(string $agent): ?string
    {
        return match (true) {
            (bool) preg_match('/iPhone|iPad|iPod/i', $agent) => 'iOS',
            (bool) preg_match('/Android/i', $agent) => 'Android',
            (bool) preg_match('/Windows/i', $agent) => 'Windows',
            (bool) preg_match('/Macintosh|Mac OS/i', $agent) => 'macOS',
            (bool) preg_match('/Linux/i', $agent) => 'Linux',
            default => null,
        };
    }
}
