<?php

namespace App\Jobs;

use App\Services\TelegramService;
use Core\Helpers\DateHelper;
use Core\Models\Contact;
use Core\Models\ContactImage;
use Core\Models\TelegramSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;

/**
 * Báo nhóm Telegram của shop khi khách gửi form liên hệ.
 *
 * Tách khỏi SendContactMailJob: mail lỗi không được làm mất tin Telegram và
 * ngược lại. Chạy qua queue để Telegram chậm không bắt khách chờ.
 */
class SendContactTelegramJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Chủ đề khách chọn ở form (trang chủ, Liên hệ, Cưới & sự kiện). */
    private const TOPICS = [
        'order' => 'Đặt hoa',
        'wedding' => 'Hoa cưới',
        'subscribe' => 'Hoa định kỳ',
        'b2b' => 'Doanh nghiệp',
        'opening' => 'Khai trương',
        'birthday' => 'Sinh nhật',
        'corporate' => 'Doanh nghiệp',
        'other' => 'Khác',
    ];

    /** Telegram lỗi mạng thì thử lại, nhưng đừng thử mãi. */
    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(private Contact $contact, private ?string $topic = null) {}

    public function handle(TelegramService $telegram): void
    {
        // Chưa cấu hình bot/nhóm thì thử lại cũng vô ích.
        if (! $telegram->coCauHinh() || ! TelegramSetting::value('group_chat_id')) {
            Log::warning('Contact: chua cau hinh Telegram, bo qua', ['contact_id' => $this->contact->id]);

            return;
        }

        if (! $telegram->sendToGroup($this->noiDung())) {
            throw new RuntimeException('Contact #'.$this->contact->id.': khong gui duoc Telegram');
        }

        $this->guiAnh($telegram);
    }

    /**
     * Ảnh đi sau tin chữ (chú thích ảnh chỉ được 1024 ký tự). Lỗi ở đây KHÔNG ném
     * ra: thử lại cả job sẽ gửi tin chữ lần hai. Thay vào đó gửi link ảnh.
     */
    private function guiAnh(TelegramService $telegram): void
    {
        $images = $this->contact->images->take(4)->values();

        if ($images->isEmpty()) {
            return;
        }

        $anh = $images->map(fn ($img) => $this->docAnh($img))->filter();
        $caption = 'Ảnh của '.Str::limit((string) $this->contact->name, 100)
            .' · '.Str::limit((string) $this->contact->phone, 30);

        $daGui = $anh->isNotEmpty() && $telegram->sendPhotosToGroup($anh->all(), $caption);

        if ($daGui && $anh->count() === $images->count()) {
            return;
        }

        $link = $images->map(fn ($img, $i) => '<a href="'.e($img->url).'">Ảnh '.($i + 1).'</a>');

        $telegram->sendToGroup('📎 '.e($caption)."\n".$link->implode(' · '));
    }

    /** Bản 800px đổi sang JPEG: nhẹ, và chắc chắn nằm trong giới hạn ảnh của Telegram. */
    private function docAnh(ContactImage $img): ?string
    {
        try {
            $file = Storage::get($img->path_medium ?: $img->path);

            if ($file === null) {
                return null;
            }

            return (string) (new ImageManager(new Driver))->read($file)
                ->scaleDown(width: 1280, height: 1280)
                ->toJpeg(80);
        } catch (\Throwable $e) {
            Log::warning('Contact: khong doc duoc anh', ['image_id' => $img->id, 'e' => $e->getMessage()]);

            return null;
        }
    }

    /** Tin gửi dạng HTML nên mọi chữ khách nhập đều phải escape. */
    private function noiDung(): string
    {
        $c = $this->contact;
        $dong = [
            '📩 <b>Liên hệ mới từ website</b>',
            'Khách: '.e(Str::limit((string) $c->name, 100)),
            'SĐT: '.e(Str::limit((string) $c->phone, 30)),
        ];

        if ($c->email) {
            $dong[] = 'Email: '.e(Str::limit((string) $c->email, 100));
        }

        if ($this->topic) {
            $dong[] = 'Chủ đề: '.e(self::TOPICS[$this->topic] ?? Str::limit($this->topic, 50));
        }

        $dong[] = 'Lúc: '.DateHelper::toVn($c->created_at)->format('H:i d/m/Y');

        if ($c->input) {
            // Telegram giới hạn 4096 ký tự một tin.
            $dong[] = "\n".e(Str::limit((string) $c->input, 3000));
        }

        return implode("\n", $dong);
    }
}
