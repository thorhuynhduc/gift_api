<?php

namespace Tests\Feature;

use Core\Models\BlogTranslation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BlogTranslationWriteTest extends TestCase
{
    use DatabaseTransactions;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'title' => 'Giáng sinh ở Đà Nẵng '.uniqid(),
            'content' => '<p>vi</p>',
            'meta_title' => 'Giáng sinh Đà Nẵng',
            'meta_description' => 'Mô tả',
            'keywords' => 'giáng sinh đà nẵng, noel',
            'faq' => [['q' => 'Hỏi?', 'a' => 'Đáp.']],
            'translations' => [
                'en' => ['title' => 'Christmas in Da Nang', 'slug' => 'christmas-in-da-nang-'.uniqid(), 'content' => '<p>en</p>', 'faq' => [['q' => 'Q?', 'a' => 'A.']]],
            ],
        ], $extra);
    }

    public function test_store_with_seo_and_translations(): void
    {
        $this->actingAsAdmin();
        $res = $this->postJson('/api/v1/blogs', $this->payload())->assertOk();

        $id = $res->json('data.id');
        $res->assertJsonPath('data.meta_title', 'Giáng sinh Đà Nẵng')
            ->assertJsonPath('data.faq.0.q', 'Hỏi?')
            ->assertJsonPath('data.translations.en.title', 'Christmas in Da Nang')
            ->assertJsonPath('data.translations.en.faq.0.a', 'A.');
        $this->assertSame(1, BlogTranslation::where('blog_id', $id)->count());
    }

    public function test_update_without_translations_keeps_them(): void
    {
        $this->actingAsAdmin();
        $id = $this->postJson('/api/v1/blogs', $this->payload())->json('data.id');

        $this->putJson("/api/v1/blogs/$id", ['title' => 'Đổi tên'])->assertOk()
            ->assertJsonPath('data.translations.en.title', 'Christmas in Da Nang');
        $this->assertSame(1, BlogTranslation::where('blog_id', $id)->count());
    }

    public function test_update_translation_null_deletes_it(): void
    {
        $this->actingAsAdmin();
        $id = $this->postJson('/api/v1/blogs', $this->payload())->json('data.id');

        $this->putJson("/api/v1/blogs/$id", [
            'translations' => ['en' => null, 'ko' => ['title' => '다낭 크리스마스', 'slug' => 'danang-christmas-'.uniqid()]],
        ])->assertOk();

        $this->assertSame(['ko'], BlogTranslation::where('blog_id', $id)->pluck('locale')->all());
    }

    public function test_duplicate_slug_same_locale_gets_suffix(): void
    {
        $this->actingAsAdmin();
        $slug = 'same-'.uniqid();
        $p = fn () => $this->payload(['translations' => ['en' => ['title' => 'X', 'slug' => $slug]]]);

        $a = $this->postJson('/api/v1/blogs', $p())->json('data.translations.en.slug');
        $b = $this->postJson('/api/v1/blogs', $p())->json('data.translations.en.slug');

        $this->assertSame($slug, $a);
        $this->assertSame($slug.'-2', $b);
    }

    public function test_same_slug_different_locale_allowed(): void
    {
        $this->actingAsAdmin();
        $slug = 'navidad-'.uniqid();
        $res = $this->postJson('/api/v1/blogs', $this->payload(['translations' => [
            'en' => ['title' => 'X', 'slug' => $slug],
            'es' => ['title' => 'Y', 'slug' => $slug],
        ]]))->assertOk();

        $this->assertSame($slug, $res->json('data.translations.en.slug'));
        $this->assertSame($slug, $res->json('data.translations.es.slug'));
    }

    public function test_slug_falls_back_to_title(): void
    {
        $this->actingAsAdmin();
        $title = 'Tet Holiday Guide '.uniqid();
        $res = $this->postJson('/api/v1/blogs', $this->payload(['translations' => ['en' => ['title' => $title]]]))->assertOk();

        $this->assertSame(\Illuminate\Support\Str::slug($title), $res->json('data.translations.en.slug'));
    }

    public function test_update_translation_title_without_slug_keeps_slug(): void
    {
        $this->actingAsAdmin();
        $res = $this->postJson('/api/v1/blogs', $this->payload())->assertOk();
        $id = $res->json('data.id');
        $slug = $res->json('data.translations.en.slug');

        // Đổi tiêu đề, gửi slug rỗng → URL bản dịch phải giữ nguyên (đổi slug là link cũ thành 404)
        $this->putJson("/api/v1/blogs/$id", ['translations' => ['en' => ['title' => 'A brand new title', 'slug' => '']]])
            ->assertOk()->assertJsonPath('data.translations.en.slug', $slug)
            ->assertJsonPath('data.translations.en.title', 'A brand new title');
    }

    public function test_unknown_locale_rejected(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/blogs', $this->payload(['translations' => ['fr' => ['title' => 'Noël']]]))
            ->assertStatus(422);
    }

    public function test_meta_title_too_long_rejected(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/blogs', $this->payload(['meta_title' => str_repeat('a', 71)]))->assertStatus(422);
    }

    public function test_admin_detail_has_translations_editor_does_not(): void
    {
        $this->actingAsAdmin();
        $id = $this->postJson('/api/v1/blogs', $this->payload())->json('data.id');
        $this->getJson("/api/v1/blogs/$id")->assertOk()->assertJsonPath('data.translations.en.title', 'Christmas in Da Nang');

        $this->actingAsEditor();
        $res = $this->getJson("/api/v1/blogs/$id")->assertOk();
        $this->assertArrayNotHasKey('translations', $res->json('data'));
    }
}
