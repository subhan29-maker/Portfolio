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
        $this->assertMatchesRegularExpression('#^/storage/app/release\.json$#m', $ignore);
        $this->assertMatchesRegularExpression('#^/storage/deploy-backups/$#m', $ignore);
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

    public function test_both_scripts_run_composer_inside_the_deployment_directory(): void
    {
        foreach (['scripts/deploy/release.sh', 'scripts/deploy/rollback.sh'] as $script) {
            $contents = $this->readFile($script);

            $this->assertStringContainsString(
                '--working-dir="$DEPLOY_PATH"',
                $contents,
                "{$script} must run Composer with --working-dir so it does not depend on the SSH working directory."
            );
        }
    }

    public function test_the_release_script_restores_the_previous_commit_when_it_fails(): void
    {
        $script = $this->readFile('scripts/deploy/release.sh');

        $this->assertStringContainsString('restore_previous', $script);
        $this->assertStringContainsString('checkout_changed', $script);
        $this->assertStringContainsString(
            'PREVIOUS_HAS_HEALTH',
            $script,
            'The workflow needs to know whether the previous commit has the /health endpoint.'
        );
        $this->assertMatchesRegularExpression(
            '/if \[\[ "\$checkout_changed" == "1" \]\]; then\s+restore_previous/',
            $script,
            'A failed release must restore the previous commit, not only the assets.'
        );
    }

    public function test_the_release_script_verifies_the_backup_and_the_commit_ancestry_before_using_them(): void
    {
        $script = $this->readFile('scripts/deploy/release.sh');

        $this->assertStringContainsString('PRAGMA integrity_check', $script);
        $this->assertStringContainsString('verify_sqlite', $script);
        $this->assertStringContainsString('tar -tzf', $script);
        $this->assertStringContainsString('refusing to release without a verified backup', $script);
        $this->assertStringContainsString('merge-base --is-ancestor', $script);
        $this->assertStringContainsString('chmod -R go-rwx "$BACKUP_DIR"', $script);
        $this->assertStringNotContainsString('-L "$HOME/public_html"', $script);
        $this->assertStringContainsString('domains/$SITE_DOMAIN/public_html', $script);
    }

    public function test_the_rollback_leaves_maintenance_mode_on_when_it_cannot_finish(): void
    {
        $script = $this->readFile('scripts/deploy/rollback.sh');

        $this->assertStringContainsString('maintenance mode stays ON', $script);
        $this->assertStringContainsString('PRAGMA integrity_check', $script);
        $this->assertMatchesRegularExpression(
            '/\[\[ "\$\(git -C "\$DEPLOY_PATH" rev-parse HEAD\)" == "\$PREVIOUS_SHA" \]\]/',
            $script,
            'The rollback must confirm the checkout actually landed on the previous commit.'
        );
    }

    public function test_the_workflows_pin_the_ssh_host_key_and_fail_closed(): void
    {
        foreach (['.github/workflows/deploy.yml', '.github/workflows/rollback.yml'] as $workflow) {
            $contents = $this->readFile($workflow);

            $this->assertStringContainsString('SSH_HOST_KEY_FINGERPRINT', $contents);
            $this->assertStringContainsString(
                'SHA256:BHyqgRwQvf5VM2KnVhhvRJDL1u++vrBjLUHdAU59Rig',
                $contents,
                "{$workflow} must pin the production ED25519 host key."
            );
            $this->assertStringContainsString('ssh-keyscan -t ed25519', $contents);
            $this->assertStringContainsString('ssh-keygen -lf - -E sha256', $contents);
            $this->assertStringContainsString('StrictHostKeyChecking=yes', $contents);
            $this->assertStringContainsString('BatchMode=yes', $contents);
            $this->assertStringContainsString('ConnectTimeout=20', $contents);
            $this->assertStringNotContainsString(
                'ssh-keyscan -p "$SSH_PORT" "$SSH_HOST" >> ~/.ssh/known_hosts',
                $contents,
                "{$workflow} must verify the scanned host key instead of trusting it on first use."
            );
        }
    }

    public function test_the_workflow_verifies_the_rollback_landed_on_the_previous_commit(): void
    {
        $workflow = $this->readFile('.github/workflows/deploy.yml');

        $this->assertStringContainsString('previous-sha.txt', $workflow);
        $this->assertStringContainsString('previous-has-health.txt', $workflow);
        $this->assertStringContainsString('.commit == $sha', $workflow);
        $this->assertStringContainsString(
            'rolled back to $previous',
            $workflow,
            'The rollback check must name the previous commit instead of accepting any healthy response.'
        );
    }
}
