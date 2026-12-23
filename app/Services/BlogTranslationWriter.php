<?php

namespace App\Services;

use Core\Enums\Language;
use Core\Models\Blog;
use Core\Models\BlogImage;
use Core\Models\BlogTranslation;
use Illuminate\Support\Str;

/**
 * Ghi bài blog: bản dịch, slug duy nhất, gắn ảnh. Dùng chung cho Blog/Store,
 * Blog/Update và lệnh `blogs:import`.
 */
class BlogTranslationWriter
{
    /** Trường SEO dùng chung cho bản tiếng Việt và bản dịch. */
    public const SEO_FIELDS = ['meta_title', 'meta_description', 'keywords', 'faq'];

    /**
     * Luật kiểm tra trường SEO, `$prefix` = '' (bản tiếng Việt) hoặc 'translations.en.'.
     * Giới hạn cứng 70/170 khớp cột DB; mức khuyến nghị 60/155 do admin + validator nội dung nhắc.
     */
    public static function seoRules(string $prefix = ''): array
    {
        return [
            $prefix.'meta_title' => 'nullable|string|max:70',
            $prefix.'meta_description' => 'nullable|string|max:170',
            $prefix.'keywords' => 'nullable|string|max:500',
            $prefix.'faq' => 'nullable|array|max:10',
            $prefix.'faq.*.q' => 'required|string|max:300',
            $prefix.'faq.*.a' => 'required|string|max:3000',
        ];
    }

    /** Luật cho khối `translations` — chỉ nhận mã trong Language::codes(); `null` = xoá bản đó. */
    public static function translationRules(): array
    {
        $rules = ['translations' => 'nullable|array:'.implode(',', Language::codes())];
        foreach (Language::codes() as $code) {
            $p = "translations.$code.";
            $rules["translations.$code"] = 'nullable|array';
            // Chỉ bắt tiêu đề khi gửi object (null = xoá bản dịch)
            $rules[$p.'title'] = "required_with:translations.$code|string|max:255";
            $rules[$p.'slug'] = 'nullable|string|max:255';
            $rules[$p.'excerpt'] = 'nullable|string';
            $rules[$p.'content'] = 'nullable|string';
            $rules += self::seoRules($p);
        }

        return $rules;
    }

    /**
     * Upsert theo (blog, locale). Mã có giá trị null → xoá bản đó; mã không gửi → giữ nguyên.
     *
     * @param  array<string, array|null>  $translations
     */
    public function sync(Blog $blog, array $translations): void
    {
        foreach ($translations as $code => $data) {
            if (! Language::tryFrom((string) $code)) {
                continue;
            }

            $existing = BlogTranslation::where('blog_id', $blog->id)->where('locale', $code)->first();

            if ($data === null) {
                $existing?->delete();

                continue;
            }

            $row = $existing ?? new BlogTranslation(['blog_id' => $blog->id, 'locale' => $code]);
            $givenSlug = trim((string) ($data['slug'] ?? ''));
            // Bản đã có mà không gửi slug → giữ URL cũ (sửa tiêu đề không được làm link cũ thành 404)
            if ($givenSlug !== '' || ! $existing) {
                $wanted = Str::slug($givenSlug ?: (string) $data['title']) ?: 'post';
                if ($row->slug !== $wanted) {
                    $row->slug = $this->uniqueTranslationSlug($code, $wanted, $row->id);
                }
            }
            $row->title = $data['title'];
            foreach (['excerpt', 'content', ...self::SEO_FIELDS] as $f) {
                if (array_key_exists($f, $data)) {
                    $row->{$f} = $data[$f];
                }
            }
            $row->save();
        }

        $blog->unsetRelation('translations');
    }

    /** Slug bài tiếng Việt duy nhất (giữ cách cũ: `-2`, `-3`… khi trùng). */
    public function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'bai-viet';

        return $this->firstFree($base, fn ($s) => Blog::withTrashed()->where('slug', $s)
            ->when($ignoreId, fn ($q) => $q->where('id', '<>', $ignoreId))->exists());
    }

    public function syncImages(Blog $blog, array $images): void
    {
        BlogImage::where('blog_id', $blog->id)->whereNotIn('uuid', $images ?: ['__none__'])->delete();

        foreach ($images as $uuid) {
            BlogImage::where('uuid', $uuid)->update(['blog_id' => $blog->id]);
        }
    }

    private function uniqueTranslationSlug(string $locale, string $base, ?int $ignoreId): string
    {
        return $this->firstFree($base, fn ($s) => BlogTranslation::where('locale', $locale)->where('slug', $s)
            ->when($ignoreId, fn ($q) => $q->where('id', '<>', $ignoreId))->exists());
    }

    private function firstFree(string $base, callable $taken): string
    {
        $slug = $base;
        $i = 1;
        while ($taken($slug)) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
