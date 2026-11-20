<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * The portfolio-wide settings shared by the public site and the dashboard:
 * the profile picture and the portfolio details (name, title, introduction,
 * contact details, social links).
 *
 * Everything here is a layered override: config/portfolio.php stays the
 * default so the site renders before anything is saved, and a stored value
 * wins once an administrator has edited it. The picture lives on the public
 * disk while its path lives in the settings table, so replacing it never
 * requires touching source code — and a path whose file has gone missing is
 * ignored, letting the site fall back to the configured default instead of
 * rendering a broken image.
 */
class PortfolioSettings
{
    public const PROFILE_IMAGE_PATH = 'profile_image_path';

    public const PROFILE_IMAGE_ALT = 'profile_image_alt';

    /**
     * The untouched upload kept beside the active cutout, so a background
     * removal can always be undone and a failed replacement never loses the
     * only copy of the picture.
     */
    public const PROFILE_IMAGE_ORIGINAL_PATH = 'profile_image_original_path';

    /**
     * Whether the active image is a genuinely transparent cutout. The views
     * use this to drop the frame/background only for cutouts; screenshots and
     * unsuitable uploads keep their original framed treatment.
     */
    public const PROFILE_IMAGE_CUTOUT = 'profile_image_cutout';

    public const PROFILE_DETAILS = 'profile_details';

    /**
     * The keys an administrator can edit on the Profile screen.
     *
     * @var list<string>
     */
    public const DETAIL_KEYS = [
        'name',
        'role',
        'hero_label',
        'hero_headline',
        'hero_lead',
        'hero_primary_label',
        'hero_primary_target',
        'hero_secondary_label',
        'hero_secondary_target',
        'availability',
        'email',
        'phone',
        'whatsapp',
        'location',
        'github',
        'linkedin',
        'x',
    ];

    /*
    |--------------------------------------------------------------------------
    | Profile picture
    |--------------------------------------------------------------------------
    */

