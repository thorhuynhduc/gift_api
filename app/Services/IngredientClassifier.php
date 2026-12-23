<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * ĐOÁN loại nguyên liệu (hoa / lá / phụ kiện) và hoa dễ dập từ tên, theo từ khoá
 * ở config/pricing.php. Chỉ dùng để điền sẵn lúc migrate và lúc tạo nguyên liệu
 * mới — giá trị thật là cột `ingredients.kind` / `is_fragile` admin sửa được.
 */
class IngredientClassifier
{
    /** @return array{kind: string, is_fragile: bool} */
    public static function guess(string $name, ?array $cfg = null): array
    {
        $cfg ??= config('pricing');
        $ten = ' '.Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim().' ';

        $co = function (array $tuKhoa) use ($ten): bool {
            foreach ($tuKhoa as $k) {
                // So nguyên từ: "gio" khớp "Giỏ Mây" nhưng không khớp "Giorgio"
                if (str_contains($ten, ' '.trim($k).' ')) {
                    return true;
                }
            }

            return false;
        };

        if ($co($cfg['accessory_keywords'] ?? [])) {
            return ['kind' => SuggestedPrice::KIND_ACCESSORY, 'is_fragile' => false];
        }

        // Lá: tên BẮT ĐẦU bằng từ khoá ("Lá Dola", "Lá Monstera")
        $kind = SuggestedPrice::KIND_FLOWER;
        foreach ($cfg['leaf_keywords'] ?? [] as $k) {
            if (str_starts_with($ten, ' '.trim($k).' ')) {
                $kind = SuggestedPrice::KIND_LEAF;
            }
        }

        // Hoa lụa/sáp không dập — không tính hao hụt cao
        $gia = $co(['lua', 'sap']);

        return ['kind' => $kind, 'is_fragile' => ! $gia && $co($cfg['fragile_keywords'] ?? [])];
    }
}
