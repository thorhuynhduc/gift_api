<?php

namespace App\Modules\Blog\Get;

use App\Services\BlogLocalizer;
use App\Services\RolePermissions;
use Core\Enums\Language;
use Core\Models\Blog;
use Core\Services\BaseFeatures;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetFeature extends BaseFeatures
{
    /**
     * Tiếng Việt: mọi bài như trước. Ngôn ngữ khác (header Accept-Language): CHỈ bài
     * đã có bản dịch ngôn ngữ đó, chữ lấy từ bản dịch (xem BlogLocalizer).
     */
    public function handle(GetRequest $request): LengthAwarePaginator
    {
        $lang = Language::fromLocale(app()->getLocale());
        // Bản dịch chỉ cần slug + ngày để dựng alternates; nội dung đầy đủ chỉ nạp cho ngôn
        // ngữ đang xem (sitemap gọi danh sách mọi bài — nạp nội dung 600 bản dịch là vài chục MB)
        $relations = ['images', 'translations' => fn ($q) => $q->select('id', 'blog_id', 'locale', 'slug', 'updated_at')];
        if ($lang) {
            $relations['currentTranslation'] = fn ($q) => $q->where('locale', $lang->value);
        }
        $query = Blog::query()->with($relations);

        if ($lang) {
            $query->whereHas('translations', fn ($q) => $q->where('locale', $lang->value));
        }

        // Bài nháp (vd bài vừa `blogs:import`, chờ đọc lại) chỉ admin thấy — khách gửi
        // ?status=draft cũng chỉ nhận bài đã xuất bản
        if (! RolePermissions::isAdmin(auth('api')->user()?->role)) {
            $query->where('status', 'published');
        } elseif ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('search')) {
            $term = '%'.$request->input('search').'%';
            $lang
                ? $query->whereHas('translations', fn ($q) => $q->where('locale', $lang->value)->where('title', 'like', $term))
                : $query->where('title', 'like', $term);
        }

        $localizer = app(BlogLocalizer::class);

        return $query->orderByDesc('published_at')->orderByDesc('id')
            ->paginate($request->input('per_page', 12))
            ->through(fn (Blog $b) => $localizer->localize($b, $lang));
    }
}
