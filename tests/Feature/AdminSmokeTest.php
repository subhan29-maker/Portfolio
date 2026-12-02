<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_screen_renders(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $message = ContactMessage::query()->create([
            'name' => 'Testing Person',
            'email' => 'testing@example.com',
            'subject' => 'A question about a Laravel build',
            'budget' => null,
            'message' => "First line.\nSecond line.",
            'ip_address' => '127.0.0.1',
        ]);

        $urls = [
            '/admin/projects',
            '/admin/projects/create',
            '/admin/projects/'.$project->slug,
            '/admin/projects/'.$project->slug.'/edit',
            '/admin/messages',
            '/admin/messages/'.$message->id,
            '/admin/profile',
            '/admin/home',
            '/admin/about',
            '/admin/contact',
            '/admin/footer',
            '/admin/skills',
            '/admin/skills/create',
            '/admin/skill-categories/create',
            '/admin/experience',
            '/admin/experience/create',
            '/admin/navigation',
            '/admin/navigation/create',
            '/admin/technologies',
            '/admin/technologies/create',
            '/admin/media',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
