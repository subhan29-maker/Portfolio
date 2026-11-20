<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\BackgroundRemovalService;
use App\Support\PortfolioSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileImageCutoutTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * A synthetic studio portrait with a plain background, dark hair, a face,
     * a neck and a shirt that reaches the bottom edge. A few fine strands
     * cross the hair/background boundary so the alpha matte is exercised
     * instead of a perfectly binary mask.
     */
    private function portraitUpload(string $name = 'portrait.png', int $width = 240, int $height = 320): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            $this->fail('GD could not create the test portrait.');
        }

        $scaleX = $width / 240;
        $scaleY = $height / 320;

        $background = imagecolorallocate($image, 245, 245, 245);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $background);

        $hair = imagecolorallocate($image, 30, 26, 24);
        imagefilledellipse($image, (int) (120 * $scaleX), (int) (108 * $scaleY), (int) (150 * $scaleX), (int) (170 * $scaleY), $hair);

        $skin = imagecolorallocate($image, 224, 177, 140);
        imagefilledellipse($image, (int) (120 * $scaleX), (int) (120 * $scaleY), (int) (110 * $scaleX), (int) (130 * $scaleY), $skin);
        imagefilledrectangle($image, (int) (100 * $scaleX), (int) (170 * $scaleY), (int) (140 * $scaleX), (int) (220 * $scaleY), $skin);

        $shirt = imagecolorallocate($image, 38, 64, 120);
        imagefilledellipse($image, (int) (120 * $scaleX), (int) (300 * $scaleY), (int) (230 * $scaleX), (int) (220 * $scaleY), $shirt);

        $strand = imagecolorallocate($image, 20, 18, 16);

        for ($i = 0; $i < 18; $i++) {
            $side = $i % 2 === 0 ? -1 : 1;
            $startX = (int) ((120 + ($side * random_int(58, 74))) * $scaleX);
            $startY = (int) (random_int(55, 120) * $scaleY);
            $endX = $startX + ($side * (int) (random_int(10, 26) * $scaleX));
            $endY = $startY + (int) (random_int(-18, 24) * $scaleY);
            imageline($image, $startX, $startY, $endX, $endY, $strand);
        }

        $path = tempnam(sys_get_temp_dir(), 'portfolio-cutout-');

        if ($path === false) {
            imagedestroy($image);
            $this->fail('Could not create the test portrait file.');
        }

        imagepng($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, $name, 'image/png', UPLOAD_ERR_OK, true);
    }

    /**
     * An upload that already has a transparent background.
     */
    private function transparentPortraitUpload(string $name = 'transparent.png'): UploadedFile
    {
        $width = 240;
        $height = 320;
        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            $this->fail('GD could not create the transparent test portrait.');
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $transparent);

        $shirt = imagecolorallocatealpha($image, 38, 64, 120, 0);
        imagefilledellipse($image, 120, 220, 180, 220, $shirt);

        $face = imagecolorallocatealpha($image, 224, 177, 140, 0);
        imagefilledellipse($image, 120, 100, 110, 130, $face);

        $path = tempnam(sys_get_temp_dir(), 'portfolio-transparent-');

        if ($path === false) {
            imagedestroy($image);
            $this->fail('Could not create the transparent test portrait file.');
        }

        imagepng($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, $name, 'image/png', UPLOAD_ERR_OK, true);
    }

    private function upload(User $admin, UploadedFile $file, string $alt = 'Portrait of Subhan'): void
    {
        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'photo' => $file,
                'photo_alt' => $alt,
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasNoErrors();
    }

    private function alphaAt(string $path, int $x, int $y): int
    {
        $image = imagecreatefrompng(Storage::disk('public')->path($path));

        if ($image === false) {
            $this->fail('The stored cutout is not a readable PNG.');
        }

        $color = imagecolorat($image, $x, $y);
        $alpha = ($color >> 24) & 0x7F;
        imagedestroy($image);

        return $alpha;
    }

    public function test_a_portrait_upload_is_stored_as_a_genuinely_transparent_cutout(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD is required for background removal.');
        }

        Storage::fake('public');

        $this->upload($this->admin(), $this->portraitUpload());

        $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $originalPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH);

        $this->assertNotNull($path);
        $this->assertNotNull($originalPath);
        $this->assertNotSame($path, $originalPath);
        $this->assertStringEndsWith('.png', $path);
        $this->assertSame('1', Setting::get(PortfolioSettings::PROFILE_IMAGE_CUTOUT));
        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertExists($originalPath);

        // The corners are genuinely transparent in the PNG bytes, not just
        // hidden by CSS. GD alpha 127 is fully transparent.
        $this->assertSame(127, $this->alphaAt($path, 0, 0));
        $this->assertSame(127, $this->alphaAt($path, 239, 0));

        // The face remains fully opaque.
        $this->assertSame(0, $this->alphaAt($path, 120, 120));

        $picture = app(PortfolioSettings::class)->profileImage();

        $this->assertNotNull($picture);
        $this->assertTrue($picture['is_cutout']);
        $this->assertNotNull($picture['original']);

        $this->get('/')
            ->assertOk()
            ->assertSee('hero__portrait--cutout', false)
            ->assertSee('about-preview__frame--cutout', false)
            ->assertSee('media__image--cutout', false)
            // The social preview keeps the untouched original so a transparent
            // cutout is never used where the page background is not present.
            ->assertSee($picture['original'], false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('story-portrait__frame--cutout', false)
            ->assertSee('media__image--cutout', false);

        $this->actingAs($this->admin())
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('admin-media__preview--cutout', false)
            ->assertSee('Background removed for natural blending.', false)
            ->assertSee($originalPath, false);
    }

    public function test_an_unsuitable_screenshot_keeps_its_background(): void
    {
        Storage::fake('public');

        $this->upload($this->admin(), $this->fakeImage('screenshot.png'), 'Screenshot');

        $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $originalPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH);

        $this->assertNotNull($path);
        $this->assertNotNull($originalPath);
        $this->assertNotSame('1', Setting::get(PortfolioSettings::PROFILE_IMAGE_CUTOUT));

        $image = imagecreatefrompng(Storage::disk('public')->path($path));

        $this->assertNotFalse($image);
        $color = imagecolorat($image, 0, 0);
        $this->assertSame(0, ($color >> 24) & 0x7F);
        imagedestroy($image);

        $picture = app(PortfolioSettings::class)->profileImage();

        $this->assertNotNull($picture);
        $this->assertFalse($picture['is_cutout']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('hero__portrait--cutout', false)
            ->assertDontSee('media__image--cutout', false);

        $this->actingAs($this->admin())
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertDontSee('admin-media__preview--cutout', false)
            ->assertSee('Original background kept because a clean cutout was not possible.', false);
    }

    public function test_an_already_transparent_upload_keeps_its_alpha(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD is required for transparent image handling.');
        }

        Storage::fake('public');

        $this->upload($this->admin(), $this->transparentPortraitUpload(), 'Transparent portrait');

        $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

        $this->assertNotNull($path);
        $this->assertSame('1', Setting::get(PortfolioSettings::PROFILE_IMAGE_CUTOUT));
        $this->assertSame(127, $this->alphaAt($path, 0, 0));
        $this->assertSame(0, $this->alphaAt($path, 120, 100));
    }

    public function test_a_background_removal_failure_falls_back_to_the_opaque_original(): void
    {
        Storage::fake('public');

        $this->mock(BackgroundRemovalService::class, function ($mock): void {
            $mock->shouldReceive('removeFromImage')->once()->andThrow(new \RuntimeException('Segmentation failed.'));
        });

        $this->upload($this->admin(), $this->portraitUpload(), 'Fallback portrait');

        $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $originalPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH);

        $this->assertNotNull($path);
        $this->assertNotNull($originalPath);
        $this->assertNotSame('1', Setting::get(PortfolioSettings::PROFILE_IMAGE_CUTOUT));

        $image = imagecreatefrompng(Storage::disk('public')->path($path));

        $this->assertNotFalse($image);
        $color = imagecolorat($image, 0, 0);
        $this->assertSame(0, ($color >> 24) & 0x7F);
        imagedestroy($image);
    }

    public function test_the_original_upload_is_preserved_and_removed_with_the_cutout(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $upload = $this->portraitUpload();
        $sourceBytes = file_get_contents($upload->getPathname());

        $this->upload($admin, $upload);

        $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $originalPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH);

        $this->assertNotSame($path, $originalPath);
        $this->assertSame($sourceBytes, Storage::disk('public')->get($originalPath));

        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->delete(route('admin.profile.picture.destroy'))
            ->assertRedirect(route('admin.profile.edit'));

        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing($originalPath);
        $this->assertNull(Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH));
        $this->assertNull(Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH));
        $this->assertNull(Setting::get(PortfolioSettings::PROFILE_IMAGE_CUTOUT));
    }

    public function test_replacing_a_cutout_removes_the_previous_cutout_and_original(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $this->upload($admin, $this->portraitUpload('first.png'), 'First');
        $firstPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $firstOriginal = Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH);

        $this->upload($admin, $this->portraitUpload('second.png'), 'Second');
        $secondPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $secondOriginal = Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH);

        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertMissing($firstOriginal);
        Storage::disk('public')->assertExists($secondPath);
        Storage::disk('public')->assertExists($secondOriginal);
    }

    public function test_project_covers_are_stored_without_background_removal(): void
    {
        Storage::fake('public');

        $cover = $this->portraitUpload('cover.png');
        $sourceBytes = file_get_contents($cover->getPathname());

        $this->actingAs($this->admin())
            ->post(route('admin.projects.store'), [
                'title' => 'Cutout Preservation Test',
                'status' => 'draft',
                'cover_image' => $cover,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $project = Project::query()->firstWhere('title', 'Cutout Preservation Test');

        $this->assertNotNull($project);
        $this->assertNotNull($project->cover_image);
        $this->assertStringStartsWith('projects/covers/', $project->cover_image);
        $this->assertSame($sourceBytes, Storage::disk('public')->get($project->cover_image));
    }
}
