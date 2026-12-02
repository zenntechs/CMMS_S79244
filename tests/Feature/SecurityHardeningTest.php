<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\SpareItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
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

    public function test_security_headers_are_present_on_authenticated_responses(): void
    {
        $response = $this->actingAs($this->chief())->get(route('dashboard'));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');
    }

    public function test_login_rate_limiting_is_enforced(): void
    {
        $email = 'ratelimit@cmms.test';

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => $email,
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login'), [
            'email' => $email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $errors = session('errors')?->get('email') ?? [];
        $this->assertTrue(collect($errors)->contains(fn (string $error): bool => str_contains($error, 'Too many login attempts')));

        RateLimiter::clear(Str::transliterate(Str::lower($email).'|127.0.0.1'));
    }

    public function test_csv_formula_injection_handles_leading_whitespace_and_control_characters(): void
    {
        $chief = $this->chief();

        $item = SpareItem::factory()->create([
            'code' => '   =BAD',
            'description' => "\t+SUM(1,2)\r\n",
            'unit' => 'piece',
            'quantity_on_hand' => 1,
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($chief)->get(route('reports.spares.export', [
            'search' => 'BAD',
        ]));

        $response->assertOk();
        $content = ltrim($response->streamedContent(), "\xEF\xBB\xBF");
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        $maliciousRow = collect($rows)->firstWhere(0, "'   =BAD");

        $this->assertNotNull($maliciousRow);
        $this->assertSame("'   =BAD", $maliciousRow[0]);
        $this->assertSame("'\t+SUM(1,2)\r\n", $maliciousRow[1]);
    }

    public function test_csv_formula_injection_covers_control_and_unicode_prefixes(): void
    {
        $chief = $this->chief();

        SpareItem::factory()->create([
            'code' => "\tTABPREFIX",
            'description' => "\u{00A0}=NBSP",
            'unit' => '  ordinary',
            'quantity_on_hand' => 1,
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        SpareItem::factory()->create([
            'code' => "\rCRPREFIX",
            'description' => "\nLFPREFIX",
            'unit' => 'piece',
            'quantity_on_hand' => 1,
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($chief)->get(route('reports.spares.export'));
        $response->assertOk();

        $rows = $this->parseCsv($response->streamedContent());

        $tabRow = collect($rows)->firstWhere(0, "'\tTABPREFIX");
        $this->assertNotNull($tabRow);
        $this->assertSame("'\u{00A0}=NBSP", $tabRow[1]);
        $this->assertSame('  ordinary', $tabRow[2]);

        $crRow = collect($rows)->first(fn (array $row): bool => str_contains((string) ($row[0] ?? ''), 'CRPREFIX'));

        $this->assertNotNull($crRow);
        $this->assertSame("'\rCRPREFIX", $crRow[0]);
        $this->assertSame("'\nLFPREFIX", $crRow[1]);
    }

    public function test_csrf_middleware_rejects_post_without_token(): void
    {
        $session = new Store('testing', new ArraySessionHandler(120));
        $session->start();

        $request = Request::create('/login', 'POST', [
            'email' => 'csrf@cmms.test',
            'password' => 'secret',
        ]);
        $request->setLaravelSession($session);

        $this->expectException(TokenMismatchException::class);

        $this->csrfMiddleware()->handle($request, fn () => response('ok'));
    }

    public function test_csrf_middleware_accepts_matching_token(): void
    {
        $session = new Store('testing', new ArraySessionHandler(120));
        $session->start();

        $request = Request::create('/login', 'POST', [
            '_token' => $session->token(),
            'email' => 'csrf@cmms.test',
            'password' => 'secret',
        ]);
        $request->setLaravelSession($session);

        $response = $this->csrfMiddleware()->handle($request, fn () => response('ok'));

        $this->assertSame(200, $response->getStatusCode());
    }

    private function csrfMiddleware(): PreventRequestForgery
    {
        return new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };
    }

    /**
     * @return list<array<int, string|null>>
     */
    private function parseCsv(string $content): array
    {
        $content = ltrim($content, "\xEF\xBB\xBF");
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || $row === false) {
                continue;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    public function test_audit_redacts_sensitive_nested_keys_with_common_variants(): void
    {
        $event = AuditEvent::create([
            'actor_id' => $this->chief()->id,
            'action' => 'test.variants',
            'entity_type' => 'test',
            'entity_id' => '00000000-0000-0000-0000-000000000000',
            'before' => [
                'Password' => 'secret-password',
                'rememberToken' => 'secret-token',
                'api-key' => 'secret-key',
                'session_id' => 'secret-session',
                'session' => ['id' => 'secret-nested-session', 'ip' => 'secret-nested-ip'],
                'meta' => ['api_token' => 'secret-meta-token', 'safe' => 'visible-value'],
            ],
            'after' => null,
            'reason' => null,
            'occurred_at' => now(),
        ]);

        $response = $this->actingAs($this->chief())->get(route('audit.show', $event));

        $response->assertOk();
        $response->assertSee('[redacted]');
        $response->assertSee('visible-value', false);
        $response->assertDontSee('secret-password', false);
        $response->assertDontSee('secret-token', false);
        $response->assertDontSee('secret-key', false);
        $response->assertDontSee('secret-session', false);
        $response->assertDontSee('secret-nested-session', false);
        $response->assertDontSee('secret-nested-ip', false);
        $response->assertDontSee('secret-meta-token', false);
    }
}
