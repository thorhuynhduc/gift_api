<?php

namespace App\Modules\Florist\Store;

use Core\Models\Florist;
use Core\Services\BaseFeatures;
use Ramsey\Uuid\Uuid;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request): mixed
    {
        $florist = Florist::create([
            'uuid' => (string) Uuid::uuid4(),
            'name' => $request->input('name'),
            'phone' => $request->input('phone'),
            'min_amount' => $request->input('min_amount'),
            'max_amount' => $request->input('max_amount'),
            'status' => $request->input('status') ?? 'active',
            'note' => $request->input('note'),
            // Mã kết nối Telegram sinh ngay lúc tạo: Telegram không cho tra
            // chat_id từ số điện thoại, thợ buộc phải nhắn cho bot trước. Đưa mã
            // này cho thợ để bot biết ai đang nhắn.
            'telegram_link_code' => self::maKetNoi(),
        ]);

        $florist->categories()->sync($request->input('categories') ?: []);
        $florist->materials()->sync($request->input('materials') ?: []);

        return $florist->load(['categories:id,name', 'materials:id,name']);
    }

    /** Mã 6 số, không trùng. Ngắn để thợ gõ được trên điện thoại. */
    public static function maKetNoi(): string
    {
        do {
            $ma = (string) random_int(100000, 999999);
        } while (Florist::where('telegram_link_code', $ma)->exists());

        return $ma;
    }
}
