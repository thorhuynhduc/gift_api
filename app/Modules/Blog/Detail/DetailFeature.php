<?php

namespace App\Modules\Blog\Detail;

use App\Services\BlogLocalizer;
use App\Services\RolePermissions;
use Core\Enums\Language;
use Core\Models\Blog;
use Core\Models\BlogTranslation;
use Core\Services\BaseFeatures;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DetailFeature extends BaseFeatures
{
    /**
     * Tiếng Việt: tra slug hoặc id như cũ.
     *
     * Ngôn ngữ khác: tra slug của bản dịch ngôn ngữ đó. Không thấy thì thử slug tiếng
     * Việt / slug ngôn ngữ khác của cùng bài (link cũ, khách đổi ngôn ngữ, Google)
     * — bài có bản ngôn ngữ này thì trả kèm `redirect_slug` để website 301 sang URL
     * đúng; không có bản thì 404 chứ KHÔNG trả bài tiếng Việt dưới URL /en (trùng lặp).
     */
    public function handle(DetailRequest $request, $slug): array
    {
        $lang = Language::fromLocale(app()->getLocale());
        $localizer = app(BlogLocalizer::class);
        $isAdmin = RolePermissions::isAdmin(auth('api')->user()?->role);

        if (! $lang) {
            $blog = $this->baseQuery($isAdmin)
                ->where(fn ($q) => $q->where('slug', $slug)->orWhere('id', $slug))
                ->firstOrFail();

            // Form admin cần mọi bản dịch; khách/vai trò khác chỉ thấy bản tiếng Việt
            return $isAdmin
                ? $localizer->forAdmin($blog)
                : $localizer->localize($blog, null);
        }

        $own = BlogTranslation::where('locale', $lang->value)->where('slug', $slug)->value('blog_id');
        if ($own) {
            return $localizer->localize($this->baseQuery($isAdmin)->findOrFail($own), $lang);
        }

        // Slug bản dịch chỉ duy nhất trong một ngôn ngữ: cùng chuỗi có thể là bản es của bài
        // này và bản en của bài kia — chỉ chuyển hướng khi slug thuộc đúng MỘT bài
        $owners = BlogTranslation::where('slug', $slug)->distinct()->pluck('blog_id');
        $blogId = Blog::where('slug', $slug)->value('id')
            ?? ($owners->count() === 1 ? $owners->first() : null);
        $blog = $blogId ? $this->baseQuery($isAdmin)->find($blogId) : null;
        $tr = $blog ? $localizer->translation($blog, $lang) : null;
        if (! $tr) {
            throw (new ModelNotFoundException)->setModel(Blog::class);
        }

        return $localizer->localize($blog, $lang) + ['redirect_slug' => $tr->slug];
    }

    /** Bài nháp (chờ đọc lại sau `blogs:import`) chỉ admin xem được — khách nhận 404. */
    private function baseQuery(bool $isAdmin)
    {
        return Blog::with(['images', 'translations'])
            ->when(! $isAdmin, fn ($q) => $q->where('status', 'published'));
    }
}
