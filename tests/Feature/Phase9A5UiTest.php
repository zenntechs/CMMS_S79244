<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase9A5UiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_application_users_page_uses_design_system_and_remains_read_only(): void
    {
        $response = $this->actingAs($this->user('chief@cmms.test'))->get('/admin/users');

        $response->assertOk();
        $response->assertSee('Application users');
        $response->assertSee('Account register');
        $response->assertSee('Read-only directory of application accounts');
        $response->assertSee('Chief Engineer');
        $response->assertSee('Inactive');
        $response->assertSee('badge-success', false);
        $response->assertSee('badge-neutral', false);
        $response->assertDontSee('/admin/users/create', false);
        $response->assertDontSee('Edit account');
    }

    public function test_forbidden_page_uses_theme_aware_application_design(): void
    {
        $response = $this->actingAs($this->user('tech1@cmms.test'))->get('/audit');

        $response->assertForbidden();
        $response->assertSee('403 — Forbidden');
        $response->assertSee('Permission denied');
        $response->assertSee('Back to dashboard');
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee('cmms-theme', false);
        $response->assertSee('href="#error-content"', false);
        $response->assertSee('app-card', false);
        $response->assertDontSee('bg-slate-100', false);
    }
}
