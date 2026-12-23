<?php

namespace App\Modules\Telegram\Settings;

use Core\Http\Controllers\Controller;
use Core\Models\TelegramSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UpdateSettingsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        foreach (TelegramSetting::KEYS as $key) {
            if (! $request->has($key)) {
                continue;
            }

            $value = trim((string) $request->input($key));

            // GET trả về '••••••••' cho khoá bí mật; nếu admin không sửa ô đó thì
            // form gửi lại đúng chuỗi che này. Ghi nó vào DB là phá token thật.
            if (in_array($key, TelegramSetting::SECRET_KEYS, true) && str_starts_with($value, '•')) {
                continue;
            }

            TelegramSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return $this->success(['saved' => true]);
    }
}
