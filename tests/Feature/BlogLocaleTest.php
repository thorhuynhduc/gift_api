<?php

namespace Tests\Feature;

use Core\Models\Blog;
use Core\Models\BlogTranslation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

class BlogLocaleTest extends TestCase
{
    use DatabaseTransactions;

    private Blog $translated;

    private Blog $viOnly;

    private string $enSlug;

    protected function setUp(): void
    {
        parent::setUp();

        // Bảng dùng chung DB dev: ẩn bài có sẵn khỏi các phép đếm bằng cách lọc theo search
        $tag = 'zzt'.uniqid();
        $this->translated = $this->blog("Noel $tag");
        $this->viOnly = $this->blog("Hoa $tag");
        $this->enSlug = 'christmas-in-da-nang-'.$tag;

        BlogTranslation::create([
            'blog_id' => $this->translated->id, 'locale' => 'en',
            'title' => "Christmas $tag", 'slug' => $this->enSlug, 'excerpt' => 'EN excerpt',
            'content' => '<p>EN</p>', 'meta_title' => 'EN meta', 'keywords' => 'christmas da nang, xmas',
            'faq' => [['q' => 'EN Q', 'a' => 'EN A']],
        ]);
        $this->tag = $tag;
    }

    private string $tag;

    private function blog(string $title): Blog
    {
        return Blog::create([
            'uuid' => (string) Uuid::uuid4(), 'title' => $title,
            'slug' => 'bai-'.uniqid(), 'content' => '<p>VI</p>', 'status' => 'published',
            'published_at' => now(),
        ]);
    }

    public function test_vietnamese_list_unchanged_plus_alternates(): void
    {
        $res = $this->getJson('/api/v1/blogs?search='.$this->tag)->assertOk();

        $this->assertSame(2, $res->json('meta.total'));
        $row = collect($res->json('data'))->firstWhere('id', $this->translated->id);
        $this->assertSame($this->translated->slug, $row['slug']);
        $this->assertSame('vi', $row['locale']);
        $this->assertSame(['vi' => $this->translated->slug, 'en' => $this->enSlug], $row['alternates']);
        $this->assertSame(['vi' => $this->viOnly->slug], collect($res->json('data'))->firstWhere('id', $this->viOnly->id)['alternates']);
    }

    public function test_english_list_only_translated(): void
    {
        $res = $this->getJson('/api/v1/blogs?search='.$this->tag, ['Accept-Language' => 'en'])->assertOk();

        $this->assertSame(1, $res->json('meta.total'));
        $this->assertSame($this->enSlug, $res->json('data.0.slug'));
        $this->assertSame('Christmas '.$this->tag, $res->json('data.0.title'));
        $this->assertSame('en', $res->json('data.0.locale'));
    }

    public function test_english_detail_by_english_slug(): void
    {
        $res = $this->getJson('/api/v1/blogs/'.$this->enSlug, ['Accept-Language' => 'en'])->assertOk();

        $res->assertJsonPath('data.content', '<p>EN</p>')
            ->assertJsonPath('data.faq.0.q', 'EN Q')
            ->assertJsonPath('data.keywords', ['christmas da nang', 'xmas'])
            ->assertJsonPath('data.meta_title', 'EN meta');
        $this->assertNull($res->json('data.redirect_slug'));
    }

