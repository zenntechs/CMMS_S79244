<?php

namespace Tests\Feature;

use App\Enums\WorkOrderState;
use App\Models\AuditEvent;
use App\Models\SpareItem;
use App\Models\SpareMovement;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockMovementIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00', 'Asia/Kuala_Lumpur'));
    }

    private function chief(): User
    {
        return User::where('email', 'chief@cmms.test')->firstOrFail();
    }

    private function tech1(): User
    {
        return User::where('email', 'tech1@cmms.test')->firstOrFail();
    }

    private function tech2(): User
    {
        return User::where('email', 'tech2@cmms.test')->firstOrFail();
    }

    private function item(string $code): SpareItem
    {
        return SpareItem::where('code', $code)->firstOrFail();
    }

    private function workOrder(string $reference): WorkOrder
    {
        return WorkOrder::where('reference', $reference)->firstOrFail();
    }

    private function key(): string
    {
        return (string) Str::uuid();
    }

    private function requestCount(): int
    {
        return DB::table('stock_movement_requests')->count();
    }

    public function test_receipt_replay_with_same_key_and_payload_creates_one_movement(): void
    {
        $item = $this->item('SP-001');
        $chief = $this->chief();
        $key = $this->key();
        $payload = ['quantity' => '2.50', 'reason' => 'Opening receipt', 'idempotency_key' => $key];

        $this->actingAs($chief)
            ->post(route('spares.receipt', $item), $payload)
            ->assertRedirect(route('spares.show', $item))
            ->assertSessionHas('status', 'Stock received.');

        $this->actingAs($chief)
            ->post(route('spares.receipt', $item), $payload)
            ->assertRedirect(route('spares.show', $item))
            ->assertSessionHas('status', 'This stock receipt was already processed.');

        $item->refresh();
        $this->assertSame('12.50', (string) $item->quantity_on_hand);
        $this->assertSame(1, SpareMovement::where('spare_item_id', $item->id)->where('movement_type', 'receipt')->count());
        $this->assertSame(1, AuditEvent::where('action', 'spare.received')->where('entity_id', $item->id)->count());
        $this->assertSame(1, $this->requestCount());
    }

    public function test_adjustment_replay_keeps_single_balance_change(): void
    {
        $item = $this->item('SP-004');
        $chief = $this->chief();
        $key = $this->key();
        $payload = ['quantity_delta' => '-1.00', 'reason' => 'Damaged stock removed', 'idempotency_key' => $key];

        $movementsBefore = SpareMovement::where('spare_item_id', $item->id)->where('movement_type', 'adjustment')->count();
        $auditsBefore = AuditEvent::where('action', 'spare.adjusted')->where('entity_id', $item->id)->count();

        $this->actingAs($chief)->post(route('spares.adjustment', $item), $payload)->assertRedirect();
        $this->actingAs($chief)
            ->post(route('spares.adjustment', $item), $payload)
            ->assertRedirect()
            ->assertSessionHas('status', 'This stock adjustment was already processed.');

        $item->refresh();
        $this->assertSame('2.00', (string) $item->quantity_on_hand);
        $this->assertSame($movementsBefore + 1, SpareMovement::where('spare_item_id', $item->id)->where('movement_type', 'adjustment')->count());
        $this->assertSame($auditsBefore + 1, AuditEvent::where('action', 'spare.adjusted')->where('entity_id', $item->id)->count());
    }

    public function test_issue_replay_keeps_single_deduction(): void
    {
        $item = $this->item('SP-002');
        $workOrder = $this->workOrder('WO-0002');
        $tech2 = $this->tech2();
        $key = $this->key();
        $payload = [
            'spare_item_id' => $item->id,
            'quantity' => '2.00',
            'reason' => 'Issued during repair',
            'idempotency_key' => $key,
        ];

        $movementsBefore = SpareMovement::where('spare_item_id', $item->id)
            ->where('work_order_id', $workOrder->id)
            ->where('movement_type', 'issue')->count();
        $auditsBefore = AuditEvent::where('action', 'spare.issued')->where('entity_id', $workOrder->id)->count();

        $this->actingAs($tech2)->post(route('work-orders.spares.store', $workOrder), $payload)->assertRedirect();
        $this->actingAs($tech2)
            ->post(route('work-orders.spares.store', $workOrder), $payload)
            ->assertRedirect()
            ->assertSessionHas('status', 'This spare issue was already processed.');

        $item->refresh();
        $this->assertSame('5.00', (string) $item->quantity_on_hand);
        $this->assertSame($movementsBefore + 1, SpareMovement::where('spare_item_id', $item->id)->where('work_order_id', $workOrder->id)->where('movement_type', 'issue')->count());
        $this->assertSame($auditsBefore + 1, AuditEvent::where('action', 'spare.issued')->where('entity_id', $workOrder->id)->count());
    }

    public function test_same_key_with_different_payload_is_rejected_without_mutation(): void
    {
        $item = $this->item('SP-001');
        $chief = $this->chief();
        $key = $this->key();

        $this->actingAs($chief)->post(route('spares.receipt', $item), [
            'quantity' => '1.00',
            'idempotency_key' => $key,
        ])->assertRedirect();

        $movements = SpareMovement::count();
        $audits = AuditEvent::count();

        $this->actingAs($chief)->post(route('spares.receipt', $item), [
            'quantity' => '2.00',
            'idempotency_key' => $key,
        ])->assertSessionHasErrors('idempotency_key');

        $this->assertSame('11.00', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame($movements, SpareMovement::count());
        $this->assertSame($audits, AuditEvent::count());
        $this->assertSame(1, $this->requestCount());
    }

    public function test_different_keys_with_identical_payload_create_separate_movements(): void
    {
        $item = $this->item('SP-001');
        $chief = $this->chief();

        foreach ([$this->key(), $this->key()] as $key) {
            $this->actingAs($chief)->post(route('spares.receipt', $item), [
                'quantity' => '1.00',
                'idempotency_key' => $key,
            ])->assertRedirect()->assertSessionHas('status', 'Stock received.');
        }

        $this->assertSame('12.00', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(2, SpareMovement::where('spare_item_id', $item->id)->where('movement_type', 'receipt')->count());
        $this->assertSame(2, $this->requestCount());
    }

    public function test_replay_returns_original_result_after_stock_has_changed(): void
    {
        $item = $this->item('SP-006'); // 1.00
        $chief = $this->chief();
        $key = $this->key();
        $payload = ['quantity' => '0.60', 'idempotency_key' => $key];

        $this->actingAs($chief)->post(route('spares.receipt', $item), $payload)->assertRedirect();
        $this->assertSame('1.60', (string) $item->refresh()->quantity_on_hand);

        // An unrelated operation changes the balance before the replay arrives.
        $this->actingAs($chief)->post(route('spares.adjustment', $item), [
            'quantity_delta' => '-1.10',
            'reason' => 'Unrelated correction',
            'idempotency_key' => $this->key(),
        ])->assertRedirect();
        $this->assertSame('0.50', (string) $item->refresh()->quantity_on_hand);

        $this->actingAs($chief)
            ->post(route('spares.receipt', $item), $payload)
            ->assertRedirect()
            ->assertSessionHas('status', 'This stock receipt was already processed.');

        $this->assertSame('0.50', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(1, SpareMovement::where('spare_item_id', $item->id)->where('movement_type', 'receipt')->count());
    }

    public function test_failed_operation_rolls_back_idempotency_claim(): void
    {
        $item = $this->item('SP-006'); // 1.00
        $workOrder = $this->workOrder('WO-0002');
        $chief = $this->chief();
        $key = $this->key();

        $this->actingAs($chief)->post(route('work-orders.spares.store', $workOrder), [
            'spare_item_id' => $item->id,
            'quantity' => '2.00',
            'idempotency_key' => $key,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame('1.00', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(0, $this->requestCount());
        $this->assertFalse(DB::table('stock_movement_requests')->where('idempotency_key', $key)->exists());

        // The same key may be retried once the request itself is valid.
        $this->actingAs($chief)->post(route('work-orders.spares.store', $workOrder), [
            'spare_item_id' => $item->id,
            'quantity' => '1.00',
            'idempotency_key' => $key,
        ])->assertRedirect();

        $this->assertSame('0.00', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(1, $this->requestCount());
    }

    public function test_missing_or_malformed_key_is_rejected(): void
    {
        $item = $this->item('SP-001');
        $chief = $this->chief();

        $this->actingAs($chief)->post(route('spares.receipt', $item), [
            'quantity' => '1.00',
        ])->assertSessionHasErrors('idempotency_key');

        $this->actingAs($chief)->post(route('spares.receipt', $item), [
            'quantity' => '1.00',
            'idempotency_key' => 'not-a-uuid',
        ])->assertSessionHasErrors('idempotency_key');

        $this->assertSame('10.00', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(0, $this->requestCount());
    }

    public function test_quantity_normalisation_treats_equivalent_decimals_as_same_payload(): void
    {
        $item = $this->item('SP-001');
        $chief = $this->chief();
        $key = $this->key();

        $this->actingAs($chief)->post(route('spares.receipt', $item), [
            'quantity' => '1.5',
            'idempotency_key' => $key,
        ])->assertRedirect();

        $this->actingAs($chief)
            ->post(route('spares.receipt', $item), [
                'quantity' => '1.50',
                'idempotency_key' => $key,
            ])
            ->assertSessionHas('status', 'This stock receipt was already processed.');

        $this->assertSame('11.50', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(1, $this->requestCount());
    }

    public function test_key_is_scoped_to_the_actor_and_cannot_leak_another_users_result(): void
    {
        $item = $this->item('SP-001');
        $chief = $this->chief();
        $tech2 = $this->tech2();
        $workOrder = $this->workOrder('WO-0002');
        $key = $this->key();

        $receiptsBefore = SpareMovement::where('spare_item_id', $item->id)->where('movement_type', 'receipt')->count();
        $issuesBefore = SpareMovement::where('spare_item_id', $item->id)->where('work_order_id', $workOrder->id)->where('movement_type', 'issue')->count();

        $this->actingAs($chief)->post(route('spares.receipt', $item), [
            'quantity' => '1.00',
            'idempotency_key' => $key,
        ])->assertRedirect();

        // A technician cannot receive stock at all; the key discloses nothing.
        $this->actingAs($tech2)->post(route('spares.receipt', $item), [
            'quantity' => '1.00',
            'idempotency_key' => $key,
        ])->assertForbidden();

        // The same key by another actor starts an independent issue, not a replay.
        $this->actingAs($tech2)
            ->post(route('work-orders.spares.store', $workOrder), [
                'spare_item_id' => $item->id,
                'quantity' => '1.00',
                'idempotency_key' => $key,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Spare part issued to work order.');

        $this->assertSame('10.00', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(2, $this->requestCount());
        $this->assertSame($receiptsBefore + 1, SpareMovement::where('spare_item_id', $item->id)->where('movement_type', 'receipt')->count());
        $this->assertSame($issuesBefore + 1, SpareMovement::where('spare_item_id', $item->id)->where('work_order_id', $workOrder->id)->where('movement_type', 'issue')->count());
    }

    public function test_replay_does_not_bypass_inactive_item_restriction(): void
    {
        $item = $this->item('SP-001');
        $chief = $this->chief();
        $key = $this->key();
        $payload = ['quantity' => '1.00', 'idempotency_key' => $key];

        $this->actingAs($chief)->post(route('spares.receipt', $item), $payload)->assertRedirect();
        $item->update(['is_active' => false]);

        $this->actingAs($chief)
            ->post(route('spares.receipt', $item), $payload)
            ->assertSessionHasErrors('spare_item_id');

        $this->assertSame('11.00', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(1, SpareMovement::where('spare_item_id', $item->id)->where('movement_type', 'receipt')->count());
    }

    public function test_replay_does_not_bypass_closed_work_order_restriction(): void
    {
        $item = $this->item('SP-001');
        $workOrder = $this->workOrder('WO-0003'); // submitted, assigned to tech1
        $tech1 = $this->tech1();
        $chief = $this->chief();
        $key = $this->key();
        $payload = [
            'spare_item_id' => $item->id,
            'quantity' => '1.00',
            'idempotency_key' => $key,
        ];

        $this->actingAs($tech1)->post(route('work-orders.spares.store', $workOrder), $payload)->assertRedirect();
        $this->assertSame('9.00', (string) $item->refresh()->quantity_on_hand);

        $this->actingAs($chief)->post(route('work-orders.close', $workOrder))->assertRedirect();
        $this->assertSame(WorkOrderState::Closed, $workOrder->refresh()->state);

        $this->actingAs($tech1)
            ->post(route('work-orders.spares.store', $workOrder), $payload)
            ->assertForbidden();

        $this->assertSame('9.00', (string) $item->refresh()->quantity_on_hand);
        $this->assertSame(1, SpareMovement::where('work_order_id', $workOrder->id)->count());
    }
}
