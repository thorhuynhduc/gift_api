<?php

namespace App\Modules\Telegram\Settings;

use App\Services\TelegramService;
use Core\Http\Controllers\Controller;
use Core\Models\TelegramSetting;
use Illuminate\Http\JsonResponse;

class GetSettingsController extends Controller
{
    public function __construct(private TelegramService $telegram) {}

    public function __invoke(): JsonResponse
    {
        $data = [];

        foreach (TelegramSetting::KEYS as $key) {
            $value = (string) TelegramSetting::value($key, '');

            // Bot token và webhook secret KHÔNG trả nguyên văn, kể cả cho admin
            // đã đăng nhập: chưa có RBAC nên mọi tài khoản đều vào được màn này,
            // và token lộ là ai cũng gửi/đọc được tin của bot. Chỉ báo "đã có".
            $data[$key] = in_array($key, TelegramSetting::SECRET_KEYS, true)
                ? ($value === '' ? '' : '••••••••')
                : $value;
        }

        $data['bot_username'] = null;
        $data['webhook_url'] = null;

        // Cho admin thấy bot đang trỏ vào đâu — sai URL là thợ nhắn mà không ai nhận.
        if ($this->telegram->coCauHinh()) {
            try {
                $data['bot_username'] = $this->telegram->getMe()['result']['username'] ?? null;
                $data['webhook_url'] = $this->telegram->getWebhookInfo()['result']['url'] ?? null;
            } catch (\Throwable) {
                // Token sai hoặc mất mạng: cứ trả null, màn admin tự hiện "chưa kết nối".
            }
        }

        return $this->success($data);
    }
}
