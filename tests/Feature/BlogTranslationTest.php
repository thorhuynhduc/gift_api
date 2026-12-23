<?php

namespace Tests\Feature;

use Core\Models\Blog;
use Core\Models\BlogTranslation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

class BlogTranslationTest extends TestCase
{
    use DatabaseTransactions;

    private function makeBlog(): Blog
    {
        return Blog::create([
            'uuid' => (string) Uuid::uuid4(),
            'title' => 'Giáng sinh ở Đà Nẵng',
            'slug' => 'giang-sinh-da-nang-'.uniqid(),
            'content' => '<p>x</p>',
            'status' => 'published',
            'meta_title' => 'Giáng sinh ở Đà Nẵng',
            'faq' => [['q' => 'Hỏi', 'a' => 'Đáp']],
        ]);
    }

    public function test_blog_has_translations_and_cascade_delete(): void
    {
        $blog = $this->makeBlog();
        foreach (['en', 'ko'] as $l) {
            BlogTranslation::create([
                'blog_id' => $blog->id, 'locale' => $l, 'title' => "T $l",
                'slug' => 'christmas-'.uniqid(), 'faq' => [['q' => 'Q', 'a' => 'A']],
            ]);
        }

        $this->assertSame(2, $blog->translations()->count());
        $this->assertSame('Q', $blog->translations()->first()->faq[0]['q']);
        $this->assertSame('Hỏi', $blog->fresh()->faq[0]['q']);

        $id = $blog->id;
        $blog->forceDelete();
        $this->assertSame(0, BlogTranslation::where('blog_id', $id)->count());
    }

    public function test_translation_slug_unique_per_locale(): void
    {
        $a = $this->makeBlog();
        $b = $this->makeBlog();
        $slug = 'same-slug-'.uniqid();

        BlogTranslation::create(['blog_id' => $a->id, 'locale' => 'en', 'title' => 'A', 'slug' => $slug]);
        BlogTranslation::create(['blog_id' => $a->id, 'locale' => 'es', 'title' => 'A', 'slug' => $slug]);
        $this->assertSame(2, BlogTranslation::where('slug', $slug)->count());

        $this->expectException(QueryException::class);
        BlogTranslation::create(['blog_id' => $b->id, 'locale' => 'en', 'title' => 'B', 'slug' => $slug]);
    }
}
