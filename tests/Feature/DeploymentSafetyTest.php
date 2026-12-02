<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Guards the release workflow.
 *
 * These tests do not deploy anything. They fail when the committed workflow
 * would deploy from the wrong branch, skip verification, expose a secret, or
 * use a destructive database command.
 */
class DeploymentSafetyTest extends TestCase
{
    use RefreshDatabase;

    private function root(string $path = ''): string
    {
        return base_path($path);
    }

    private function readFile(string $path): string
    {
        $full = $this->root($path);

        $this->assertFileExists($full, "Missing deployment file: {$path}");

        return (string) file_get_contents($full);
    }

    public function test_the_health_endpoint_reports_a_healthy_application(): void
    {
        $response = $this->getJson('/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database', true)
            ->assertJsonPath('maintenance', false)
            ->assertJsonStructure([
                'status',
                'app',
                'environment',
                'commit',
                'branch',
                'deployed_at',
                'database',
                'maintenance',
            ]);

        $this->assertStringNotContainsString(
            (string) config('app.key'),
            (string) $response->getContent(),
            'The health endpoint must never expose the application key.'
        );
    }

    public function test_the_health_endpoint_reads_the_release_marker_written_by_the_deploy_script(): void
    {
        Storage::fake('release');
        Storage::disk('release')->put('release.json', json_encode([
            'commit' => str_repeat('a', 40),
            'branch' => 'actual-portfolio',
            'deployed_at' => '2026-12-01T00:00:00Z',
        ]));

        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('commit', str_repeat('a', 40))
            ->assertJsonPath('branch', 'actual-portfolio')
            ->assertJsonPath('deployed_at', '2026-12-01T00:00:00Z');
    }

    public function test_the_deploy_workflow_only_runs_for_the_production_branch(): void
    {
        $workflow = $this->readFile('.github/workflows/deploy.yml');

        $this->assertMatchesRegularExpression('/branches:\s*\[actual-portfolio\]/', $workflow);
        $this->assertDoesNotMatchRegularExpression('/branches:\s*\[[^\]]*main/', $workflow);
        $this->assertStringContainsString("github.ref == 'refs/heads/actual-portfolio'", $workflow);
        $this->assertStringNotContainsString('pull_request:', $workflow);
        $this->assertStringContainsString('php artisan test --compact', $workflow);
        $this->assertStringContainsString('npm run build', $workflow);

        foreach (['scripts/deploy/release.sh', 'scripts/deploy/rollback.sh'] as $script) {
            $this->assertStringContainsString(
                'only actual-portfolio is allowed',
                $this->readFile($script),
                "{$script} must refuse to deploy any other branch."
            );
        }
    }

    public function test_the_deploy_workflow_uses_ssh_secrets_and_never_inlines_credentials(): void
    {
        $workflow = $this->readFile('.github/workflows/deploy.yml');

        $this->assertStringContainsString('secrets.HOSTINGER_SSH_KEY', $workflow);
        $this->assertStringContainsString('secrets.HOSTINGER_HOST', $workflow);
        $this->assertStringContainsString('secrets.HOSTINGER_USER', $workflow);
        $this->assertStringContainsString('secrets.HOSTINGER_PORT', $workflow);

        $this->assertDoesNotMatchRegularExpression('/-----BEGIN [A-Z ]*PRIVATE KEY-----/', $workflow);
        $this->assertStringNotContainsString('password:', strtolower($workflow));
        $this->assertStringNotContainsString('u275345403@', $workflow);
    }

    public function test_the_deploy_workflow_verifies_the_live_commit_and_rolls_back_on_failure(): void
    {
        $workflow = $this->readFile('.github/workflows/deploy.yml');

        $this->assertStringContainsString('Verify the live site', $workflow);
        $this->assertStringContainsString('.commit == $sha', $workflow);
        $this->assertStringContainsString('Roll back when the release or the health check failed', $workflow);
        $this->assertStringContainsString('rollback.sh', $workflow);
        $this->assertMatchesRegularExpression('/if:\s*failure\(\)/', $workflow);
    }

