<?php

namespace App\Services;

use Core\Models\TelegramSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Gửi tin qua Bot API của Telegram.
 *
 * Chọn Telegram thay vì Zalo cho việc thông báo nội bộ vì Zalo không có API cho
 * tài khoản cá nhân; đường chính thức duy nhất là Official Account + ZNS (tính
 * phí theo tin, template phải được duyệt) — quá nặng cho việc bắn đơn cho thợ.
 * Muốn nhắn cho KHÁCH thì vẫn phải dùng ZNS, không dùng được cái này.
 */
class TelegramService
{
    private const API = 'https://api.telegram.org';

    public function coCauHinh(): bool
    {
        return ! empty(TelegramSetting::value('bot_token'));
    }

    /**
     * @param  array<int, array<int, array{text: string, url: string}>>  $buttons
     * @return bool gửi được hay không (KHÔNG ném lỗi: một đơn hàng không được
     *              chết chỉ vì Telegram lỗi mạng)
     */
    public function send(string $chatId, string $text, array $buttons = []): bool
    {
        if ($chatId === '') {
            return false;
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            // Xem trước link chiếm nửa màn hình điện thoại, tin đơn hàng cần gọn.
            'link_preview_options' => ['is_disabled' => true],
        ];

        if ($buttons) {
            $payload['reply_markup'] = ['inline_keyboard' => $buttons];
        }

        try {
            $res = $this->call('sendMessage', $payload);

            if (! ($res['ok'] ?? false)) {
                Log::error('Telegram sendMessage that bai', [
                    'chat_id' => $chatId,
                    'error' => $res['description'] ?? 'khong ro',
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram sendMessage loi: '.$e->getMessage(), ['chat_id' => $chatId]);

            return false;
        }
    }

    /**
     * Gửi tin kèm một nút mở link, ưu tiên mở TỨC THÌ.
     *
     * Nút inline kiểu `url` làm Telegram hiện hộp xác nhận "Mở liên kết này?"
     * trước khi mở — thợ phải bấm hai lần. Nút kiểu `web_app` (Mini App) mở ngay,
     * toàn màn hình, không hỏi gì.
     *
     * Đổi lại `web_app` KHÔNG dùng được trong nhóm (Telegram chỉ cho ở chat
     * riêng), nên vẫn phải giữ đường lùi về nút `url`. Nếu lùi cũng thất bại thì
     * gửi trơn — thà tin không có nút còn hơn thợ không nhận được đơn nào.
     */
    public function sendWithLink(string $chatId, string $text, string $label, string $url, bool $laNhom = false): bool
    {
        // Luôn kèm link thô ở cuối: thợ giữ được lựa chọn mở bằng Chrome/Safari
        // (nhấn giữ link → Mở trong trình duyệt), và là đường cứu nếu nút lỗi.
        $full = $text."\n\n".$url;

        if (! $laNhom && $this->send($chatId, $full, [[['text' => $label, 'web_app' => ['url' => $url]]]])) {
            return true;
        }

        if ($this->send($chatId, $full, [[['text' => $label, 'url' => $url]]])) {
            return true;
        }

        return $this->send($chatId, $full);
    }

    /** Gửi vào nhóm dự phòng. Không cấu hình nhóm thì bỏ qua, không coi là lỗi. */
    public function sendToGroup(string $text, array $buttons = []): bool
    {
        $group = $this->groupChatId();

        return $group === '' ? false : $this->send($group, $text, $buttons);
    }

    /** Chat ID nhóm của shop ('' = chưa cấu hình). */
    public function groupChatId(): string
    {
        return (string) TelegramSetting::value('group_chat_id', '');
    }

    /**
     * Gửi ảnh vào nhóm: một ảnh gửi đơn, nhiều ảnh gửi thành album.
     *
     * Tải thẳng nội dung file lên chứ không đưa URL: Telegram tự tải URL chỉ nhận
     * ảnh tối đa 5MB và lỗi tải thì khó lần.
     *
     * @param  array<int, string>  $anh  nội dung JPEG, tối đa 10 ảnh
     * @return bool gửi được hay không (KHÔNG ném lỗi)
     */
    public function sendPhotosToGroup(array $anh, string $caption = ''): bool
    {
        $group = (string) TelegramSetting::value('group_chat_id', '');

        // Chỉ ảnh đầu mang chú thích thì Telegram mới hiện nó cho cả album.
        $anh = array_map(fn ($noiDung, $i) => ['jpeg' => $noiDung, 'caption' => $i === 0 ? $caption : ''], array_values($anh), array_keys(array_values($anh)));

        return $this->sendPhotos($group, $anh);
    }

    /**
     * Gửi ảnh tới một chat bất kỳ (nhóm hoặc thợ): một ảnh gửi đơn, nhiều ảnh
     * thành album (tối đa 10 — thừa thì bỏ). Mỗi ảnh có chú thích riêng.
     *
     * @param  array<int, array{jpeg: string, caption?: string}>  $anh
     * @return bool gửi được hay không (KHÔNG ném lỗi)
     */
    public function sendPhotos(string $chatId, array $anh): bool
    {
        $anh = array_slice(array_values($anh), 0, 10);

        if ($chatId === '' || ! $anh) {
            return false;
        }

        try {
            $http = Http::timeout(30);

            if (count($anh) === 1) {
                $method = 'sendPhoto';
                $payload = ['chat_id' => $chatId, 'caption' => $anh[0]['caption'] ?? ''];
                $http->attach('photo', $anh[0]['jpeg'], 'anh.jpg');
            } else {
                $method = 'sendMediaGroup';
                $media = [];

                foreach ($anh as $i => $a) {
                    $http->attach('anh'.$i, $a['jpeg'], 'anh'.$i.'.jpg');
                    $media[] = ['type' => 'photo', 'media' => 'attach://anh'.$i] + (($a['caption'] ?? '') !== '' ? ['caption' => $a['caption']] : []);
                }

                $payload = ['chat_id' => $chatId, 'media' => json_encode($media, JSON_UNESCAPED_UNICODE)];
            }

            $res = $http->post($this->url($method), $payload)->json() ?? [];

            if (! ($res['ok'] ?? false)) {
                Log::error('Telegram '.$method.' that bai', ['error' => $res['description'] ?? 'khong ro']);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            // Thông báo lỗi mạng chứa nguyên URL, mà URL chứa bot token — không ghi ra log.
            Log::error('Telegram gui anh loi', ['loai' => $e::class]);

            return false;
        }
    }

    /**
     * Đăng ký webhook để Telegram đẩy tin nhắn của thợ về server.
     * Dùng polling thì phải chạy một tiến trình thường trú — webhook gọn hơn và
     * hạ tầng đã có sẵn HTTPS.
     */
    public function setWebhook(string $url, string $secret): array
    {
        return $this->call('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            // Chỉ cần tin nhắn; bỏ các loại update khác cho đỡ ồn.
            'allowed_updates' => ['message'],
            'drop_pending_updates' => true,
        ]);
    }

    public function getWebhookInfo(): array
    {
        return $this->call('getWebhookInfo', []);
    }

    /** Kiểm tra token có sống không, trả về tên bot. */
    public function getMe(): array
    {
        return $this->call('getMe', []);
    }

    private function call(string $method, array $payload): array
    {
        return Http::timeout(15)
            ->asJson()
            ->post($this->url($method), $payload)
            ->json() ?? [];
    }

    private function url(string $method): string
    {
        $token = (string) TelegramSetting::value('bot_token', '');

        if ($token === '') {
            throw new RuntimeException('Chưa cấu hình bot token Telegram.');
        }

        return self::API.'/bot'.$token.'/'.$method;
    }
}
