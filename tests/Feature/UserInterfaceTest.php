<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserInterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_presents_maritime_branding_and_theme_control(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Shipyard CMMS');
        $response->assertSee('Computerized Maintenance Management System for vessel assets');
        $response->assertSee('Remember me');
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee('cmms-theme', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    public function test_authenticated_shell_presents_grouped_navigation_and_account_context(): void
    {
        $chief = User::where('email', 'chief@cmms.test')->firstOrFail();

        $response = $this->actingAs($chief)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Overview');
        $response->assertSee('Maintenance');
        $response->assertSee('Inventory');
        $response->assertSee('Monitoring');
        $response->assertSee('Administration');
        $response->assertSee('User accounts');
        $response->assertSee('Audit logs');
        $response->assertSee('Switch to dark theme');
        $response->assertSee('Sign out');
    }

    public function test_technician_navigation_excludes_audit_and_user_administration(): void
    {
        $technician = User::where('email', 'tech1@cmms.test')->firstOrFail();

        $response = $this->actingAs($technician)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Work orders');
        $response->assertDontSee('Audit logs');
        $response->assertDontSee('User accounts');
    }

    public function test_viewer_navigation_includes_audit_but_excludes_user_administration(): void
    {
        $viewer = User::where('email', 'viewer@cmms.test')->firstOrFail();

        $response = $this->actingAs($viewer)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Audit logs');
        $response->assertDontSee('User accounts');
    }
}
