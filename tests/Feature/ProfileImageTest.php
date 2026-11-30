<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\ProfileImageService;
use App\Support\PortfolioSettings;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileImageTest extends TestCase
{
    use RefreshDatabase;

    private function fakeLargeValidPng(string $name = 'large-portrait.png'): UploadedFile
    {
        $source = file_get_contents(public_path('images/projects/thinkcode-crm-students.png'));
        $iend = strrpos($source, "\0\0\0\0IEND");

        if ($iend === false) {
            throw new \RuntimeException('The source PNG has no IEND chunk.');
        }

        $type = 'iTXt';
        $chunkData = "Large upload test\0\0\0\0".str_repeat('x', 12_700_000);
        $chunk = pack('N', strlen($chunkData)).$type.$chunkData.hash('crc32b', $type.$chunkData, true);
        $largePng = substr($source, 0, $iend).$chunk.substr($source, $iend);
        $path = tempnam(sys_get_temp_dir(), 'portfolio-large-png-');

        if ($path === false || file_put_contents($path, $largePng) === false) {
            throw new \RuntimeException('Could not create a large valid PNG test fixture.');
        }

        return new UploadedFile($path, $name, 'image/png', UPLOAD_ERR_OK, true);
    }

    private function fakeImageFromBase64(string $encoded, string $name, string $mime): UploadedFile
    {
        $contents = base64_decode($encoded, true);
        $path = tempnam(sys_get_temp_dir(), 'portfolio-image-');

        if ($contents === false || $path === false || file_put_contents($path, $contents) === false) {
            throw new \RuntimeException('Could not create an image test fixture.');
        }

        return new UploadedFile($path, $name, $mime, UPLOAD_ERR_OK, true);
    }

    private function fakeJpeg(string $name = 'portrait.jpg'): UploadedFile
    {
        return $this->fakeImageFromBase64(
            '/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gODUK/9sAQwAFAwQEBAMFBAQEBQUFBgcMCAcHBwcPCwsJDBEPEhIRDxERExYcFxMUGhURERghGBodHR8fHxMXIiQiHiQcHh8e/9sAQwEFBQUHBgcOCAgOHhQRFB4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4eHh4e/8AAEQgACAAIAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A+eqKKK9I4T//2Q==',
            $name,
            'image/jpeg',
        );
    }

    private function fakePng(string $name = 'portrait.png'): UploadedFile
    {
        return $this->fakeImageFromBase64(
            'iVBORw0KGgoAAAANSUhEUgAAAAgAAAAICAIAAABLbSncAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAFElEQVQImWNUMHBgwAaYsIoOWgkAdkgAoJmRzl8AAAAASUVORK5CYII=',
            $name,
            'image/png',
        );
    }

    private function fakeWebp(string $name = 'portrait.webp'): UploadedFile
    {
        return $this->fakeImageFromBase64(
            'UklGRjIAAABXRUJQVlA4ICYAAABwAQCdASoIAAgAAQAcJYwCdAGIQAD++y5LAkrVm6ebeRt9AwAAAA==',
            $name,
            'image/webp',
        );
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_an_administrator_can_upload_a_profile_picture(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin())
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'photo' => $this->fakeImage('portrait.png'),
                'photo_alt' => 'Portrait of Subhan at work',
            ]);

        $response->assertRedirect(route('admin.profile.edit'));

        $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

        $this->assertNotNull($path);
        $this->assertStringStartsWith('profile/', $path);
        Storage::disk('public')->assertExists($path);

        $picture = app(PortfolioSettings::class)->profileImage();

        $this->assertNotNull($picture);
        $this->assertSame('Portrait of Subhan at work', $picture['photo_alt']);
    }

    public function test_an_administrator_can_upload_a_valid_image_larger_than_twelve_megabytes(): void
    {
        $service = app(ProfileImageService::class);

        if ($service->maximumUploadKilobytes() < 13_000) {
            $this->markTestSkipped('The PHP runtime upload limit is below 13 MB.');
        }

        Storage::fake('public');

        $admin = $this->admin();
        $image = $this->fakeLargeValidPng();
        $imageSize = filesize($image->getPathname());

        $this->assertGreaterThan(12_000_000, $imageSize);
        $this->assertLessThan(20 * 1024 * 1024, $imageSize);
        $this->assertIsArray(getimagesize($image->getPathname()));
        $this->assertSame('image/png', (new \finfo(FILEINFO_MIME_TYPE))->file($image->getPathname()));

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'photo' => $image,
                'photo_alt' => 'Large profile upload test',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasNoErrors();

        $storedPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

        $this->assertNotNull($storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $storedSize = Storage::disk('public')->size($storedPath);

        $this->assertIsArray(getimagesize(Storage::disk('public')->path($storedPath)));
        $this->assertLessThanOrEqual($imageSize, $storedSize);

        if (extension_loaded('gd')) {
            $this->assertLessThan($imageSize, $storedSize);
        }

        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee($storedPath, false);

        foreach (['/', '/about'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('/storage/'.$storedPath, false);
        }
    }

    public function test_valid_jpeg_jpeg_png_and_webp_uploads_are_accepted(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $cases = [
            [$this->fakeJpeg('portrait.jpg'), 'jpg'],
            [$this->fakeJpeg('portrait.jpeg'), 'jpg'],
            [$this->fakePng('portrait.png'), 'png'],
            [$this->fakeWebp('portrait.webp'), 'webp'],
        ];

        foreach ($cases as [$file, $extension]) {
            $this->actingAs($admin)
                ->put(route('admin.profile.update'), [
                    'name' => 'Subhan',
                    'role' => 'Full-Stack Developer',
                    'photo' => $file,
                    'photo_alt' => 'Format test',
                ])
                ->assertRedirect(route('admin.profile.edit'))
                ->assertSessionHasNoErrors();

            $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

            $this->assertNotNull($path);
            $this->assertStringEndsWith('.'.$extension, $path);
            Storage::disk('public')->assertExists($path);
            $this->assertIsArray(getimagesize(Storage::disk('public')->path($path)));
        }
    }

    public function test_the_uploaded_picture_is_shown_on_the_public_pages(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'photo' => $this->fakeImage('portrait.png'),
                'photo_alt' => 'Portrait of Subhan at work',
            ]);

        $storedPath = (string) Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

        foreach (['/', '/about'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('/storage/'.$storedPath, false)
                ->assertSee('Portrait of Subhan at work', false);
        }
    }

    public function test_the_default_picture_is_used_when_none_was_uploaded(): void
    {
        $default = (string) config('portfolio.profile.photo');

        $this->get('/')->assertOk()->assertSee($default, false);
    }

    public function test_public_admin_and_guest_layouts_use_the_shared_monogram(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('brand-mark__svg', false)
            ->assertSee('SUBHAN');

        $this->get('/')
            ->assertOk()
            ->assertSee('brand-mark__svg', false)
            ->assertSee('class="brand__name">Subhan</span>', false);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('brand-mark__svg', false)
            ->assertSee('SUBHAN');
    }

    public function test_a_missing_file_falls_back_to_the_default(): void
    {
        // The setting points at a file that is not there any more; the site
        // must keep rendering the configured default instead of a broken tag.
        Setting::put(PortfolioSettings::PROFILE_IMAGE_PATH, 'profile/gone.png');

        $default = (string) config('portfolio.profile.photo');

        $this->get('/')->assertOk()->assertSee($default, false);
    }

    public function test_replacing_the_picture_removes_the_previous_file(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Subhan',
            'role' => 'Full-Stack Developer',
            'photo' => $this->fakeImage('first.png'),
            'photo_alt' => 'First picture',
        ]);

        $first = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Subhan',
            'role' => 'Full-Stack Developer',
            'photo' => $this->fakeImage('second.png'),
            'photo_alt' => 'Second picture',
        ]);

        $second = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_a_failed_upload_keeps_the_current_picture(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Subhan',
            'role' => 'Full-Stack Developer',
            'photo' => $this->fakeImage('good.png'),
        ]);

        $current = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'photo' => UploadedFile::fake()->create('notes.txt', 4, 'text/plain'),
            ])
            ->assertSessionHasErrors('photo');

        Storage::disk('public')->assertExists($current);
        $this->assertSame($current, Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH));
    }

    public function test_image_file_extension_must_match_its_detected_content(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'photo' => $this->fakeImage('portrait.jpg'),
            ])->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasErrors([
                'photo' => 'The photo must be a JPG, PNG or WebP image, and its extension must match its content.',
            ]);

        $this->assertNull(Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH));
    }

    public function test_corrupted_images_are_rejected_and_the_current_picture_is_kept(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Subhan',
            'role' => 'Full-Stack Developer',
            'photo' => $this->fakeImage('good.png'),
        ])->assertRedirect(route('admin.profile.edit'));

        $current = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $validPng = file_get_contents($this->fakePng('source.png')->getPathname());
        $corrupt = $this->fakeImageFromBase64(
            base64_encode(substr($validPng, 0, 20)),
            'broken.png',
            'image/png',
        );

        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'photo' => $corrupt,
            ])
            ->assertSessionHasErrors('photo');

        Storage::disk('public')->assertExists($current);
        $this->assertSame($current, Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH));
    }

    public function test_a_storage_failure_keeps_the_previous_picture_and_details(): void
    {
        Storage::fake('public');

        $currentPath = 'profile/existing.png';
        Storage::disk('public')->put($currentPath, file_get_contents($this->fakeImage('existing.png')->getPathname()));
        Setting::put(PortfolioSettings::PROFILE_IMAGE_PATH, $currentPath);
        Setting::put(PortfolioSettings::PROFILE_IMAGE_ALT, 'Old picture');

        $currentDetails = json_encode([
            'name' => 'Subhan',
            'role' => 'Full-Stack Developer',
            'email' => 'rasheedsubhan29@gmail.com',
        ], JSON_UNESCAPED_SLASHES);
        Setting::put(PortfolioSettings::PROFILE_DETAILS, $currentDetails);

        $this->mock(ProfileImageService::class, function ($mock): void {
            $mock->shouldReceive('maximumUploadKilobytes')->andReturn(20480);
            $mock->shouldReceive('maximumUploadLabel')->andReturn('20 MB');
            $mock->shouldReceive('store')->once()->andThrow(new \RuntimeException('Storage is unavailable.'));
            $mock->shouldReceive('delete')->andReturnNull();
        });

        $this->actingAs($this->admin())
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'name' => 'Changed Name',
                'role' => 'Changed Role',
                'photo' => $this->fakeImage('new.png'),
                'photo_alt' => 'New picture',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHasErrors('photo');

        $this->assertSame($currentPath, Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH));
        $this->assertSame($currentDetails, Setting::get(PortfolioSettings::PROFILE_DETAILS));
        Storage::disk('public')->assertExists($currentPath);
    }

    public function test_oversized_uploads_are_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->put(route('admin.profile.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'photo' => $this->fakeLargeImage('huge.png', 21_000),
            ])
            ->assertSessionHasErrors([
                'photo' => 'The picture must not be larger than '.app(ProfileImageService::class)->maximumUploadLabel().'.',
            ]);

        $this->assertNull(Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH));
    }

    public function test_post_too_large_renders_an_actionable_profile_error_page(): void
    {
        $request = Request::create('/admin/profile', 'POST');
        $response = app(Handler::class)->render(
            $request,
            new PostTooLargeException('The POST data is too large.'),
        );

        $this->assertSame(413, $response->getStatusCode());
        $this->assertStringContainsString('Request too large', (string) $response->getContent());
        $this->assertStringContainsString(route('admin.profile.edit'), (string) $response->getContent());
        $this->assertStringContainsString('nothing was saved', (string) $response->getContent());
    }

    public function test_the_picture_can_be_reset_to_the_default(): void
    {
        Storage::fake('public');

        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Subhan',
            'role' => 'Full-Stack Developer',
            'photo' => $this->fakeImage('portrait.png'),
            'photo_alt' => 'Portrait of Subhan at his desk',
        ]);

        $detailsBeforeReset = Setting::get(PortfolioSettings::PROFILE_DETAILS);
        $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);

        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Restore default picture')
            ->assertSee('data-confirm="Reset your profile picture to the default placeholder? A custom uploaded picture will be permanently deleted if one is stored."', false);

        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->delete(route('admin.profile.picture.destroy'))
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('status', 'Your profile picture was reset to the default placeholder.');

        $this->assertNull(Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH));
        $this->assertSame($detailsBeforeReset, Setting::get(PortfolioSettings::PROFILE_DETAILS));
        $this->assertSame('Portrait of Subhan at his desk', Setting::get(PortfolioSettings::PROFILE_IMAGE_ALT));
        Storage::disk('public')->assertMissing($path);

        $default = (string) config('portfolio.profile.photo');
        $this->assertSame('images/profile/profile-placeholder.svg', $default);

        foreach (['/', '/about'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee($default, false)
                ->assertSee('Portrait of Subhan at his desk', false);
        }
    }

    public function test_resetting_without_an_uploaded_picture_is_harmless(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('The default profile placeholder is already active.')
            ->assertSee('profile-picture-reset__button', false)
            ->assertSee('Reset picture')
            ->assertSee('data-confirm="The default profile placeholder is already active. No uploaded picture will be removed."', false)
            ->assertSee('accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"', false)
            ->assertSee('data-max-bytes="'.(app(ProfileImageService::class)->maximumUploadKilobytes() * 1024).'"', false)
            ->assertSee('data-max-label="'.app(ProfileImageService::class)->maximumUploadLabel().'"', false)
            ->assertSee('JPG, PNG or WebP, up to '.app(ProfileImageService::class)->maximumUploadLabel().'. A square or portrait photo works best.');

        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->delete(route('admin.profile.picture.destroy'))
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('status', 'The default profile placeholder is already active; no uploaded picture was removed.');

        $this->assertNull(Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH));
        $this->get('/')->assertOk()->assertSee('images/profile/profile-placeholder.svg', false);
    }

    public function test_profile_management_is_admin_only(): void
    {
        $this->get(route('admin.profile.edit'))->assertRedirect(route('login'));
        $this->put(route('admin.profile.update'), [])->assertRedirect(route('login'));
        $this->delete(route('admin.profile.picture.destroy'))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.profile.edit'))->assertForbidden();
        $this->actingAs($user)->delete(route('admin.profile.picture.destroy'))->assertForbidden();
    }

    public function test_the_storage_service_never_deletes_a_file_it_does_not_own(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('profile/portrait.png', 'real-image');

        $service = app(ProfileImageService::class);

        // Absolute URLs and site-root paths point at assets this service does
        // not own, so they are left completely alone.
        $service->delete('https://example.com/portrait.png');
        $service->delete('/images/profile/profile-placeholder.svg');
        $service->delete('');

        Storage::disk('public')->assertExists('profile/portrait.png');
    }

    public function test_the_storage_service_deletes_only_custom_profile_uploads_and_never_the_placeholder(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile/custom-picture.png', 'custom-image');
        Storage::disk('public')->put('images/profile/profile-placeholder.svg', 'default-placeholder');

        $service = app(ProfileImageService::class);
        $service->delete('profile/custom-picture.png');
        $service->delete('images/profile/profile-placeholder.svg');
        $service->delete('profile/../images/profile/profile-placeholder.svg');

        Storage::disk('public')->assertMissing('profile/custom-picture.png');
        Storage::disk('public')->assertExists('images/profile/profile-placeholder.svg');
        $this->assertFileExists(public_path('images/profile/profile-placeholder.svg'));
    }
}
