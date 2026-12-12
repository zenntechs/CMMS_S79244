<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenancePlanActivationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_chief_engineer_can_activate_eligible_inactive_plan(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar()->create(['is_active' => false]);

        $response = $this->actingAs($chief)->post(route('plans.activate', $plan));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Plan activated.');
        $this->assertTrue($plan->fresh()->is_active);

        $events = AuditEvent::where('action', 'maintenance_plan.activated')
            ->where('entity_id', $plan->id)
            ->get();

        $this->assertCount(1, $events);
        $this->assertSame(1, AuditEvent::count());

        $event = $events->first();
        $this->assertSame($chief->id, $event->actor_id);
        $this->assertSame('maintenance_plan', $event->entity_type);
        $this->assertSame($plan->id, $event->entity_id);
        $this->assertSame(['is_active' => false], $event->before);
        $this->assertSame(['is_active' => true], $event->after);
        $this->assertNull($event->reason);
    }

    public function test_chief_engineer_can_deactivate_eligible_active_plan(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar()->active()->create();

        $response = $this->actingAs($chief)->delete(route('plans.deactivate', $plan));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Plan deactivated.');
        $this->assertFalse($plan->fresh()->is_active);

        $events = AuditEvent::where('action', 'maintenance_plan.deactivated')
            ->where('entity_id', $plan->id)
            ->get();

        $this->assertCount(1, $events);
        $this->assertSame(1, AuditEvent::count());

        $event = $events->first();
        $this->assertSame($chief->id, $event->actor_id);
        $this->assertSame('maintenance_plan', $event->entity_type);
        $this->assertSame($plan->id, $event->entity_id);
        $this->assertSame(['is_active' => true], $event->before);
        $this->assertSame(['is_active' => false], $event->after);
        $this->assertNull($event->reason);
    }

    public function test_technician_and_viewer_cannot_change_plan_activation_state(): void
    {
        $actors = [
            User::factory()->technician()->create(),
            User::factory()->viewer()->create(),
        ];

        foreach ($actors as $actor) {
            $inactive = MaintenancePlan::factory()->calendar()->create(['is_active' => false]);
            $active = MaintenancePlan::factory()->calendar()->active()->create();

            $this->actingAs($actor)
                ->post(route('plans.activate', $inactive))
                ->assertForbidden();

            $this->actingAs($actor)
                ->delete(route('plans.deactivate', $active))
                ->assertForbidden();

            $this->assertFalse($inactive->fresh()->is_active);
            $this->assertTrue($active->fresh()->is_active);
        }

        $this->assertSame(0, AuditEvent::count());
    }

    public function test_activation_prerequisites_are_enforced(): void
    {
        $chief = User::factory()->chiefEngineer()->create();

        $plans = [
            MaintenancePlan::factory()->calendar()->create(['last_completion_date' => null]),
            MaintenancePlan::factory()->hours()->create(['last_completion_hours' => null]),
            MaintenancePlan::factory()->dual()->create(['last_completion_date' => null]),
        ];

        foreach ($plans as $plan) {
            $this->actingAs($chief)
                ->post(route('plans.activate', $plan))
                ->assertRedirect()
                ->assertSessionHasErrors('activation');

            $this->assertFalse($plan->fresh()->is_active);
        }

        $this->assertSame(0, AuditEvent::count());
    }

    public function test_activation_does_not_create_work_orders_or_change_baselines(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->dual()->create([
            'is_active' => false,
            'last_completion_date' => '2026-11-01',
            'last_completion_hours' => '1200.00',
        ]);

        $baselines = [
            'last_completion_date' => '2026-11-01',
            'last_completion_hours' => '1200.00',
            'interval_days' => $plan->interval_days,
            'interval_hours' => $plan->interval_hours,
        ];

        $this->actingAs($chief)
            ->post(route('plans.activate', $plan))
            ->assertRedirect();

        $fresh = $plan->fresh();

        $this->assertTrue($fresh->is_active);
        $this->assertSame(0, WorkOrder::count());
        $this->assertSame('2026-11-01', $fresh->last_completion_date?->toDateString());
        $this->assertSame('1200.00', $fresh->last_completion_hours);
        $this->assertSame($baselines['interval_days'], $fresh->interval_days);
        $this->assertSame($baselines['interval_hours'], $fresh->interval_hours);
    }

    public function test_repeated_activation_and_deactivation_keep_the_plan_state_consistent(): void
    {
        $chief = User::factory()->chiefEngineer()->create();
        $plan = MaintenancePlan::factory()->calendar()->create(['is_active' => false]);

        $this->actingAs($chief)->post(route('plans.activate', $plan))->assertRedirect();
        $this->actingAs($chief)->post(route('plans.activate', $plan))->assertRedirect();
        $this->assertTrue($plan->fresh()->is_active);

        $this->actingAs($chief)->delete(route('plans.deactivate', $plan))->assertRedirect();
        $this->actingAs($chief)->delete(route('plans.deactivate', $plan))->assertRedirect();
        $this->assertFalse($plan->fresh()->is_active);
    }
}