    /**
     * The active profile picture, or null when none is configured.
     *
     * @return array{photo: string, photo_alt: string, is_cutout: bool, original: string|null}|null
     */
    public function profileImage(): ?array
    {
        $path = trim((string) Setting::get(self::PROFILE_IMAGE_PATH));

        if ($path === '') {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $alt = Setting::has(self::PROFILE_IMAGE_ALT)
            ? trim((string) Setting::get(self::PROFILE_IMAGE_ALT, ''))
            : (string) config('portfolio.profile.photo_alt');
        $originalPath = trim((string) Setting::get(self::PROFILE_IMAGE_ORIGINAL_PATH, ''));
        $original = null;

        if ($originalPath !== '' && $disk->exists($originalPath)) {
            $original = $this->publicUrl($originalPath, $disk);
        }

        return [
            'photo' => $this->publicUrl($path, $disk),
            'photo_alt' => $alt,
            'is_cutout' => filter_var(Setting::get(self::PROFILE_IMAGE_CUTOUT, '0'), FILTER_VALIDATE_BOOLEAN),
            'original' => $original,
        ];
    }

    /**
     * Resolve a stored relative path to a public URL.
     *
     * Prefer direct public URLs that work even if the storage symlink is
     * broken, then fall back to the disk URL without mutating the filesystem.
     */
    private function publicUrl(string $path, Filesystem $disk): string
    {
        $relative = ltrim($path, '/');

        if (file_exists(public_path('storage/'.$relative))) {
            return asset('storage/'.$relative);
        }

        if (file_exists(public_path($relative))) {
            return asset($relative);
        }

        try {
            return url($disk->url($relative));
        } catch (\Throwable $exception) {
            return url('storage/'.$relative);
        }
    }

    /**
     * Point the portfolio at a newly uploaded picture.
     *
     * Pass the original path and cutout flag for a new upload. Leave them
     * null when only the description changed, so the existing metadata is
     * preserved.
     */
    public function setProfileImage(
        string $path,
        ?string $alt = null,
        ?string $originalPath = null,
        ?bool $isCutout = null,
    ): void {
        Setting::put(self::PROFILE_IMAGE_PATH, $path);
        Setting::put(self::PROFILE_IMAGE_ALT, $alt === null ? null : trim($alt));

        if ($originalPath !== null) {
            Setting::put(
                self::PROFILE_IMAGE_ORIGINAL_PATH,
                filled($originalPath) ? trim($originalPath) : null,
            );
        }

        if ($isCutout !== null) {
            Setting::put(self::PROFILE_IMAGE_CUTOUT, $isCutout ? '1' : '0');
        }
    }

    /**
     * Save only the picture description, including an intentional empty value.
     *
     * The image path and its metadata are left untouched so clearing the
     * description never removes the uploaded picture.
     */
    public function setProfileImageAlt(?string $alt): void
    {
        Setting::put(self::PROFILE_IMAGE_ALT, $alt === null ? null : trim($alt));
    }

    /**
     * Forget the custom picture so the configured default is used again.
     *
     * The files themselves are deleted by the service that stored them, and
     * only after this succeeds — so a failed delete can never leave a
     * reference to a file that is already gone.
     */
    public function clearProfileImage(): void
    {
        Setting::forget(self::PROFILE_IMAGE_PATH);
        Setting::forget(self::PROFILE_IMAGE_ALT);
        Setting::forget(self::PROFILE_IMAGE_ORIGINAL_PATH);
        Setting::forget(self::PROFILE_IMAGE_CUTOUT);
    }

    /*
    |--------------------------------------------------------------------------
    | Portfolio details
    |--------------------------------------------------------------------------
    */

    /**
     * The stored details (empty until the dashboard is used for the first time).
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        $decoded = json_decode((string) Setting::get(self::PROFILE_DETAILS, ''), true);

        if (! is_array($decoded)) {
            return [];
        }

        $details = [];

        foreach (self::DETAIL_KEYS as $key) {
            if (array_key_exists($key, $decoded)) {
                $details[$key] = trim((string) $decoded[$key]);
            }
        }

        return $details;
    }

    /**
     * Persist the edited details.
     *
     * @param  array<string, mixed>  $details
     */
    public function setDetails(array $details): void
    {
        // Only keys present in the submitted form are written. The Profile
        // form submits every detail, so clearing a field still clears it;
        // focused screens such as Home / Hero and Footer can save a subset
        // without wiping contact links or social profiles they do not show.
        $stored = $this->details();

        foreach (self::DETAIL_KEYS as $key) {
            if (array_key_exists($key, $details)) {
                $stored[$key] = trim((string) $details[$key]);
            }
        }

        Setting::put(self::PROFILE_DETAILS, json_encode($stored, JSON_UNESCAPED_SLASHES));
    }

    /**
     * Values for the Profile form: stored values first, configuration as the
     * default before anything has been saved.
     *
     * @return array<string, string>
     */
    public function formValues(): array
    {
        $defaults = (array) config('portfolio.profile');
        $stored = $this->details();

        $socials = collect((array) ($defaults['socials'] ?? []))
            ->keyBy(fn (array $social) => strtolower((string) ($social['label'] ?? '')));

        $values = [];

        foreach (self::DETAIL_KEYS as $key) {
            // A key that exists in the stored details is authoritative even
            // when its value is an empty string. Only keys that have never
            // been saved fall back to the configured defaults.
            if (array_key_exists($key, $stored)) {
                $values[$key] = $stored[$key];

                continue;
            }

            if ($key === 'github' || $key === 'linkedin' || $key === 'x') {
                $values[$key] = trim((string) ($socials[$key]['url'] ?? ''));

                continue;
            }

            if ($key === 'whatsapp') {
                $values[$key] = trim((string) ($defaults['whatsapp'] ?? $defaults['phone'] ?? ''));

                continue;
            }

            $values[$key] = trim((string) ($defaults[$key] ?? ''));
        }

        return $values;
    }

    /**
     * The profile every view needs: configuration, overridden by stored
     * details, overridden by the uploaded picture.
     *
     * @return array<string, mixed>
     */
    public function profile(): array
    {
        $profile = (array) config('portfolio.profile');
        $stored = $this->details();

        if ($stored !== []) {
            foreach (self::DETAIL_KEYS as $key) {
                if ($key === 'github' || $key === 'linkedin' || $key === 'x') {
                    continue;
                }

                $profile[$key] = $stored[$key] ?? $profile[$key] ?? '';
            }

            // Once the details are owned by the dashboard, a social link only
            // appears when it has a value there — clearing it hides it.
            $profile['socials'] = array_values(array_filter([
                ['label' => 'GitHub', 'icon' => 'github', 'url' => $stored['github'] ?? ''],
                ['label' => 'LinkedIn', 'icon' => 'linkedin', 'url' => $stored['linkedin'] ?? ''],
                ['label' => 'X', 'icon' => 'x', 'url' => $stored['x'] ?? ''],
            ], fn (array $social) => filled($social['url'])));
        }

        $image = $this->profileImage();
        $profile['photo_is_cutout'] = false;
        $profile['photo_original'] = null;

        if ($image !== null) {
            $profile['photo'] = $image['photo'];
            $profile['photo_alt'] = $image['photo_alt'];
            $profile['photo_is_cutout'] = $image['is_cutout'];
            $profile['photo_original'] = $image['original'];
        } elseif (Setting::has(self::PROFILE_IMAGE_ALT)) {
            // A saved description also applies to the default picture, so the
            // picture's alt text follows the author's identity even before a
            // photo has been uploaded. An explicitly cleared description stays
            // empty instead of falling back to the old configured text.
            $profile['photo_alt'] = trim((string) Setting::get(self::PROFILE_IMAGE_ALT, ''));
        }

        // The shipped placeholder is a transparent silhouette, so it should
        // blend into the page just like a real cutout. A custom configured
        // fallback keeps the framed treatment unless an upload says otherwise.
        if ($image === null && str_ends_with((string) ($profile['photo'] ?? ''), 'profile-placeholder.svg')) {
            $profile['photo_is_cutout'] = true;
        }

        return $profile;
    }
}
