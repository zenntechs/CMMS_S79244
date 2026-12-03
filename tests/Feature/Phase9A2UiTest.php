<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase9A2UiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-03 09:00:00', 'Asia/Kuala_Lumpur'));
    }

    private function chief(): User
    {
        return User::where('email', 'chief@cmms.test')->firstOrFail();
    }

    public function test_dashboard_presents_real_operational_totals_and_distributions(): void
    {
        $response = $this->actingAs($this->chief())->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Operational dashboard');
        $response->assertSee('Active vessel');
        $response->assertSee('Maintenance due status');
        $response->assertSee('Work-order lifecycle');
        $response->assertSee('Operational shortcuts');
        $response->assertSee('Maintenance requiring attention');
        $response->assertSee('Low-stock inventory');
        $response->assertSee('below reorder');
    }

    public function test_dashboard_role_shortcuts_follow_existing_permissions(): void
    {
        $technician = User::where('email', 'tech1@cmms.test')->firstOrFail();

        $response = $this->actingAs($technician)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('My work orders');
        $response->assertSee('Work orders assigned to you');
        $response->assertDontSee('New work order');
        $response->assertDontSee('New spare item');
    }

    public function test_vessel_profile_presents_recorded_particulars_and_subsystem_groups(): void
    {
        $response = $this->actingAs($this->chief())->get(route('vessel.show'));

        $response->assertOk();
        $response->assertSee('Vessel profile');
        $response->assertSee('Technical particulars');
        $response->assertSee('Engineering systems');
        $response->assertSee('Propulsion');
        $response->assertSee('Port main engine');
        $response->assertSee('Critical');
    }

    public function test_asset_registry_presents_badges_and_a_no_results_state(): void
    {
        $response = $this->actingAs($this->chief())->get(route('assets.index'));

        $response->assertOk();
        $response->assertSee('Asset registry');
        $response->assertSee('Port main engine');
        $response->assertSee('Propulsion');
        $response->assertSee('In service');
        $response->assertSee('Critical');

        $this->actingAs($this->chief())
            ->get(route('assets.index', ['search' => 'no-such-asset-code']))
            ->assertOk()
            ->assertSee('No assets match the selected filters.')
            ->assertSee('Clear filters');
    }

    public function test_asset_detail_groups_meter_history_and_maintenance_plans(): void
    {
        $asset = Asset::where('code', 'A01')->firstOrFail();

        $response = $this->actingAs($this->chief())->get(route('assets.show', $asset));

        $response->assertOk();
        $response->assertSee('Asset particulars');
        $response->assertSee('Meter snapshot');
        $response->assertSee('Running-hour readings');
        $response->assertSee('Maintenance plans');
        $response->assertSee('1,265.50');
        $response->assertSee('Record a reading');
    }

    public function test_plan_pages_explain_dual_trigger_and_show_presentation_progress(): void
    {
        $dualPlan = MaintenancePlan::where('code', 'P07')->firstOrFail();

        $this->actingAs($this->chief())
            ->get(route('plans.index'))
            ->assertOk()
            ->assertSee('Dual (OR)')
            ->assertSee('Either trigger')
            ->assertSee('Next threshold');

        $this->actingAs($this->chief())
            ->get(route('plans.show', $dualPlan))
            ->assertOk()
            ->assertSee('Dual-trigger rule')
            ->assertSee('Last approved baseline')
            ->assertSee('Next maintenance threshold')
            ->assertSee('Maintenance interval')
            ->assertSee('days overdue')
            ->assertSee('h remaining');
    }

    public function test_meter_readings_interface_shows_history_and_cumulative_guidance(): void
    {
        $asset = Asset::where('code', 'A01')->firstOrFail();
        $technician = User::where('email', 'tech1@cmms.test')->firstOrFail();

        $response = $this->actingAs($technician)->get(route('assets.readings.index', $asset));

        $response->assertOk();
        $response->assertSee('Cumulative readings.');
        $response->assertSee('Reading history');
        $response->assertSee('Record a reading');
        $response->assertSee('1,265.50');
        $response->assertSee('1,180.00');
        $response->assertSee('Earliest plotted reading');
    }

    public function test_asset_and_plan_forms_keep_existing_field_contracts(): void
    {
        $this->actingAs($this->chief())
            ->get(route('assets.create'))
            ->assertOk()
            ->assertSee('name="vessel_id"', false)
            ->assertSee('name="has_hour_meter"', false)
            ->assertSee('name="service_status"', false);

        $this->actingAs($this->chief())
            ->get(route('plans.create'))
            ->assertOk()
            ->assertSee('name="asset_id"', false)
            ->assertSee('name="trigger_type"', false)
            ->assertSee('name="interval_days"', false)
            ->assertSee('name="interval_hours"', false)
            ->assertSee('name="last_completion_date"', false)
            ->assertSee('name="last_completion_hours"', false)
            ->assertSee('name="source_label"', false)
            ->assertSee('Dual uses both');
    }
}
