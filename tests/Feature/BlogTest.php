<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_list_blogs(): void
    {
        $this->getJson('/api/v1/blogs')->assertOk()->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_create_generates_unique_slug(): void
    {
        $this->actingAsAdmin();

        $a = $this->postJson('/api/v1/blogs', ['title' => 'Cách giữ hoa tươi', 'content' => '<p>x</p>'])
            ->assertOk();
        $b = $this->postJson('/api/v1/blogs', ['title' => 'Cách giữ hoa tươi', 'content' => '<p>y</p>'])
            ->assertOk();

        $this->assertNotEquals($a->json('data.slug'), $b->json('data.slug'));
    }

    public function test_detail_by_slug(): void
    {
        $this->actingAsAdmin();
        $slug = $this->postJson('/api/v1/blogs', ['title' => 'Bài Viết Chi Tiết', 'content' => '<p>hi</p>'])
            ->json('data.slug');

        $this->getJson("/api/v1/blogs/$slug")
            ->assertOk()
            ->assertJsonPath('data.slug', $slug);
    }

    public function test_update_and_delete_blog(): void
    {
        $this->actingAsAdmin();
        $id = $this->postJson('/api/v1/blogs', ['title' => 'Cũ'])->json('data.id');

        $this->putJson("/api/v1/blogs/$id", ['title' => 'Đã sửa', 'status' => 'draft'])
            ->assertOk()->assertJsonPath('data.title', 'Đã sửa');

        $this->deleteJson("/api/v1/blogs/$id")->assertOk();
    }

    public function test_create_requires_title(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/blogs', ['content' => 'x'])->assertStatus(422);
    }
}
