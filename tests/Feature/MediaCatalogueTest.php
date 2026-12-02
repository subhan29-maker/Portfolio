<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uploads made outside the media screen must still be manageable there.
 *
 * Project covers and gallery images are written by ProjectMediaService; the
 * library has to know about them so the dashboard can browse, rename and
 * (when unused) delete every asset in one place.
 */
class MediaCatalogueTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function image(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 1200, 800);
    }

    public function test_a_project_cover_upload_is_catalogued_in_the_media_library(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.projects.store'), [
                'title' => 'Catalogued Cover',
                'status' => 'draft',
                'cover_image' => $this->image('cover.png'),
            ])
            ->assertRedirect();

        $project = Project::query()->firstWhere('title', 'Catalogued Cover');

        $this->assertNotNull($project->cover_image);
        $this->assertDatabaseHas('media', ['path' => $project->cover_image]);
        $this->assertSame('image/png', Media::query()->firstWhere('path', $project->cover_image)?->mime);
    }

    public function test_gallery_uploads_are_catalogued_in_the_media_library(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.projects.store'), [
                'title' => 'Catalogued Gallery',
                'status' => 'draft',
                'gallery' => [
                    $this->image('one.png'),
                    $this->image('two.png'),
                ],
            ])
            ->assertRedirect();

        $project = Project::query()->firstWhere('title', 'Catalogued Gallery');

        $this->assertCount(2, $project->gallery);

        foreach ($project->gallery as $path) {
            $this->assertDatabaseHas('media', ['path' => $path]);
        }
    }

    public function test_replacing_a_cover_removes_the_previous_library_entry(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.projects.store'), [
            'title' => 'Replacing Catalogue',
            'status' => 'draft',
            'cover_image' => $this->image('first.png'),
        ]);

        $project = Project::query()->firstWhere('title', 'Replacing Catalogue');
        $first = $project->cover_image;

        $this->actingAs($admin)->put(route('admin.projects.update', $project), [
            'title' => 'Replacing Catalogue',
            'status' => 'draft',
            'cover_image' => $this->image('second.png'),
        ]);

        $second = $project->fresh()->cover_image;

        $this->assertNotSame($first, $second);
        $this->assertDatabaseMissing('media', ['path' => $first]);
        $this->assertDatabaseHas('media', ['path' => $second]);
    }

    public function test_deleting_a_project_removes_its_catalogue_entries(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.projects.store'), [
            'title' => 'Deleting Catalogue',
            'status' => 'draft',
            'cover_image' => $this->image('cover.png'),
            'gallery' => [$this->image('shot.png')],
        ]);

        $project = Project::query()->firstWhere('title', 'Deleting Catalogue');
        $paths = [$project->cover_image, ...$project->gallery];

        $this->actingAs($admin)
            ->delete(route('admin.projects.destroy', $project))
            ->assertRedirect(route('admin.projects.index'));

        foreach ($paths as $path) {
            $this->assertDatabaseMissing('media', ['path' => $path]);
        }
    }

    public function test_the_library_blocks_deleting_a_cover_that_is_still_in_use(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.projects.store'), [
            'title' => 'Protected Cover',
            'status' => 'draft',
            'cover_image' => $this->image('protected.png'),
        ]);

        $project = Project::query()->firstWhere('title', 'Protected Cover');
        $media = Media::query()->firstWhere('path', $project->cover_image);

        $this->assertNotNull($media);

        $this->actingAs($admin)
            ->delete(route('admin.media.destroy', $media))
            ->assertSessionHasErrors('media');

        Storage::disk('public')->assertExists($project->cover_image);
        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }
}
