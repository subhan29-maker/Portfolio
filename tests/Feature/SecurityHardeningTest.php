<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectMediaService;
use App\Support\PortfolioSettings;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_responses_include_a_nonce_based_content_security_policy(): void
    {
        $response = $this->get('/')->assertOk();

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/'nonce-([A-Za-z0-9+\/=]+)'/", $csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);

        preg_match("/'nonce-([A-Za-z0-9+\/=]+)'/", $csp, $matches);
        $response->assertSee('nonce="'.$matches[1].'"', false);

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy');
        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }

    public function test_cross_origin_requests_are_not_granted_cors_access(): void
    {
        $response = $this->call('OPTIONS', '/', [], [], [], [
            'HTTP_ORIGIN' => 'https://untrusted.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);

        $this->assertNull($response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNull($response->headers->get('Access-Control-Allow-Credentials'));
    }

    public function test_json_ld_cannot_be_broken_out_of_its_script_element(): void
    {
        $payload = '</script><script>alert(1)</script>';

        app(PortfolioSettings::class)->setDetails(['name' => $payload]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('application/ld+json', false);
        $response->assertDontSee('</script><script>alert(1)</script>', false);
        $response->assertSee('\\u003C/script\\u003E', false);
    }

    public function test_a_missing_csrf_token_is_rejected(): void
    {
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->withSession(['_token' => 'the-session-token'])
            ->post('/contact', ['_token' => 'a-different-token'])
            ->assertStatus(419);
    }

    public function test_administrator_passwords_are_hashed_by_the_cli_command(): void
    {
        Artisan::call('portfolio:make-admin', [
            'email' => 'hash-audit@example.test',
            'name' => 'Hash Audit',
            '--password' => 'temporary-audit-password',
        ]);

        $admin = User::query()->firstWhere('email', 'hash-audit@example.test');

        $this->assertNotNull($admin);
        $this->assertTrue($admin->isAdmin());
        $this->assertNotSame('temporary-audit-password', $admin->password);
        $this->assertTrue(Hash::check('temporary-audit-password', $admin->password));
    }

    public function test_non_administrators_cannot_write_admin_data(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.projects.store'), ['title' => 'Nope'])
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('admin.projects.update', $project), ['title' => 'Nope'])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('admin.projects.destroy', $project))
            ->assertForbidden();
    }

    public function test_focused_home_save_keeps_configured_social_links(): void
    {
        config()->set('portfolio.profile.socials', [
            ['label' => 'GitHub', 'icon' => 'github', 'url' => 'https://github.com/configured-account'],
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.home.update'), [
                'name' => 'Home Only Name',
                'role' => 'Developer',
                'hero_primary_target' => 'about',
                'hero_secondary_target' => 'contact',
            ])
            ->assertSessionHasNoErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('Home Only Name')
            ->assertSee('https://github.com/configured-account', false);
    }

    public function test_message_read_and_unread_actions_keep_status_in_sync(): void
    {
        $admin = User::factory()->admin()->create();
        $message = $this->message();

        $this->actingAs($admin)
            ->post(route('admin.messages.read', $message))
            ->assertRedirect();

        $this->assertNotNull($message->fresh()->read_at);
        $this->assertSame('read', $message->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.messages.unread', $message))
            ->assertRedirect();

        $this->assertNull($message->fresh()->read_at);
        $this->assertSame('new', $message->fresh()->status);
    }

    public function test_project_media_service_only_deletes_managed_project_paths(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('projects/covers/remove.png', 'x');
        Storage::disk('public')->put('projects/gallery/remove.png', 'x');
        Storage::disk('public')->put('projects/gallery/keep.png', 'x');
        Storage::disk('public')->put('profile/keep.png', 'x');
        Storage::disk('public')->put('images/other/keep.png', 'x');
        Storage::disk('public')->put('images/projects/remove.png', 'x');

        $media = app(ProjectMediaService::class);

        $media->delete('projects/covers/remove.png');
        $media->delete('projects/gallery/../../profile/keep.png');
        $media->delete('/projects/gallery/remove.png');
        $media->delete('https://example.test/projects/gallery/remove.png');
        $media->delete('images/projects/remove.png');

        Storage::disk('public')->assertMissing('projects/covers/remove.png');
        Storage::disk('public')->assertExists('projects/gallery/keep.png');
        Storage::disk('public')->assertExists('profile/keep.png');
        Storage::disk('public')->assertExists('images/other/keep.png');
        Storage::disk('public')->assertMissing('images/projects/remove.png');
    }

    public function test_failed_cover_upload_does_not_delete_the_existing_cover(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('projects/covers/keep.png', 'x');

        $project = Project::factory()->create([
            'cover_image' => 'projects/covers/keep.png',
        ]);

        $this->app->instance(ProjectMediaService::class, new class extends ProjectMediaService
        {
            public function storeCover(UploadedFile $file): string
            {
                throw new RuntimeException('Simulated upload failure.');
            }
        });

        $this->withoutExceptionHandling();

        try {
            $this->actingAs(User::factory()->admin()->create())
                ->put(route('admin.projects.update', $project), [
                    'title' => $project->title,
                    'status' => 'draft',
                    'cover_image' => UploadedFile::fake()->image('replacement.png'),
                ]);
        } catch (RuntimeException) {
            // Expected: the controller rethrows after rolling staged files back.
        }

        Storage::disk('public')->assertExists('projects/covers/keep.png');
        $this->assertSame('projects/covers/keep.png', $project->fresh()->cover_image);
    }

    public function test_an_external_post_login_redirect_is_ignored(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'secret-password']);

        $this->withSession([
            'url.intended' => 'https://phishing.example/admin/dashboard',
        ])->post('/login', [
            'email' => $admin->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_throttling_is_shared_across_different_accounts_from_one_ip(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'secret-password']);

        foreach (range(1, 10) as $attempt) {
            $this->post('/login', [
                'email' => 'spray-'.$attempt.'@example.test',
                'password' => 'wrong-password-'.$attempt,
            ]);
        }

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret-password',
        ])->assertStatus(429);
    }

    public function test_admin_link_fields_only_accept_web_urls(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'github' => 'data:text/html,<script>alert(1)</script>',
            ])
            ->assertSessionHasErrors('github');

        $this->actingAs($admin)
            ->post(route('admin.projects.store'), [
                'title' => 'Unsafe Link Project',
                'status' => 'draft',
                'live_demo_url' => 'file:///etc/passwd',
            ])
            ->assertSessionHasErrors('live_demo_url');
    }

    private function message(): ContactMessage
    {
        return ContactMessage::query()->create([
            'name' => 'Message Person',
            'email' => 'message@example.test',
            'subject' => 'A question',
            'message' => 'Please help.',
            'status' => 'new',
            'ip_address' => '127.0.0.1',
        ]);
    }
}
