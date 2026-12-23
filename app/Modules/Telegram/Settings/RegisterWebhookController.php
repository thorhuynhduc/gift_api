<?php

namespace App\Modules\Telegram\Settings;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Services\TelegramService;
use Core\Http\Controllers\Controller;
use Core\Models\TelegramSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Đăng ký webhook để bot nhận được tin nhắn của thợ. Không làm bước này thì thợ
 * gửi mã kết nối cho bot mà server không hề biết.
 */
class RegisterWebhookController extends Controller
{
    public function __construct(private TelegramService $telegram) {}

    public function __invoke(): JsonResponse
    {
        throw_if(
            ! $this->telegram->coCauHinh(),
            BusinessException::class,
            'Chưa nhập bot token.',
            ExceptionCode::BAD_REQUEST
        );

        // Secret sinh ở server, không cho admin tự nhập: người ta sẽ đặt "123456".
        $secret = (string) TelegramSetting::value('webhook_secret', '');
        if ($secret === '') {
            $secret = Str::random(48);
            TelegramSetting::updateOrCreate(['key' => 'webhook_secret'], ['value' => $secret]);
        }

        $url = rtrim((string) config('app.url'), '/').'/api/v1/telegram/webhook';

        $kq = $this->telegram->setWebhook($url, $secret);

        throw_if(
            ! ($kq['ok'] ?? false),
            BusinessException::class,
            'Telegram từ chối: '.($kq['description'] ?? 'không rõ lý do'),
            ExceptionCode::BAD_REQUEST
        );

        return $this->success([
            'webhook_url' => $url,
            'message' => 'Đã đăng ký webhook. Bây giờ thợ nhắn mã cho bot là kết nối được.',
        ]);
    }
}
