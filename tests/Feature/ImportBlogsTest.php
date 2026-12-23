<?php

namespace Tests\Feature;

use Core\Models\Blog;
use Core\Models\BlogTranslation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ImportBlogsTest extends TestCase
{
    use DatabaseTransactions;

    private string $dir;

    private string $viSlug;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/blogs-'.uniqid());
        $this->viSlug = 'noel-da-nang-'.uniqid();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function writeItem(string $locale, array $over = []): void
    {
        $faq = [['q' => 'Q1?', 'a' => 'A1.'], ['q' => 'Q2?', 'a' => 'A2.'], ['q' => 'Q3?', 'a' => 'A3.']];
        $data = array_merge([
            'vi_slug' => $this->viSlug, 'locale' => $locale, 'kind' => 'new',
            'title' => $locale === 'vi' ? 'Noel ở Đà Nẵng' : 'Christmas in Da Nang',
            'slug' => $locale === 'vi' ? $this->viSlug : 'christmas-in-'.$this->viSlug,
            'excerpt' => 'x', 'content' => '<h2>A</h2><ul><li>b</li></ul>',
            'meta_title' => 'Meta', 'meta_description' => 'Desc', 'keywords' => ['k1', 'k2'], 'faq' => $faq,
            'category' => 'Đà Nẵng',
        ], $over);
        File::ensureDirectoryExists("{$this->dir}/{$this->viSlug}");
        File::put("{$this->dir}/{$this->viSlug}/$locale.json", json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    public function test_import_twice_is_idempotent(): void
    {
        $this->writeItem('vi');
        $this->writeItem('en');

        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(0);
        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(0);

        $blogs = Blog::where('slug', $this->viSlug)->get();
        $this->assertCount(1, $blogs);
        $this->assertSame('draft', $blogs[0]->status);
        $this->assertSame('k1, k2', $blogs[0]->keywords);
        $this->assertSame('Q1?', $blogs[0]->faq[0]['q']);
        $this->assertSame(1, BlogTranslation::where('blog_id', $blogs[0]->id)->count());
        $this->assertSame('christmas-in-'.$this->viSlug, BlogTranslation::where('blog_id', $blogs[0]->id)->value('slug'));
    }

    public function test_reimport_keeps_published_status(): void
    {
        $this->writeItem('vi');
        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(0);
        Blog::where('slug', $this->viSlug)->update(['status' => 'published']);

        $this->writeItem('vi', ['content' => '<h2>Sửa sau</h2><ul><li>x</li></ul>']);
        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(0);
        $this->assertSame('published', Blog::where('slug', $this->viSlug)->value('status'));
        $this->assertSame('<h2>A</h2><ul><li>b</li></ul>', Blog::where('slug', $this->viSlug)->value('content'));
    }

    public function test_import_with_error_writes_nothing(): void
    {
        $this->writeItem('vi');
        $this->writeItem('en', ['meta_title' => str_repeat('a', 61)]);

        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(1);
        $this->assertSame(0, Blog::where('slug', $this->viSlug)->count());
    }

    public function test_translation_without_base_post_is_error(): void
    {
        $this->writeItem('en', ['kind' => 'translation']);

        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(1);
        $this->assertSame(0, BlogTranslation::where('slug', 'christmas-in-'.$this->viSlug)->count());
    }

    public function test_translation_slug_owned_by_other_post_is_error(): void
    {
        $other = Blog::create(['uuid' => (string) \Ramsey\Uuid\Uuid::uuid4(), 'title' => 'Khác', 'slug' => 'khac-'.uniqid(), 'status' => 'published']);
        BlogTranslation::create(['blog_id' => $other->id, 'locale' => 'en', 'title' => 'Other', 'slug' => 'christmas-in-'.$this->viSlug]);
        $this->writeItem('vi');
        $this->writeItem('en');

        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(1);
        $this->assertSame(0, Blog::where('slug', $this->viSlug)->count());
    }

    public function test_duplicate_slug_in_batch_is_error(): void
    {
        $this->writeItem('vi');
        $this->writeItem('en', ['slug' => 'dup-'.$this->viSlug]);
        $first = $this->viSlug;
        $this->viSlug = 'noel-khac-'.uniqid();
        $this->writeItem('vi');
        $this->writeItem('en', ['slug' => 'dup-'.$first]);

        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(1);
        $this->assertSame(0, Blog::whereIn('slug', [$first, $this->viSlug])->count());
    }

    public function test_vi_file_cannot_overwrite_published_post(): void
    {
        Blog::create(['uuid' => (string) \Ramsey\Uuid\Uuid::uuid4(), 'title' => 'Bài đang chạy', 'slug' => $this->viSlug, 'content' => '<p>cũ</p>', 'status' => 'published']);
        $this->writeItem('vi');
        $this->writeItem('en');

        // vi.json bị bỏ qua (cảnh báo), bản dịch vẫn nạp
        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(0);
        $blog = Blog::where('slug', $this->viSlug)->first();
        $this->assertSame('<p>cũ</p>', $blog->content);
        $this->assertSame(1, BlogTranslation::where('blog_id', $blog->id)->count());
    }

    public function test_vi_slug_held_by_deleted_post_is_error_not_crash(): void
    {
        Blog::create(['uuid' => (string) \Ramsey\Uuid\Uuid::uuid4(), 'title' => 'Đã xoá', 'slug' => $this->viSlug, 'status' => 'draft'])->delete();
        $this->writeItem('vi');

        $this->artisan('blogs:import', ['dir' => $this->dir])->assertExitCode(1);
    }

    public function test_link_to_draft_post_outside_batch_warns(): void
    {
        $draft = 'nhap-'.uniqid();
        Blog::create(['uuid' => (string) \Ramsey\Uuid\Uuid::uuid4(), 'title' => 'Nháp', 'slug' => $draft, 'status' => 'draft']);
        $this->writeItem('vi', ['content' => '<h2>A</h2><ul><li><a href="/blogs/'.$draft.'">x</a></li></ul>']);

        $this->artisan('blogs:import', ['dir' => $this->dir, '--dry-run' => true])
            ->expectsOutputToContain("/vi/blogs/$draft")
            ->assertExitCode(0);
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->writeItem('vi');
        $this->artisan('blogs:import', ['dir' => $this->dir, '--dry-run' => true])->assertExitCode(0);
        $this->assertSame(0, Blog::where('slug', $this->viSlug)->count());
    }
}
