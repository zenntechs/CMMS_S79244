<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Synthetic accounts used by the assignment.
     *
     * @var array<int, array{name: string, email: string, role: UserRole, is_active: bool}>
     */
    private const ACCOUNTS = [
        ['name' => 'Chief Engineer', 'email' => 'chief@cmms.test', 'role' => UserRole::ChiefEngineer, 'is_active' => true],
        ['name' => 'Technician One', 'email' => 'tech1@cmms.test', 'role' => UserRole::Technician, 'is_active' => true],
        ['name' => 'Technician Two', 'email' => 'tech2@cmms.test', 'role' => UserRole::Technician, 'is_active' => true],
        ['name' => 'Viewer', 'email' => 'viewer@cmms.test', 'role' => UserRole::Viewer, 'is_active' => true],
        ['name' => 'Inactive Account', 'email' => 'inactive@cmms.test', 'role' => UserRole::Viewer, 'is_active' => false],
    ];

    /**
     * Seed the synthetic accounts used by the assignment.
     */
    public function run(): void
    {
        // Resolve and validate every password before writing any user record.
        $plainPasswords = $this->resolvePlainPasswords();

        foreach (self::ACCOUNTS as $account) {
            $user = User::firstOrNew(['email' => $account['email']]);

            $user->name = $account['name'];
            $user->role = $account['role'];
            $user->is_active = $account['is_active'];
            $user->email_verified_at = $user->email_verified_at ?? now();

            // Credentials are only written when the account is first created so
            // that re-seeding never overwrites an existing password hash.
            if (! $user->exists) {
                $user->password = Hash::make($plainPasswords[$account['email']]);
            }

            $user->save();
        }
    }

    /**
     * Resolve one plaintext password per account.
     *
     * The credential file contains plaintext passwords (email<TAB>password).
     * Pre-hashed values are rejected so a hash is never hashed again.
     *
     * @return array<string, string>
     */
    private function resolvePlainPasswords(): array
    {
        $file = config('cmms.demo_passwords_file');

        if (is_string($file) && $file !== '') {
            return $this->readDemoPasswords($file);
        }

        if ((bool) config('cmms.allow_legacy_seed_password', false)) {
            $shared = config('cmms.seed_password');

            if (! is_string($shared) || $this->isPlaceholder($shared) || $this->looksHashed($shared)) {
                throw new RuntimeException(
                    'Legacy shared seeding requires a non-placeholder CMMS_SEED_PASSWORD.'
                );
            }

            return array_fill_keys(array_column(self::ACCOUNTS, 'email'), $shared);
        }

        throw new RuntimeException(
            'Set CMMS_DEMO_PASSWORDS_FILE to per-account demo credentials, or explicitly enable '
            .'CMMS_ALLOW_LEGACY_SEED_PASSWORD for an existing installation.'
        );
    }

    /**
     * @return array<string, string>
     */
    private function readDemoPasswords(string $file): array
    {
        if (! is_file($file) || ! is_readable($file)) {
            throw new RuntimeException('CMMS_DEMO_PASSWORDS_FILE is missing or unreadable.');
        }

        $contents = file_get_contents($file);

        if ($contents === false || trim($contents) === '') {
            throw new RuntimeException('CMMS_DEMO_PASSWORDS_FILE is empty.');
        }

        $expected = array_column(self::ACCOUNTS, 'email');
        $passwords = [];

        foreach (preg_split('/\r\n|\r|\n/', $contents) as $line) {
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                continue;
            }

            $parts = explode("\t", $line);

            if (count($parts) !== 2) {
                throw new RuntimeException(
                    'CMMS_DEMO_PASSWORDS_FILE entry is malformed (expected email<TAB>password).'
                );
            }

            [$email, $password] = [$parts[0], $parts[1]];

            if (! in_array($email, $expected, true)) {
                throw new RuntimeException('CMMS_DEMO_PASSWORDS_FILE contains an unexpected account.');
            }

            if (array_key_exists($email, $passwords)) {
                throw new RuntimeException('CMMS_DEMO_PASSWORDS_FILE contains a duplicate account.');
            }

            if (strlen($password) < 12 || $this->isPlaceholder($password) || $this->looksHashed($password)) {
                throw new RuntimeException('CMMS_DEMO_PASSWORDS_FILE contains an invalid password value.');
            }

            $passwords[$email] = $password;
        }

        foreach ($expected as $email) {
            if (! array_key_exists($email, $passwords)) {
                throw new RuntimeException('CMMS_DEMO_PASSWORDS_FILE is missing a required account.');
            }
        }

        if (count(array_unique($passwords)) !== count($passwords)) {
            throw new RuntimeException(
                'CMMS_DEMO_PASSWORDS_FILE must contain a distinct password per account.'
            );
        }

        return $passwords;
    }

    private function isPlaceholder(string $value): bool
    {
        return in_array(
            strtolower(trim($value)),
            ['', 'change-me', 'changeme', 'password', 'secret'],
            true,
        );
    }

    private function looksHashed(string $value): bool
    {
        return (bool) preg_match('/^\$(2[aby]|argon2[di])\$/', $value);
    }
}
