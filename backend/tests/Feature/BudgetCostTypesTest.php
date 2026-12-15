<?php

namespace Tests\Feature;

use App\Models\BudgetItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class BudgetCostTypesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_budget_reports_totals_per_cost_type(): void
    {
        BudgetItem::factory()->create(['cost_pln' => 1600, 'cost_type' => 'monthly']);
        BudgetItem::factory()->create(['cost_pln' => 400, 'cost_type' => 'monthly']);
        BudgetItem::factory()->create(['cost_pln' => 9600, 'cost_type' => 'yearly']);
        BudgetItem::factory()->create(['cost_pln' => 4800, 'cost_type' => 'one_off']);
        BudgetItem::factory()->create(['cost_pln' => 999, 'cost_type' => 'one_off', 'active' => false]);

        $this->getJson('/api/cms/site')
            ->assertOk()
            ->assertJsonPath('budget.totals', ['monthly' => 2000, 'yearly' => 9600, 'oneOff' => 4800])
            // `total` stays the monthly sum (backwards-compatible for the SPA preview).
            ->assertJsonPath('budget.total', 2000)
            ->assertJsonCount(4, 'budget.items');
    }

    public function test_items_expose_their_cost_type_defaulting_to_monthly(): void
    {
        BudgetItem::factory()->create(['cost_pln' => 100]);

        $this->getJson('/api/cms/site')
            ->assertOk()
            ->assertJsonPath('budget.items.0.costType', 'monthly');
    }

    public function test_admin_can_create_an_item_without_a_slug_and_with_a_cost_type(): void
    {
        Passport::actingAs(User::factory()->create());

        $res = $this->postJson('/api/admin/budget-items', [
            'name' => 'Ortezy AFO',
            'cost_pln' => 3200,
            'cost_type' => 'one_off',
        ])->assertCreated();

        $item = BudgetItem::findOrFail($res->json('id'));
        $this->assertSame('one_off', $item->cost_type);
        $this->assertNotEmpty($item->slug);

        // Optional fields left empty are served as safe defaults, never null.
        $this->getJson('/api/cms/site')
            ->assertJsonPath('budget.items.0.icon', 'gear')
            ->assertJsonPath('budget.items.0.note', '')
            ->assertJsonPath('budget.items.0.freq', '');
    }

    public function test_admin_can_change_the_cost_type_and_unknown_types_are_rejected(): void
    {
        Passport::actingAs(User::factory()->create());
        $item = BudgetItem::factory()->create();

        $this->patchJson("/api/admin/budget-items/{$item->id}", ['cost_type' => 'yearly'])->assertOk();
        $this->assertSame('yearly', $item->fresh()->cost_type);

        $this->patchJson("/api/admin/budget-items/{$item->id}", ['cost_type' => 'weekly'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cost_type');
    }

    public function test_admin_can_delete_an_item(): void
    {
        Passport::actingAs(User::factory()->create());
        $item = BudgetItem::factory()->create();

        $this->deleteJson("/api/admin/budget-items/{$item->id}")->assertNoContent();
        $this->assertModelMissing($item);
    }
}
