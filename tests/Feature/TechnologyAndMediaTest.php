<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Technology;
use App\Models\User;
use App\Support\PortfolioContent;
use Database\Seeders\PortfolioContentSeeder;
use Database\Seeders\ProjectsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TechnologyAndMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProjectsSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Livewire',
            'kind' => 'technology',
            'description' => 'Reactive components without leaving PHP.',
            'icon' => 'zap',
            'sort_order' => 4,
            'is_enabled' => '1',
            'show_in_marquee' => '1',
            'is_floating' => '1',
            'size' => 'lg',
            'position_x' => 24,
            'position_y' => 61,
            'animation' => 'drift',
            'animation_delay' => 1200,
        ], $overrides);
    }

    public function test_an_administrator_can_create_a_floating_object_and_see_it_publicly(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.technologies.store'), $this->payload())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $technology = Technology::query()->firstWhere('name', 'Livewire');

        $this->assertNotNull($technology);
        $this->assertSame('livewire', $technology->slug);
        $this->assertTrue($technology->is_floating);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeText('Livewire');
        $response->assertSee('--float-x: 24%', false);
        $response->assertSee('--float-y: 61%', false);
        $response->assertSee('--float-delay: 1200ms', false);
        $response->assertSee('hero__float--drift', false);
    }

    public function test_a_hidden_object_is_not_rendered_on_the_public_site(): void
    {
        Technology::query()->create([
            'name' => 'Secret Object',
            'slug' => 'secret-object',
            'kind' => 'technology',
            'is_enabled' => false,
            'is_floating' => true,
            'size' => 'md',
            'position_x' => 10,
            'position_y' => 10,
            'animation' => 'float',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSeeText('Secret Object');
    }

    public function test_the_config_technology_list_is_used_until_anything_is_created(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();

        foreach (array_slice((array) config('portfolio.technologies'), 0, 3) as $technology) {
            $response->assertSeeText($technology);
        }
    }

    public function test_an_object_can_be_edited_reordered_and_deleted(): void
    {
        $admin = $this->admin();

        $first = Technology::query()->create([
            'name' => 'First',
            'slug' => 'first',
            'kind' => 'technology',
            'sort_order' => 1,
            'size' => 'md',
            'animation' => 'float',
        ]);

        $second = Technology::query()->create([
            'name' => 'Second',
            'slug' => 'second',
            'kind' => 'skill',
            'sort_order' => 2,
            'size' => 'md',
            'animation' => 'float',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.technologies.update', $second), $this->payload([
                'name' => 'Second Edited',
                'slug' => 'second-edited',
                'sort_order' => 2,
            ]))
            ->assertRedirect(route('admin.technologies.edit', $second->refresh()))
            ->assertSessionHasNoErrors();

        $this->assertSame('Second Edited', $second->fresh()->name);

        $this->actingAs($admin)
            ->patch(route('admin.technologies.move', [$second, 'up']))
            ->assertRedirect();

        $this->assertSame('second-edited', Technology::query()->ordered()->first()->slug);
        $this->assertSame(1, (int) $second->fresh()->sort_order);
        $this->assertSame(2, (int) $first->fresh()->sort_order);

        $this->actingAs($admin)
            ->delete(route('admin.technologies.destroy', $second))
            ->assertRedirect(route('admin.technologies.index'));

        $this->assertDatabaseMissing('technologies', ['id' => $second->id]);
    }

    public function test_toggling_an_object_controls_its_public_visibility(): void
    {
        $technology = Technology::query()->create([
            'name' => 'Toggle Me',
            'slug' => 'toggle-me',
            'kind' => 'technology',
            'is_enabled' => true,
            'size' => 'md',
            'animation' => 'float',
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.technologies.toggle', $technology))
            ->assertRedirect();

        $this->assertFalse($technology->fresh()->is_enabled);
        $this->get(route('home'))->assertDontSeeText('Toggle Me');

        $this->actingAs($this->admin())
            ->patch(route('admin.technologies.toggle', $technology))
            ->assertRedirect();

        $this->assertTrue($technology->fresh()->is_enabled);
        $this->get(route('home'))->assertSeeText('Toggle Me');
    }

    public function test_invalid_floating_values_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.technologies.store'), $this->payload([
                'position_x' => 140,
                'position_y' => -5,
                'animation' => 'explode',
                'size' => 'gigantic',
            ]))
            ->assertSessionHasErrors(['position_x', 'position_y', 'animation', 'size']);

        $this->assertDatabaseCount('technologies', 0);
    }

    public function test_a_logo_upload_is_stored_in_the_media_library(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.technologies.store'), $this->payload([
                'name' => 'Laravel',
                'image' => $this->fakeImage('laravel.png'),
            ]))
            ->assertSessionHasNoErrors();

        $technology = Technology::query()->firstWhere('name', 'Laravel');

        $this->assertNotNull($technology);
        $this->assertNotNull($technology->image_path);
        Storage::disk('public')->assertExists($technology->image_path);

        $media = Media::query()->firstWhere('path', $technology->image_path);

        $this->assertNotNull($media);
        $this->assertSame('public', $media->disk);
        $this->assertSame('image/png', $media->mime);
    }

    public function test_replacing_and_removing_an_object_logo_cleans_up_unused_media(): void
    {
        Storage::fake('public');

        $technology = Technology::query()->create([
            'name' => 'Laravel',
            'slug' => 'laravel',
            'kind' => 'technology',
            'size' => 'md',
            'animation' => 'float',
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.technologies.update', $technology), $this->payload([
                'name' => 'Laravel',
                'slug' => 'laravel',
                'image' => $this->fakeImage('first.png'),
            ]));

        $firstPath = $technology->fresh()->image_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $this->actingAs($admin)
            ->put(route('admin.technologies.update', $technology), $this->payload([
                'name' => 'Laravel',
                'slug' => 'laravel',
                'image' => $this->fakeImage('second.png'),
            ]));

        $secondPath = $technology->fresh()->image_path;

        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        $this->assertDatabaseMissing('media', ['path' => $firstPath]);

        $this->actingAs($admin)
            ->put(route('admin.technologies.update', $technology), $this->payload([
                'name' => 'Laravel',
                'slug' => 'laravel',
                'remove_image' => '1',
            ]));

        $this->assertNull($technology->fresh()->image_path);
        Storage::disk('public')->assertMissing($secondPath);
        $this->assertDatabaseMissing('media', ['path' => $secondPath]);
    }

    public function test_the_media_library_lists_and_accepts_uploads(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.media.index'))
            ->assertOk()
            ->assertSeeText('No media yet');

        $this->actingAs($admin)
            ->post(route('admin.media.store'), [
                'name' => 'Project cover',
                'files' => [
                    $this->fakeImage('cover-one.png'),
                    $this->fakeImage('cover-two.png'),
                ],
            ])
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('media', 2);

        $this->actingAs($admin)
            ->get(route('admin.media.index'))
            ->assertOk()
            ->assertSeeText('Project cover');
    }

    public function test_media_details_can_be_edited_and_unused_files_deleted(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.media.store'), [
            'files' => [$this->fakeImage('solo.png')],
        ]);

        $media = Media::query()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.media.update', $media), [
                'name' => 'Updated name',
                'alt' => 'A description for screen readers',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated name', $media->fresh()->name);
        $this->assertSame('A description for screen readers', $media->fresh()->alt);

        $this->actingAs($admin)
            ->delete(route('admin.media.destroy', $media))
            ->assertRedirect();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($media->path);
    }

    public function test_a_media_file_used_by_a_project_cannot_be_deleted(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.media.store'), [
            'files' => [$this->fakeImage('shared.png')],
        ]);

        $media = Media::query()->firstOrFail();

        Project::factory()->create(['cover_image' => $media->path]);

        $this->actingAs($admin)
            ->delete(route('admin.media.destroy', $media))
            ->assertRedirect()
            ->assertSessionHasErrors('media');

        $this->assertDatabaseHas('media', ['id' => $media->id]);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_an_svg_cannot_be_uploaded_to_the_media_library(): void
    {
        Storage::fake('public');

        $svg = UploadedFile::fake()->createWithContent(
            'icon.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        );

        $this->actingAs($this->admin())
            ->post(route('admin.media.store'), ['files' => [$svg]])
            ->assertSessionHasErrors('files.0');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_guests_are_redirected_and_non_admins_are_forbidden(): void
    {
        $this->get(route('admin.technologies.index'))->assertRedirect(route('login'));
        $this->get(route('admin.media.index'))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.technologies.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.media.index'))->assertForbidden();
        $this->actingAs($user)
            ->post(route('admin.technologies.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_the_seeder_copies_config_technologies_once_without_overwriting_edits(): void
    {
        $this->seed(PortfolioContentSeeder::class);

        $this->assertTrue(Technology::query()->exists());
        $this->assertSame('1', Setting::get(PortfolioContent::TECHNOLOGIES_SEEDED));

        $first = Technology::query()->ordered()->firstOrFail();
        $first->update(['name' => 'Renamed In Dashboard']);

        $this->seed(PortfolioContentSeeder::class);

        $this->assertSame('Renamed In Dashboard', $first->fresh()->name);
    }
}
