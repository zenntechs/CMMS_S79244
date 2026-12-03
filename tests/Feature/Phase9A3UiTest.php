<?php

namespace Tests\Feature;

use App\Enums\WorkOrderState;
use App\Models\SpareItem;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase9A3UiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function chief(): User
    {
        return User::where('email', 'chief@cmms.test')->firstOrFail();
    }

    private function technician(): User
    {
        return User::where('email', 'tech1@cmms.test')->firstOrFail();
    }

    private function viewer(): User
    {
        return User::where('email', 'viewer@cmms.test')->firstOrFail();
    }

    private function workOrder(string $reference): WorkOrder
    {
        return WorkOrder::where('reference', $reference)->firstOrFail();
    }

    public function test_work_order_lifecycle_indicator_reflects_each_current_state(): void
    {
        $chief = $this->chief();

        $open = $this->actingAs($chief)->get(route('work-orders.show', $this->workOrder('WO-0001')));
        $open->assertOk()
            ->assertSee('Lifecycle')
            ->assertSee('Created and assigned')
            ->assertSee('Current stage')
            ->assertSee('Start work');

        $inProgress = $this->actingAs($chief)->get(route('work-orders.show', $this->workOrder('WO-0002')));
        $inProgress->assertOk()
            ->assertSee('Work under way')
            ->assertSee('Current stage')
            ->assertSee('Submit for approval');

        $submitted = $this->actingAs($chief)->get(route('work-orders.show', $this->workOrder('WO-0003')));
        $submitted->assertOk()
            ->assertSee('Awaiting review')
            ->assertSee('Current stage')
            ->assertSee('Approve and close');

        $closed = $this->actingAs($chief)->get(route('work-orders.show', $this->workOrder('WO-0005')));
        $closed->assertOk()
            ->assertSee('Approved and closed')
            ->assertSee('This work order is closed and cannot be modified');
    }

    public function test_return_for_correction_resets_the_submitted_stage_presentation(): void
    {
        $workOrder = $this->workOrder('WO-0001');
        $technician = $this->technician();
        $chief = $this->chief();

        $this->actingAs($technician)->post(route('work-orders.start', $workOrder))->assertRedirect();
        $this->actingAs($technician)->post(route('work-orders.submit', $workOrder), [
            'actual_completion_date' => '2026-11-25',
            'actual_completion_hours' => '1270.00',
            'completion_notes' => 'Completed inspection and replaced the worn filter element.',
        ])->assertRedirect();
        $this->actingAs($chief)->post(route('work-orders.return', $workOrder), [
            'reason' => 'Recheck the recorded running hours before resubmission.',
        ])->assertRedirect();

        $response = $this->actingAs($technician)->get(route('work-orders.show', $workOrder->fresh()));

        $response->assertOk()
            ->assertSee('Returned for correction')
            ->assertSee('Reset by return for correction; not complete.')
            ->assertSee('previous submission is not treated as complete')
            ->assertSee('Submit for approval')
            ->assertDontSee('Approve and close');

        $this->assertSame(WorkOrderState::InProgress, $workOrder->fresh()->state);
    }

    public function test_role_appropriate_lifecycle_actions_remain_visible(): void
    {
        $open = $this->workOrder('WO-0001');
        $submitted = $this->workOrder('WO-0003');

        $this->actingAs($this->technician())
            ->get(route('work-orders.show', $open))
            ->assertOk()
            ->assertSee('Start work')
            ->assertSee('Issue spare part');

        $this->actingAs($this->viewer())
            ->get(route('work-orders.show', $open))
            ->assertOk()
            ->assertDontSee('Start work')
            ->assertDontSee('Issue spare part')
            ->assertSee('Only the assigned technician or the Chief Engineer can start this work order.');

        $this->actingAs($this->technician())
            ->get(route('work-orders.show', $submitted))
            ->assertOk()
            ->assertSee('awaiting Chief Engineer review')
            ->assertDontSee('Return to technician')
            ->assertDontSee('Approve and close');

        $this->actingAs($this->chief())
            ->get(route('work-orders.show', $submitted))
            ->assertOk()
            ->assertSee('Return to technician')
            ->assertSee('Return reason')
            ->assertSee('Approve and close');
    }

    public function test_strict_reorder_comparison_and_zero_stock_edges_are_presented_correctly(): void
    {
        $chief = $this->chief();

        $atThreshold = SpareItem::factory()->create([
            'code' => 'TST-SP-AT',
            'quantity_on_hand' => 5.00,
            'reorder_level' => 5.00,
            'is_active' => true,
        ]);

        $this->actingAs($chief)
            ->get(route('spares.show', $atThreshold))
            ->assertOk()
            ->assertSee('On hand is at or above the reorder level.')
            ->assertSee('OK')
            ->assertDontSee('On hand is strictly below the reorder level.');

        $outOfStock = SpareItem::factory()->create([
            'code' => 'TST-SP-ZERO',
            'quantity_on_hand' => 0.00,
            'reorder_level' => 2.00,
            'is_active' => true,
        ]);

        $this->actingAs($chief)
            ->get(route('spares.show', $outOfStock))
            ->assertOk()
            ->assertSee('Below reorder')
            ->assertSee('On hand is strictly below the reorder level.')
            ->assertSee('Zero stock is reported separately');

        $zeroBoth = SpareItem::factory()->create([
            'code' => 'TST-SP-EMPTY',
            'quantity_on_hand' => 0.00,
            'reorder_level' => 0.00,
            'is_active' => true,
        ]);

        $this->actingAs($chief)
            ->get(route('spares.show', $zeroBoth))
            ->assertOk()
            ->assertSee('both zero')
            ->assertSee('this item is not below reorder');
    }

    public function test_stock_movement_forms_keep_field_contracts_and_distinct_idempotency_keys(): void
    {
        $item = SpareItem::where('code', 'SP-001')->firstOrFail();

        $response = $this->actingAs($this->chief())->get(route('spares.show', $item));
        $response->assertOk()
            ->assertSee('Receive stock')
            ->assertSee('Apply adjustment')
            ->assertSee('name="quantity"', false)
            ->assertSee('name="quantity_delta"', false)
            ->assertSee('name="reason"', false)
            ->assertSee('Processing...')
            ->assertSee(route('spares.receipt', $item), false)
            ->assertSee(route('spares.adjustment', $item), false);

        preg_match_all('/name="idempotency_key" value="([^"]+)"/', $response->getContent(), $matches);
        $keys = $matches[1] ?? [];

        $this->assertCount(2, $keys);
        $this->assertNotSame($keys[0], $keys[1]);
        foreach ($keys as $key) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $key);
        }
    }

    public function test_work_order_issue_form_preserves_idempotency_and_field_contracts(): void
    {
        $workOrder = $this->workOrder('WO-0001');

        $response = $this->actingAs($this->technician())->get(route('work-orders.show', $workOrder));
        $response->assertOk()
            ->assertSee('Issue a spare part')
            ->assertSee('name="spare_item_id"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('name="reason"', false)
            ->assertSee(route('work-orders.spares.store', $workOrder), false);

        preg_match('/name="idempotency_key" value="([^"]+)"/', $response->getContent(), $match);
        $this->assertArrayHasKey(1, $match);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $match[1]);
    }

    public function test_create_forms_preserve_master_data_contracts_without_stock_editing(): void
    {
        $chief = $this->chief();

        $this->actingAs($chief)->get(route('work-orders.create'))
            ->assertOk()
            ->assertSee('New work order')
            ->assertSee('name="plan_id"', false)
            ->assertSee('name="asset_id"', false)
            ->assertSee('name="assigned_to"', false)
            ->assertSee('One active work order per plan');

        $this->actingAs($chief)->get(route('spares.create'))
            ->assertOk()
            ->assertSee('name="code"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="unit"', false)
            ->assertSee('name="reorder_level"', false)
            ->assertSee('name="is_active"', false)
            ->assertDontSee('name="quantity_on_hand"', false);
    }
}
