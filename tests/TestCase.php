<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Protected per-account demo credential fixture for this test.
     */
    private ?string $demoCredentialsFile = null;

    /**
     * Refuse to boot a test that is not pointing at an isolated test database.
     *
     * This runs before parent::setUp(), which is the point where
     * RefreshDatabase would execute migrate:fresh.
     */
    protected function setUp(): void
    {
        $environment = (string) (getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? ''));
        $database = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));

        if ($environment !== 'testing') {
            throw new RuntimeException(
                "Refusing to run tests outside the testing environment (APP_ENV={$environment})."
            );
        }

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing to run tests against non-test database [{$database}]."
            );
        }

        parent::setUp();

        // UserSeeder requires per-account demo credentials. Tests that do not
        // exercise credential handling get a temporary, isolated fixture so
        // the shared legacy fallback is never enabled implicitly.
        $this->demoCredentialsFile = $this->makeDemoCredentialsFile();

        config([
            'cmms.demo_passwords_file' => $this->demoCredentialsFile,
            'cmms.allow_legacy_seed_password' => false,
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->demoCredentialsFile !== null && is_file($this->demoCredentialsFile)) {
            @unlink($this->demoCredentialsFile);
        }

        $this->demoCredentialsFile = null;

        parent::tearDown();
    }

    private function makeDemoCredentialsFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cmms-demo-');

        if ($path === false) {
            throw new RuntimeException('Unable to create the demo credential fixture.');
        }

        $lines = [];

        foreach (['chief', 'tech1', 'tech2', 'viewer', 'inactive'] as $account) {
            $lines[] = $account.'@cmms.test'."\t".bin2hex(random_bytes(16));
        }

        file_put_contents($path, implode("\n", $lines)."\n");
        chmod($path, 0600);

        return $path;
    }
}
