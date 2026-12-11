<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase9A4UiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00', 'Asia/Kuala_Lumpur'));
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

    public function test_report_navigation_lists_all_four_reports_and_export_scope(): void
    {
        $response = $this->actingAs($this->chief())->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Maintenance due report');
        $response->assertSee('Work-order report');
        $response->assertSee('Spare-parts inventory report');
        $response->assertSee('Spare-parts movement report');
        $response->assertSee(route('reports.maintenance'), false);
        $response->assertSee(route('reports.work-orders'), false);
        $response->assertSee(route('reports.spares'), false);
        $response->assertSee(route('reports.movements'), false);
        $response->assertSee('not only the page currently displayed');
    }

    public function test_report_filters_and_export_links_preserve_query_parameters(): void
    {
        $maintenance = $this->actingAs($this->chief())->get(route('reports.maintenance', ['status' => 'overdue']));
        $maintenance->assertOk();
        $maintenance->assertSee('name="status"', false);
        $maintenance->assertSee('name="due_from"', false);
        $maintenance->assertSee(route('reports.maintenance.export', ['status' => 'overdue']), false);

        $workOrders = $this->actingAs($this->chief())->get(route('reports.work-orders', ['state' => 'submitted']));
        $workOrders->assertOk();
        $workOrders->assertSee('name="state"', false);
        $workOrders->assertSee('name="date_from"', false);
        $workOrders->assertSee(route('reports.work-orders.export', ['state' => 'submitted']), false);

        $spares = $this->actingAs($this->chief())->get(route('reports.spares', ['status' => 'low']));
        $spares->assertOk();
        $spares->assertSee('name="search"', false);
        $spares->assertSee(route('reports.spares.export', ['status' => 'low']), false);

        $movements = $this->actingAs($this->chief())->get(route('reports.movements', ['movement_type' => 'issue']));
        $movements->assertOk();
        $movements->assertSee('name="movement_type"', false);
        $movements->assertSee(route('reports.movements.export', ['movement_type' => 'issue']), false);
    }

    public function test_report_views_use_existing_state_and_status_components(): void
    {
        $workOrders = $this->actingAs($this->chief())->get(route('reports.work-orders'));
        $workOrders->assertOk();
        $workOrders->assertSee('badge-dot', false);
        $workOrders->assertSee('Submitted');

        $maintenance = $this->actingAs($this->chief())->get(route('reports.maintenance'));
        $maintenance->assertOk();
        $maintenance->assertSee('Critical');
        $maintenance->assertSee('Due status');

        $movements = $this->actingAs($this->chief())->get(route('reports.movements'));
        $movements->assertOk();
        $movements->assertSee('Receipt');
        $movements->assertSee('Issue');
    }

    public function test_technician_report_scope_is_preserved_and_assignment_filter_is_hidden(): void
    {
        $response = $this->actingAs($this->technician())->get(route('reports.work-orders'));

        $response->assertOk();
        $response->assertSee('Technicians only see work orders assigned to them.');
        $response->assertDontSee('name="assigned_to"', false);

        foreach ($response->viewData('workOrders') as $workOrder) {
            $this->assertSame($this->technician()->id, $workOrder->assigned_to);
        }

        $movements = $this->actingAs($this->technician())->get(route('reports.movements'));
        $movements->assertOk();
        $movements->assertSee('Technicians only see movements linked to work orders assigned to them.');
        $movements->assertDontSee('name="actor_id"', false);
    }

    public function test_spare_inventory_report_keeps_strict_reorder_rule_and_zero_stock_note(): void
    {
        $equality = SpareItem::factory()->create([
            'code' => 'TST-EQUAL',
            'quantity_on_hand' => '5.00',
            'reorder_level' => '5.00',
        ]);
        $zeroZero = SpareItem::factory()->create([
            'code' => 'TST-ZERO',
            'quantity_on_hand' => '0.00',
            'reorder_level' => '0.00',
        ]);

        $equalityResponse = $this->actingAs($this->chief())->get(route('reports.spares', ['search' => $equality->code]));
        $equalityResponse->assertOk();
        $equalityResponse->assertSee($equality->code);
        $equalityResponse->assertSee('OK');
        $equalityResponse->assertSeeInOrder([$equality->code, 'data-stock-status="ok"'], false);
        $equalityResponse->assertDontSee('data-stock-status="below"', false);

        $zeroResponse = $this->actingAs($this->chief())->get(route('reports.spares', ['search' => $zeroZero->code]));
        $zeroResponse->assertOk();
        $zeroResponse->assertSee($zeroZero->code);
        $zeroResponse->assertSee('OK');
        $zeroResponse->assertSee('Zero stock');
        $zeroResponse->assertSeeInOrder([$zeroZero->code, 'data-stock-status="ok"'], false);
        $zeroResponse->assertDontSee('data-stock-status="below"', false);

        $this->assertSame('10.00', (string) SpareItem::where('code', 'SP-001')->value('quantity_on_hand'));
    }

    public function test_spare_movement_report_shows_signed_quantities_and_recorded_balance(): void
    {
        $item = SpareItem::factory()->create(['code' => 'TST-MOVE']);
        $actor = $this->chief();
        $plan = MaintenancePlan::factory()->create();
        $workOrder = WorkOrder::factory()->create([
            'plan_id' => $plan->id,
            'assigned_to' => $this->technician()->id,
            'created_by' => $actor->id,
        ]);

        SpareMovement::factory()->create([
            'spare_item_id' => $item->id,
            'movement_type' => MovementType::Receipt,
            'quantity_delta' => '7.25',
            'balance_after' => '7.25',
            'actor_id' => $actor->id,
            'occurred_at' => '2026-11-24 10:00:00',
        ]);
        SpareMovement::factory()->create([
            'spare_item_id' => $item->id,
            'work_order_id' => $workOrder->id,
            'movement_type' => MovementType::Issue,
            'quantity_delta' => '-3.50',
            'balance_after' => '3.75',
            'actor_id' => $actor->id,
            'occurred_at' => '2026-11-24 11:00:00',
        ]);

        $response = $this->actingAs($this->chief())->get(route('reports.movements', ['spare_item_id' => $item->id]));

        $response->assertOk();
        $response->assertSee('+7.25');
        $response->assertSee('-3.50');
        $response->assertSee('7.25');
        $response->assertSee('3.75');
        $response->assertSee('Receipt');
        $response->assertSee('Issue');
    }

    public function test_audit_detail_renders_structured_before_and_after_values(): void
    {
        $longValue = str_repeat('A', 120);

        $event = AuditEvent::create([
            'actor_id' => $this->chief()->id,
            'action' => 'custom.event_v2',
            'entity_type' => 'test',
            'entity_id' => '00000000-0000-0000-0000-000000000000',
            'before' => [
                'state' => 'submitted',
                'meta' => ['attempt' => 2, 'ok' => true],
                'cleared' => null,
                'long' => $longValue,
            ],
            'after' => ['state' => 'closed'],
            'reason' => null,
            'occurred_at' => now(),
        ]);

        $response = $this->actingAs($this->chief())->get(route('audit.show', $event));

        $response->assertOk();
        $response->assertSee('custom.event_v2');
        $response->assertSee('Recorded before and after');
        $response->assertSee('state');
        $response->assertSee('submitted');
        $response->assertSee('meta');
        $response->assertSee('attempt');
        $response->assertSee('true');
        $response->assertSee('null');
        $response->assertSee($longValue);
        $response->assertSee('closed');
    }

    public function test_audit_detail_preserves_recursive_redaction_of_nested_sensitive_values(): void
    {
        $event = AuditEvent::create([
            'actor_id' => $this->chief()->id,
            'action' => 'test.nested',
            'entity_type' => 'test',
            'entity_id' => '00000000-0000-0000-0000-000000000000',
            'before' => [
                'session' => ['id' => 'nested-session-secret', 'ip' => 'nested-ip-secret'],
                'meta' => ['api_token' => 'nested-token-secret', 'safe' => 'visible-safe-value'],
            ],
            'after' => ['password_confirmation' => 'confirmation-secret'],
            'reason' => null,
            'occurred_at' => now(),
        ]);

        $response = $this->actingAs($this->chief())->get(route('audit.show', $event));

        $response->assertOk();
        $response->assertSee('[redacted]');
        $response->assertSee('visible-safe-value');
        $response->assertDontSee('nested-session-secret', false);
        $response->assertDontSee('nested-ip-secret', false);
        $response->assertDontSee('nested-token-secret', false);
        $response->assertDontSee('confirmation-secret', false);
    }

    public function test_audit_detail_escapes_untrusted_text_and_payload_values(): void
    {
        $event = AuditEvent::create([
            'actor_id' => $this->chief()->id,
            'action' => 'test.escape',
            'entity_type' => 'test',
            'entity_id' => '00000000-0000-0000-0000-000000000000',
            'before' => ['note' => '<img src=x onerror=alert(1)>'],
            'after' => null,
            'reason' => '<script>alert(1)</script>',
            'occurred_at' => now(),
        ]);

        $response = $this->actingAs($this->chief())->get(route('audit.show', $event));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_audit_authorization_and_empty_states_are_preserved(): void
    {
        $this->actingAs($this->technician())->get(route('audit.index'))->assertForbidden();
        $this->actingAs($this->viewer())->get(route('audit.index'))->assertOk();

        $emptyReport = $this->actingAs($this->chief())->get(route('reports.spares', ['search' => 'ZZZ-NO-MATCH']));
        $emptyReport->assertOk();
        $emptyReport->assertSee('No spare items match the selected filters.');

        $emptyAudit = $this->actingAs($this->chief())->get(route('audit.index', ['action' => 'no.such.action']));
        $emptyAudit->assertOk();
        $emptyAudit->assertSee('No audit events match the selected filters.');
    }

    public function test_report_filters_persist_in_pagination_links(): void
    {
        $plan = MaintenancePlan::firstOrFail();

        WorkOrder::factory()->closed()->count(25)->create([
            'plan_id' => $plan->id,
            'assigned_to' => $this->technician()->id,
            'created_by' => $this->chief()->id,
        ]);

        $response = $this->actingAs($this->chief())->get(route('reports.work-orders', ['state' => 'closed']));

        $response->assertOk();
        $response->assertSee('state=closed&amp;page=2', false);
    }

    public function test_report_and_audit_views_are_read_only(): void
    {
        $workOrderCount = WorkOrder::count();
        $movementCount = SpareMovement::count();
        $auditCount = AuditEvent::count();

        $this->actingAs($this->chief())->get(route('reports.index'))->assertOk();
        $this->actingAs($this->chief())->get(route('reports.maintenance'))->assertOk();
        $this->actingAs($this->chief())->get(route('reports.work-orders'))->assertOk();
        $this->actingAs($this->chief())->get(route('reports.spares'))->assertOk();
        $this->actingAs($this->chief())->get(route('reports.movements'))->assertOk();
        $this->actingAs($this->chief())->get(route('audit.index'))->assertOk();
        $this->actingAs($this->chief())->get(route('audit.show', AuditEvent::firstOrFail()))->assertOk();

        $this->assertSame($workOrderCount, WorkOrder::count());
        $this->assertSame($movementCount, SpareMovement::count());
        $this->assertSame($auditCount, AuditEvent::count());
    }
}
