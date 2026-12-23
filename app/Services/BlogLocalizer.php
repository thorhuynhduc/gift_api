<?php

namespace App\Services;

use Core\Enums\Language;
use Core\Models\Blog;
use Core\Models\BlogTranslation;

/**
 * Ghép bài blog theo ngôn ngữ người xem (locale đặt bởi SetApiLocale).
 *
 * Tiếng Việt = bản gốc ở `blogs`. Ngôn ngữ khác lấy chữ từ `blog_translations`;
 * ảnh, ngày, danh mục, trạng thái vẫn của `blogs`. Mỗi bài trả kèm `alternates`
 * (mã → slug, chỉ ngôn ngữ đã có bản) để website gắn hreflang, nút đổi ngôn ngữ
 * và sitemap — đừng để website tự đoán slug.
 */
class BlogLocalizer
{
    /** Trường chữ lấy từ bản dịch. */
    private const FIELDS = ['title', 'slug', 'excerpt', 'content', 'meta_title', 'meta_description', 'keywords', 'faq'];

    /**
     * @param  Blog  $blog  nên `with('translations')` sẵn, không thì mỗi bài một query
     */
    public function localize(Blog $blog, ?Language $lang, bool $withContent = true): array
    {
        $out = $blog->toArray();
        unset($out['translations'], $out['current_translation']);

        $tr = $lang ? $this->translation($blog, $lang) : null;
        if ($tr) {
            foreach (self::FIELDS as $f) {
                $out[$f] = $tr->{$f};
            }
        }

        $out['locale'] = $tr ? $lang->value : 'vi';
        $out['keywords'] = self::keywordList($out['keywords'] ?? null);
        $out['alternates'] = $this->alternates($blog);
        $out['alternates_updated'] = $this->alternatesUpdated($blog);

        if (! $withContent) {
            unset($out['content']);
        }

        return $out;
    }

    /**
     * Bản tiếng Việt + toàn bộ bản dịch cho form admin. CHỈ gọi khi người xem là
     * admin (RolePermissions::isAdmin) — khách không cần và không nên thấy.
     * `keywords` của bản dịch giữ dạng chuỗi để form sửa thẳng.
     */
    public function forAdmin(Blog $blog): array
    {
        $blog->loadMissing(['images', 'translations']);
        $out = $this->localize($blog, null);
        $out['translations'] = (object) $blog->translations
            ->mapWithKeys(fn (BlogTranslation $t) => [$t->locale => $t->only(['title', 'slug', 'excerpt', 'content', 'meta_title', 'meta_description', 'keywords', 'faq'])])
            ->all();

        return $out;
    }

    /** @return array<string, string> ['vi' => slug, 'en' => slug, …] — chỉ ngôn ngữ đã có bản */
    public function alternates(Blog $blog): array
    {
        $out = ['vi' => $blog->slug];
        // Giữ đúng thứ tự Language::codes() để sitemap/hreflang ổn định
        $byLocale = $blog->translations->keyBy('locale');
        foreach (Language::codes() as $code) {
            if ($byLocale->has($code)) {
                $out[$code] = $byLocale[$code]->slug;
            }
        }

        return $out;
    }

    /**
     * Ngày cập nhật của từng bản (cùng khoá với alternates) — sitemap dùng làm `lastmod`
     * của URL bản dịch; lấy ngày của bài tiếng Việt thì bản dịch mới nạp bị báo là cũ.
     *
     * @return array<string, string|null>
     */
    public function alternatesUpdated(Blog $blog): array
    {
        $out = ['vi' => $blog->updated_at?->toISOString()];
        $byLocale = $blog->translations->keyBy('locale');
        foreach (Language::codes() as $code) {
            if ($byLocale->has($code)) {
                $out[$code] = $byLocale[$code]->updated_at?->toISOString();
            }
        }

        return $out;
    }

    /**
     * Bản dịch đầy đủ của một ngôn ngữ. Danh sách nạp `currentTranslation` (đủ cột, một
     * ngôn ngữ) còn `translations` chỉ có cột nhẹ — ưu tiên cái trước.
     */
    public function translation(Blog $blog, Language $lang): ?BlogTranslation
    {
        if ($blog->relationLoaded('currentTranslation')) {
            $cur = $blog->currentTranslation;

            return $cur && $cur->locale === $lang->value ? $cur : null;
        }

        return $blog->translations->firstWhere('locale', $lang->value);
    }

    /** "a, b,, c" → ['a','b','c'] */
    public static function keywordList(?string $keywords): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $keywords)), fn ($k) => $k !== ''));
    }
}
