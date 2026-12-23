<?php

namespace App\Modules\Telegram\Webhook;

use App\Services\TelegramService;
use Core\Models\Florist;
use Core\Models\TelegramSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Nhận tin nhắn thợ gửi cho bot. Việc duy nhất cần làm ở đây: khớp mã kết nối
 * với thợ để lưu chat_id.
 *
 * Vì sao phải có bước này: Telegram KHÔNG cho tra chat_id từ số điện thoại hay
 * username, và bot không được chủ động nhắn cho người chưa từng nhắn cho nó. Thợ
 * buộc phải mở chat với bot trước — mã 6 số là cách để bot biết ai vừa nhắn.
 */
class HandleUpdateController
{
    public function __construct(private TelegramService $telegram) {}

    public function __invoke(Request $request): JsonResponse
    {
        // Luôn trả 200: Telegram thấy lỗi là gửi lại nhiều lần rồi tự tắt webhook.
        $secret = (string) TelegramSetting::value('webhook_secret', '');

        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            Log::warning('Telegram webhook: secret khong khop, bo qua');

            return response()->json(['ok' => true]);
        }

        $message = $request->input('message') ?? [];
        $chatId = (string) ($message['chat']['id'] ?? '');
        $chatType = (string) ($message['chat']['type'] ?? 'private');
        $text = trim((string) ($message['text'] ?? ''));

        if ($chatId === '') {
            return response()->json(['ok' => true]);
        }

        $laNhom = in_array($chatType, ['group', 'supergroup'], true);

        // `/id` — cách tự lấy chat ID của nhóm dự phòng để dán vào màn Telegram
        // bên admin. Telegram KHÔNG cho tra chat ID của nhóm từ API, và `getUpdates`
        // thì xung đột 409 khi đã đăng ký webhook. Không dùng log được vì production
        // đặt LOG_LEVEL=error, `Log::info` payload webhook bị bỏ.
        // Đây cũng an toàn hơn việc thêm bot lạ (@RawDataBot...) vào nhóm chỉ để
        // xem một con số — bot đó đọc được mọi tin trong nhóm.
        if (str_starts_with($text, '/id')) {
            $this->telegram->send(
                $chatId,
                'Chat ID của '.($laNhom ? 'nhóm' : 'cuộc trò chuyện').' này:'
                ."\n<code>".e($chatId).'</code>'
                ."\n\nDán số này vào admin → Telegram → <b>Chat ID nhóm dự phòng</b>."
            );

            return response()->json(['ok' => true]);
        }

        // Trong nhóm thì đừng đòi mã 6 số: nhóm là kênh dự phòng của shop, không
        // phải chỗ thợ kết nối. Hướng đúng việc để không ai dán mã của mình vào
        // nhóm cho cả xưởng đọc.
        if ($laNhom) {
            $this->telegram->send($chatId, 'Gõ <b>/id</b> để tôi cho biết chat ID của nhóm này.');

            return response()->json(['ok' => true]);
        }

        // Chấp nhận "123456", "/batdau 123456", "/start 123456" — thợ gõ kiểu gì
        // cũng được, miễn trong tin có đúng 6 chữ số.
        if (preg_match('/\b(\d{6})\b/', $text, $m)) {
            $this->ketNoi($chatId, $m[1]);

            return response()->json(['ok' => true]);
        }

        $this->telegram->send(
            $chatId,
            "Chào bạn 👋\nĐể nhận đơn từ Gift Da Nang, hãy gửi <b>mã 6 số</b> mà shop đưa cho bạn."
        );

        return response()->json(['ok' => true]);
    }

    private function ketNoi(string $chatId, string $ma): void
    {
        $florist = Florist::where('telegram_link_code', $ma)->first();

        if (! $florist) {
            $this->telegram->send($chatId, '❌ Mã không đúng. Bạn kiểm tra lại với shop nhé.');

            return;
        }

        // Mã dùng xong thì bỏ, để không ai khác dùng lại chiếm chat của thợ.
        $florist->update([
            'telegram_chat_id' => $chatId,
            'telegram_link_code' => null,
            'telegram_linked_at' => now(),
        ]);

        Log::info('Telegram: tho da ket noi', ['florist_id' => $florist->id]);

        $this->telegram->send(
            $chatId,
            '✅ Đã kết nối, xin chào <b>'.e($florist->name).'</b>!'
            ."\nTừ giờ có đơn phù hợp là bot gửi vào đây."
        );
    }
}
