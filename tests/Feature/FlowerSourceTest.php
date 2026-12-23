<?php

namespace Tests\Feature;

use Core\Models\FlowerSource;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FlowerSourceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_list_only_shows_active_sources(): void
    {
        FlowerSource::create(['name' => 'Group A', 'platform' => 'zalo', 'status' => 'active']);
        FlowerSource::create(['name' => 'Group B', 'platform' => 'facebook', 'status' => 'inactive']);

        $names = collect($this->getJson('/api/v1/flower-sources')->assertOk()->json('data'))->pluck('name');

        $this->assertTrue($names->contains('Group A'));
        $this->assertFalse($names->contains('Group B'));
    }

    public function test_all_flag_is_ignored_for_guests_and_works_for_admin(): void
    {
        FlowerSource::create(['name' => 'Group Off', 'platform' => 'zalo', 'status' => 'inactive']);

        $guest = collect($this->getJson('/api/v1/flower-sources?all=1')->json('data'))->pluck('name');
        $this->assertFalse($guest->contains('Group Off'));

        $this->actingAsAdmin();
        $admin = collect($this->getJson('/api/v1/flower-sources?all=1')->json('data'))->pluck('name');
        $this->assertTrue($admin->contains('Group Off'));
    }

    public function test_create_flower_source_is_admin_only(): void
    {
        $body = ['name' => 'Group C', 'platform' => 'zalo', 'status' => 'active'];

        $this->postJson('/api/v1/flower-sources', $body)->assertUnauthorized();

        $this->actingAsEditor();
        $this->postJson('/api/v1/flower-sources', $body)->assertForbidden();

        $this->actingAsAdmin();
        $this->postJson('/api/v1/flower-sources', $body)->assertStatus(201);
        $this->assertDatabaseHas('flower_sources', ['name' => 'Group C']);
    }

    public function test_admin_can_update_flower_source(): void
    {
        $source = FlowerSource::create(['name' => 'Old Name', 'platform' => 'zalo', 'status' => 'active']);

        $this->actingAsAdmin();
        $this->putJson("/api/v1/flower-sources/{$source->id}", ['name' => 'New Name'])->assertOk();
        $this->assertDatabaseHas('flower_sources', ['id' => $source->id, 'name' => 'New Name']);
    }

    public function test_admin_can_delete_flower_source(): void
    {
        $source = FlowerSource::create(['name' => 'To Delete', 'platform' => 'facebook', 'status' => 'active']);

        $this->actingAsAdmin();
        $this->deleteJson("/api/v1/flower-sources/{$source->id}")->assertNoContent();
        $this->assertDatabaseMissing('flower_sources', ['id' => $source->id]);
    }
}