    public function test_english_detail_by_vietnamese_slug_gives_redirect(): void
    {
        $this->getJson('/api/v1/blogs/'.$this->translated->slug, ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.redirect_slug', $this->enSlug);
    }

    public function test_korean_detail_without_translation_404(): void
    {
        $this->getJson('/api/v1/blogs/'.$this->translated->slug, ['Accept-Language' => 'ko'])->assertNotFound();
        $this->getJson('/api/v1/blogs/'.$this->enSlug, ['Accept-Language' => 'ko'])->assertNotFound();
    }

    public function test_vietnamese_detail_keeps_old_behaviour(): void
    {
        $this->getJson('/api/v1/blogs/'.$this->translated->slug)->assertOk()
            ->assertJsonPath('data.content', '<p>VI</p>')
            ->assertJsonPath('data.alternates.en', $this->enSlug);
        $this->getJson('/api/v1/blogs/'.$this->translated->id)->assertOk()
            ->assertJsonPath('data.slug', $this->translated->slug);
    }

    public function test_draft_hidden_from_public_but_visible_to_admin(): void
    {
        $this->translated->update(['status' => 'draft']);

        $this->getJson('/api/v1/blogs/'.$this->translated->slug)->assertNotFound();
        $this->getJson('/api/v1/blogs/'.$this->enSlug, ['Accept-Language' => 'en'])->assertNotFound();
        $this->getJson('/api/v1/blogs/'.$this->translated->slug, ['Accept-Language' => 'en'])->assertNotFound();
        // Khách tự thêm ?status=draft cũng không thấy bài nháp
        $ids = collect($this->getJson('/api/v1/blogs?status=draft&search='.$this->tag)->json('data'))->pluck('id');
        $this->assertNotContains($this->translated->id, $ids);
        $this->assertSame(1, $this->getJson('/api/v1/blogs?search='.$this->tag)->json('meta.total'));

        $this->actingAsAdmin();
        $this->getJson('/api/v1/blogs/'.$this->translated->id)->assertOk();
        $this->assertSame(1, $this->getJson('/api/v1/blogs?status=draft&search='.$this->tag)->json('meta.total'));
        $this->assertSame(2, $this->getJson('/api/v1/blogs?search='.$this->tag)->json('meta.total'));
    }

    public function test_list_has_per_language_updated_at_for_sitemap(): void
    {
        $row = collect($this->getJson('/api/v1/blogs?search='.$this->tag)->json('data'))
            ->firstWhere('id', $this->translated->id);

        $this->assertSame(['vi', 'en'], array_keys($row['alternates_updated']));
        $en = BlogTranslation::where('blog_id', $this->translated->id)->where('locale', 'en')->first();
        $this->assertSame($en->updated_at->toISOString(), $row['alternates_updated']['en']);
    }

    public function test_list_does_not_load_translation_content(): void
    {
        \Illuminate\Support\Facades\DB::enableQueryLog();
        $this->getJson('/api/v1/blogs?search='.$this->tag)->assertOk();
        $this->getJson('/api/v1/blogs?search='.$this->tag, ['Accept-Language' => 'en'])->assertOk()
            ->assertJsonPath('data.0.content', '<p>EN</p>');

        $full = collect(\Illuminate\Support\Facades\DB::getQueryLog())->pluck('query')
            ->filter(fn ($q) => str_contains($q, 'from `blog_translations`') && str_contains($q, 'select *'))
            ->filter(fn ($q) => ! str_contains($q, '`locale` = ?'));
        $this->assertCount(0, $full, 'không được nạp toàn bộ cột mọi bản dịch: '.$full->implode(' | '));
    }

    public function test_ambiguous_cross_language_slug_is_404(): void
    {
        $other = $this->blog('Khác '.$this->tag);
        $shared = 'shared-'.$this->tag;
        // Cùng một slug: bản es của bài này, bản en của bài kia — /ko/blogs/<shared> không biết chọn bài nào
        BlogTranslation::create(['blog_id' => $this->translated->id, 'locale' => 'es', 'title' => 'ES', 'slug' => $shared]);
        BlogTranslation::create(['blog_id' => $other->id, 'locale' => 'en', 'title' => 'EN2', 'slug' => $shared]);
        foreach ([$this->translated, $other] as $b) {
            BlogTranslation::create(['blog_id' => $b->id, 'locale' => 'ko', 'title' => 'KO', 'slug' => 'ko-'.$b->id]);
        }

        $this->getJson('/api/v1/blogs/'.$shared, ['Accept-Language' => 'ko'])->assertNotFound();
        // Slug chỉ thuộc một bài thì vẫn chuyển hướng như cũ
        $this->getJson('/api/v1/blogs/'.$this->enSlug, ['Accept-Language' => 'ko'])
            ->assertOk()->assertJsonPath('data.redirect_slug', 'ko-'.$this->translated->id);
    }

    public function test_public_response_has_no_translations_key(): void
    {
        $res = $this->getJson('/api/v1/blogs/'.$this->translated->slug)->assertOk();
        $this->assertArrayNotHasKey('translations', $res->json('data'));
        $list = $this->getJson('/api/v1/blogs?search='.$this->tag)->json('data.0');
        $this->assertArrayNotHasKey('translations', $list);
    }
}
