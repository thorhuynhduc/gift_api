<?php

namespace Tests\Feature;

use Core\Models\Feedback;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_can_list_feedbacks_by_placement(): void
    {
        $this->getJson('/api/v1/feedbacks?placement=home')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_sync_assigns_placement_and_prunes(): void
    {
        $this->actingAsAdmin();

        // ảnh đã upload (giả lập) chưa gán placement
        $a = Feedback::create(['uuid' => 'uuid-a', 'key' => 'k', 'path' => 'p']);
        $b = Feedback::create(['uuid' => 'uuid-b', 'key' => 'k', 'path' => 'p']);
        $old = Feedback::create(['uuid' => 'uuid-old', 'key' => 'k', 'path' => 'p', 'placement' => 'home']);

        $this->postJson('/api/v1/feedbacks', ['placement' => 'home', 'images' => ['uuid-a', 'uuid-b']])
            ->assertOk();

        $this->assertDatabaseHas('feedbacks', ['uuid' => 'uuid-a', 'placement' => 'home']);
        $this->assertDatabaseHas('feedbacks', ['uuid' => 'uuid-b', 'placement' => 'home']);
        // ảnh home cũ không nằm trong danh sách -> bị xoá
        $this->assertDatabaseMissing('feedbacks', ['id' => $old->id]);
    }

    public function test_delete_feedback(): void
    {
        $this->actingAsAdmin();
        $f = Feedback::create(['uuid' => 'uuid-del', 'key' => 'k', 'path' => 'p', 'placement' => 'wedding']);
        $this->deleteJson("/api/v1/feedbacks/{$f->id}")->assertOk();
        $this->assertDatabaseMissing('feedbacks', ['id' => $f->id]);
    }
}
