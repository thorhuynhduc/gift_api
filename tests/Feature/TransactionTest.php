<?php

namespace Tests\Feature;

use Core\Models\Transaction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_cannot_access(): void
    {
        $this->getJson('/api/v1/transactions')->assertUnauthorized();
    }

    public function test_admin_can_create_list_update_delete(): void
    {
        $this->actingAsAdmin();

        $res = $this->postJson('/api/v1/transactions', [
            'type' => 'income', 'amount' => 500000, 'occurred_at' => '2026-05-30',
            'category' => 'Bán hàng', 'note' => 'đơn A',
        ])->assertOk();
        $id = $res->json('data.id');

        $this->getJson('/api/v1/transactions')->assertOk()->assertJsonStructure(['data', 'meta']);

        $this->putJson("/api/v1/transactions/$id", ['amount' => 600000])
            ->assertOk()->assertJsonPath('data.amount', 600000);

        $this->deleteJson("/api/v1/transactions/$id")->assertOk();
        $this->assertDatabaseMissing('transactions', ['id' => $id]);
    }

    public function test_summary_computes_totals(): void
    {
        $this->actingAsAdmin();
        Transaction::create(['type' => 'income', 'amount' => 300000, 'occurred_at' => '2026-05-15']);
        Transaction::create(['type' => 'expense', 'amount' => 100000, 'occurred_at' => '2026-05-16']);

        $this->getJson('/api/v1/transactions/summary?from=2026-05-01&to=2026-05-31')
            ->assertOk()
            ->assertJsonPath('data.income', fn ($v) => $v >= 300000)
            ->assertJsonPath('data.expense', fn ($v) => $v >= 100000);
    }

    public function test_export_returns_download_url(): void
    {
        $this->actingAsAdmin();
        Transaction::create(['type' => 'income', 'amount' => 1000, 'occurred_at' => '2026-05-15']);

        $this->getJson('/api/v1/transactions/export')
            ->assertOk()
            ->assertJsonStructure(['download_url']);
    }

    public function test_create_requires_valid_fields(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/transactions', ['type' => 'bad'])->assertStatus(422);
    }
}
