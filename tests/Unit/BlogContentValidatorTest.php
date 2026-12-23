<?php

namespace Tests\Unit;

use App\Services\BlogContentValidator;
use PHPUnit\Framework\TestCase;

class BlogContentValidatorTest extends TestCase
{
    private function item(array $over = []): array
    {
        return array_merge([
            'vi_slug' => 'giang-sinh-da-nang',
            'locale' => 'en',
            'kind' => 'translation',
            'title' => 'Christmas in Da Nang',
            'slug' => 'christmas-in-da-nang',
            'excerpt' => 'Short.',
            'content' => '<h2>Why</h2><p>Visit Đà Nẵng at Christmas.</p><ul><li>One</li></ul>',
            'meta_title' => 'Christmas in Da Nang',
            'meta_description' => 'A guide.',
            'keywords' => ['christmas da nang'],
            'faq' => [],
        ], $over);
    }

    private function check(array $over = [], array $known = []): array
    {
        return (new BlogContentValidator)->check($this->item($over), $known);
    }

    public function test_valid_item_has_no_errors(): void
    {
        $this->assertSame([], $this->check()['errors']);
    }

    public function test_meta_title_over_60_is_error(): void
    {
        $this->assertNotEmpty($this->check(['meta_title' => str_repeat('a', 61)])['errors']);
        $this->assertSame([], $this->check(['meta_title' => str_repeat('ạ', 60), 'locale' => 'vi'])['errors']);
    }

    public function test_meta_description_over_155_is_error(): void
    {
        $this->assertNotEmpty($this->check(['meta_description' => str_repeat('a', 156)])['errors']);
    }

    public function test_vietnamese_word_in_foreign_post_is_error_but_names_allowed(): void
    {
        $this->assertNotEmpty($this->check(['content' => '<p>Merry Giáng sinh</p>'])['errors']);
        $this->assertSame([], $this->check(['content' => '<h2>A</h2><p>Đà Nẵng, Hội An, Tết, Bà Nà</p>'])['errors']);
        // Tiếng Tây Ban Nha dùng á é í ó ú: "Navidad en Đà Nẵng, día festivo" không phải lỗi
        $this->assertSame([], $this->check(['locale' => 'es', 'content' => '<h2>a</h2><p>Navidad en Đà Nẵng, día festivo</p>'])['errors']);
        $this->assertNotEmpty($this->check(['locale' => 'es', 'content' => '<p>Mừng Navidad</p>'])['errors']);
        // Bài tiếng Việt thì dĩ nhiên được
        $this->assertSame([], $this->check(['locale' => 'vi', 'content' => '<p>Giáng sinh</p>'])['errors']);
    }

    public function test_non_ascii_slug_is_error(): void
    {
        $this->assertNotEmpty($this->check(['slug' => 'giáng-sinh'])['errors']);
        $this->assertNotEmpty($this->check(['slug' => 'Christmas_DaNang'])['errors']);
    }

    public function test_missing_required_fields_is_error(): void
    {
        $this->assertNotEmpty($this->check(['meta_title' => ''])['errors']);
        $this->assertNotEmpty($this->check(['keywords' => []])['errors']);
    }

    public function test_new_post_needs_faq_h2_and_list(): void
    {
        $faq3 = [['q' => 'a', 'a' => 'b'], ['q' => 'c', 'a' => 'd'], ['q' => 'e', 'a' => 'f']];
        $this->assertNotEmpty($this->check(['kind' => 'new', 'faq' => []])['errors']);
        $this->assertNotEmpty($this->check(['kind' => 'new', 'faq' => $faq3, 'content' => '<p>no heading</p><ul><li>x</li></ul>'])['errors']);
        $this->assertNotEmpty($this->check(['kind' => 'new', 'faq' => $faq3, 'content' => '<h2>x</h2><p>no list</p>'])['errors']);
        $this->assertSame([], $this->check(['kind' => 'new', 'faq' => $faq3])['errors']);
    }

    public function test_new_post_length_out_of_range_is_warning(): void
    {
        $faq3 = [['q' => 'a', 'a' => 'b'], ['q' => 'c', 'a' => 'd'], ['q' => 'e', 'a' => 'f']];
        $short = $this->check(['kind' => 'new', 'faq' => $faq3, 'content' => '<h2>x</h2><ul><li>'.str_repeat('word ', 500).'</li></ul>']);
        $this->assertSame([], $short['errors']);
        $this->assertSame(['độ dài 501 từ, nên trong 900–1300'], $short['warnings']);

        $ok = $this->check(['kind' => 'new', 'faq' => $faq3, 'content' => '<h2>x</h2><ul><li>'.str_repeat('word ', 1000).'</li></ul>']);
        $this->assertSame([], $ok['warnings']);

        $zh = $this->check(['kind' => 'new', 'locale' => 'zh', 'faq' => $faq3, 'content' => '<h2>x</h2><ul><li>'.str_repeat('圣诞', 900).'</li></ul>']);
        $this->assertSame([], $zh['warnings']);
    }

    public function test_internal_link_to_unknown_slug_is_warning(): void
    {
        $res = $this->check(['content' => '<h2>a</h2><p><a href="/en/blogs/missing">x</a> <a href="/en/blogs/known">y</a></p>'], ['en' => ['known']]);
        $this->assertSame([], $res['errors']);
        $this->assertCount(1, $res['warnings']);
        $this->assertStringContainsString('missing', $res['warnings'][0]);
    }
}
