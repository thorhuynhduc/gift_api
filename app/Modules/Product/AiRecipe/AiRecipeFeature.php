<?php

namespace App\Modules\Product\AiRecipe;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Services\RecipePriceSync;
use Core\Models\Product;
use Core\Models\ProductIngredient;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Admin duyệt đề xuất công thức của AI (`products.ai_recipe`, do lệnh products:analyze-recipes sinh ra).
 *
 * apply: thay TOÀN BỘ `product_ingredients` của mẫu bằng danh sách đã khớp, rồi gọi
 *   RecipePriceSync::afterChange (giá tự động + ẩn/hiện) — đúng như khi sửa mẫu ở form.
 *   Công thức cũ được lưu ở storage/app/private/ai-recipe/ trước khi ghi để khôi phục khi cần.
 *   Từ chối khi còn tên hoa chưa có trong danh sách nguyên liệu: áp thiếu là sai giá.
 * dismiss: đánh dấu bỏ qua; lần phân tích sau AI đề xuất y hệt thì không hiện lại.
 */
class AiRecipeFeature extends BaseFeatures
{
    public function handle(AiRecipeRequest $request, $id): array
    {
        $product = Product::findOrFail($id);
        $s = $product->ai_recipe;

        throw_if(! is_array($s), BusinessException::class, 'Mẫu này chưa có đề xuất công thức từ AI.', ExceptionCode::BAD_REQUEST);
        throw_if(($s['status'] ?? null) !== 'pending', BusinessException::class, 'Đề xuất này đã được xử lý hoặc giống công thức hiện tại.', ExceptionCode::BAD_REQUEST);

        if ($request->input('action') === 'dismiss') {
            $this->save($product->id, ['status' => 'dismissed'] + $s);

            return ['status' => 'dismissed'];
        }

        throw_if(! empty($s['unmatched']), BusinessException::class,
            'Còn nguyên liệu chưa có trong danh sách: '.implode(', ', $s['unmatched']).'. Thêm ở màn Nguyên liệu rồi chờ lần phân tích sau, hoặc bỏ qua đề xuất.',
            ExceptionCode::BAD_REQUEST);
        throw_if(empty($s['matched']), BusinessException::class, 'Đề xuất rỗng.', ExceptionCode::BAD_REQUEST);

        $cu = ProductIngredient::where('product_id', $product->id)->get(['ingredient_id', 'quantity'])->toArray();
        Storage::put('ai-recipe/'.now()->format('Ymd_His').'_p'.$product->id.'.json', json_encode(
            ['product_id' => $product->id, 'old_recipe' => $cu, 'applied' => $s['matched'], 'by' => auth()->id()],
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        ));

        DB::transaction(function () use ($product, $s) {
            ProductIngredient::where('product_id', $product->id)->delete();
            foreach ($s['matched'] as $row) {
                ProductIngredient::create([
                    'product_id' => $product->id,
                    'ingredient_id' => $row['id'],
                    'quantity' => $row['quantity'],
                ]);
            }
            $this->save($product->id, ['status' => 'applied'] + $s);
        });

        RecipePriceSync::afterChange([(int) $product->id], auth()->id());

        return ['status' => 'applied', 'bouquets' => $s['matched']];
    }

    /** Query builder: không đổi updated_at của sản phẩm. */
    private function save(int $id, array $suggestion): void
    {
        DB::table('products')->where('id', $id)->update(['ai_recipe' => json_encode($suggestion, JSON_UNESCAPED_UNICODE)]);
    }
}