    public function test_the_release_script_backs_up_before_it_changes_anything(): void
    {
        $script = $this->readFile('scripts/deploy/release.sh');

        $backup = strpos($script, 'backing up to');
        $migration = strpos($script, 'artisan migrate --force');

        $this->assertNotFalse($backup);
        $this->assertNotFalse($migration);
        $this->assertLessThan($migration, $backup, 'The backup must happen before migrations run.');

        $this->assertStringContainsString('.backup', $script);
        $this->assertStringContainsString('database/database.sqlite', $script);
        $this->assertStringContainsString('storage-app-public.tar.gz', $script);
        $this->assertStringContainsString('public-build.tar.gz', $script);
        $this->assertStringContainsString('BACKUP_DIR=', $script);
    }

    public function test_the_release_script_preserves_production_state_and_symlinks(): void
    {
        $script = $this->readFile('scripts/deploy/release.sh');

        $this->assertStringContainsString('actual-portfolio', $script);
        $this->assertStringContainsString('public/storage', $script);
        $this->assertStringContainsString('public_html', $script);
        $this->assertStringContainsString('storage/app/release.json', $script);

        // .env and uploads are copied out, never rewritten by a checkout.
        $this->assertStringNotContainsString('rm -rf "$DEPLOY_PATH/storage', $script);
        $this->assertStringNotContainsString('rm -rf "$DEPLOY_PATH/database', $script);
        $this->assertStringNotContainsString('> "$DEPLOY_PATH/.env"', $script);
    }

    public function test_no_deployment_file_uses_a_destructive_database_command(): void
    {
        $files = [
            'scripts/deploy/release.sh',
            'scripts/deploy/rollback.sh',
            '.github/workflows/deploy.yml',
            '.github/workflows/rollback.yml',
            '.github/workflows/ci.yml',
        ];

        $destructive = '/migrate:(fresh|refresh|reset)|db:wipe|truncate\s+table|drop\s+table/i';

        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression(
                $destructive,
                $this->readFile($file),
                "{$file} must not contain a destructive database command."
            );
        }
    }

    public function test_the_rollback_script_does_not_restore_the_database_unless_asked(): void
    {
        $script = $this->readFile('scripts/deploy/rollback.sh');

        $this->assertStringContainsString('--with-database', $script);
        $this->assertMatchesRegularExpression(
            '/if \[\[ "\$WITH_DATABASE" == "1" \]\]/',
            $script,
            'Database restoration must be opt-in.'
        );
        $this->assertStringContainsString('leaving the live SQLite database untouched', $script);
    }

    public function test_credentials_and_build_output_stay_out_of_git(): void
    {
        $ignore = $this->readFile('.gitignore');

        $this->assertMatchesRegularExpression('/^\.env$/m', $ignore);
        $this->assertMatchesRegularExpression('#^/public/build$#m', $ignore);
        $this->assertMatchesRegularExpression('#^/public/storage$#m', $ignore);
        $this->assertMatchesRegularExpression('#^/vendor$#m', $ignore);
        $this->assertMatchesRegularExpression('#^/node_modules$#m', $ignore);
    }

    public function test_the_admin_dashboard_cannot_execute_shell_commands(): void
    {
        $controllers = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root('app/Http/Controllers'))
        );

        $dangerous = '/\b(shell_exec|proc_open|popen|passthru)\s*\(|Symfony\\\\Component\\\\Process|\bexec\s*\(/i';

        foreach ($controllers as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                $dangerous,
                (string) file_get_contents($file->getPathname()),
                $file->getPathname().' must not execute shell commands.'
            );
        }
    }

    public function test_the_deploy_scripts_are_valid_bash(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('bash is not available on this machine.');
        }

        foreach (['scripts/deploy/release.sh', 'scripts/deploy/rollback.sh'] as $script) {
            exec('bash -n '.escapeshellarg($this->root($script)), $output, $code);

            $this->assertSame(0, $code, "{$script} has a syntax error: ".implode("\n", $output));
        }
    }
}
