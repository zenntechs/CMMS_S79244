<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            @unlink($file);
        }

        $this->temporaryFiles = [];

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $passwords
     */
    private function credentialsFile(array $passwords): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cmms-demo-');
        $this->assertNotFalse($path);

        $lines = [];
        foreach ($passwords as $email => $password) {
            $lines[] = $email."\t".$password;
        }

        file_put_contents($path, implode("\n", $lines)."\n");
        chmod($path, 0600);
        $this->temporaryFiles[] = $path;

        return $path;
    }

    /**
     * @return array<string, string>
     */
    private function validPasswords(): array
    {
        return [
            'chief@cmms.test' => 'Chief-'.bin2hex(random_bytes(10)),
            'tech1@cmms.test' => 'Tech1-'.bin2hex(random_bytes(10)),
            'tech2@cmms.test' => 'Tech2-'.bin2hex(random_bytes(10)),
            'viewer@cmms.test' => 'Viewer-'.bin2hex(random_bytes(10)),
            'inactive@cmms.test' => 'Inactive-'.bin2hex(random_bytes(10)),
        ];
    }

    public function test_seeded_accounts_cover_every_role_and_an_inactive_user(): void
    {
        $passwords = $this->validPasswords();
        config(['cmms.demo_passwords_file' => $this->credentialsFile($passwords)]);

        $this->seed(UserSeeder::class);

        $this->assertSame(5, User::count());
        $this->assertSame(1, User::where('role', UserRole::ChiefEngineer)->count());
        $this->assertSame(2, User::where('role', UserRole::Technician)->count());
        $this->assertSame(2, User::where('role', UserRole::Viewer)->count());
        $this->assertSame(1, User::where('is_active', false)->count());

        $this->assertDatabaseHas('users', [
            'email' => 'chief@cmms.test',
            'role' => UserRole::ChiefEngineer->value,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'inactive@cmms.test',
            'is_active' => false,
        ]);

        foreach ($passwords as $email => $password) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertTrue(Hash::check($password, $user->password), "Password mismatch for {$email}");
        }

        $this->assertSame(5, User::distinct()->count('password'));
    }

    public function test_seeder_rejects_a_missing_credentials_file(): void
    {
        config([
            'cmms.demo_passwords_file' => '/nonexistent/cmms-demo-credentials.txt',
            'cmms.allow_legacy_seed_password' => false,
        ]);

        try {
            $this->seed(UserSeeder::class);
            $this->fail('Expected a RuntimeException for a missing credentials file.');
        } catch (\RuntimeException) {
            $this->assertSame(0, User::count());
        }
    }

    public function test_seeder_rejects_incomplete_credentials(): void
    {
        $passwords = $this->validPasswords();
        unset($passwords['viewer@cmms.test']);
        config(['cmms.demo_passwords_file' => $this->credentialsFile($passwords)]);

        $this->expectException(\RuntimeException::class);
        $this->seed(UserSeeder::class);
    }

    public function test_seeder_rejects_duplicate_account_entries(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cmms-demo-');
        $this->assertNotFalse($path);
        file_put_contents($path, "chief@cmms.test\t".bin2hex(random_bytes(12))."\nchief@cmms.test\t".bin2hex(random_bytes(12))."\n");
        $this->temporaryFiles[] = $path;

        config(['cmms.demo_passwords_file' => $path]);

        $this->expectException(\RuntimeException::class);
        $this->seed(UserSeeder::class);
    }

    public function test_seeder_rejects_shared_passwords(): void
    {
        $shared = 'Shared-'.bin2hex(random_bytes(12));
        $passwords = array_fill_keys(array_keys($this->validPasswords()), $shared);
        config(['cmms.demo_passwords_file' => $this->credentialsFile($passwords)]);

        $this->expectException(\RuntimeException::class);
        $this->seed(UserSeeder::class);
    }

    public function test_seeder_rejects_malformed_entries_and_prehashed_values(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cmms-demo-');
        $this->assertNotFalse($path);
        file_put_contents($path, 'chief@cmms.test '.bin2hex(random_bytes(12))."\n");
        $this->temporaryFiles[] = $path;

        config(['cmms.demo_passwords_file' => $path]);

        $this->expectException(\RuntimeException::class);
        $this->seed(UserSeeder::class);
    }

    public function test_seeder_rejects_prehashed_values(): void
    {
        $passwords = $this->validPasswords();
        $passwords['chief@cmms.test'] = '$2y$12$abcdefghijklmnopqrstuvabcdefghijklmnopqrstuvabcdefghijkl';
        config(['cmms.demo_passwords_file' => $this->credentialsFile($passwords)]);

        $this->expectException(\RuntimeException::class);
        $this->seed(UserSeeder::class);
    }

    public function test_repeated_seeding_does_not_overwrite_existing_passwords(): void
    {
        config(['cmms.demo_passwords_file' => $this->credentialsFile($this->validPasswords())]);
        $this->seed(UserSeeder::class);

        $original = User::where('email', 'chief@cmms.test')->value('password');

        config(['cmms.demo_passwords_file' => $this->credentialsFile($this->validPasswords())]);
        $this->seed(UserSeeder::class);

        $this->assertSame($original, User::where('email', 'chief@cmms.test')->value('password'));
        $this->assertSame(5, User::count());
    }

    public function test_legacy_shared_password_requires_explicit_opt_in(): void
    {
        config([
            'cmms.demo_passwords_file' => null,
            'cmms.allow_legacy_seed_password' => false,
            'cmms.seed_password' => 'Legacy-'.bin2hex(random_bytes(12)),
        ]);

        try {
            $this->seed(UserSeeder::class);
            $this->fail('Expected a RuntimeException without explicit legacy opt-in.');
        } catch (\RuntimeException) {
            $this->assertSame(0, User::count());
        }
    }

    public function test_explicit_legacy_shared_password_still_works(): void
    {
        $shared = 'Legacy-'.bin2hex(random_bytes(12));
        config([
            'cmms.demo_passwords_file' => null,
            'cmms.allow_legacy_seed_password' => true,
            'cmms.seed_password' => $shared,
        ]);

        $this->seed(UserSeeder::class);

        $this->assertSame(5, User::count());
        foreach (User::all() as $user) {
            $this->assertTrue(Hash::check($shared, $user->password));
        }
    }

    public function test_legacy_fallback_still_rejects_placeholder_passwords(): void
    {
        config([
            'cmms.demo_passwords_file' => null,
            'cmms.allow_legacy_seed_password' => true,
            'cmms.seed_password' => 'change-me',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->seed(UserSeeder::class);
    }
}
