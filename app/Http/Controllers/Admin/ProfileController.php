<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Setting;
use App\Services\MediaLibraryService;
use App\Services\ProfileImageService;
use App\Services\StoredProfileImage;
use App\Support\PortfolioSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Profile & settings: the picture shown on the public pages plus the
 * portfolio details (name, title, introduction, contact and social links).
 */
class ProfileController extends Controller
{
    public function __construct(
        private PortfolioSettings $settings,
        private ProfileImageService $images,
        private MediaLibraryService $library,
    ) {}

    public function edit(): View
    {
        $picture = $this->settings->profileImage();

        return view('admin.profile.edit', [
            'values' => $this->settings->formValues(),
            'picture' => $picture,
            'picturePath' => Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH),
            'pictureOriginalPath' => Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH),
            'pictureIsCutout' => (bool) ($picture['is_cutout'] ?? false),
            'pictureAlt' => Setting::has(PortfolioSettings::PROFILE_IMAGE_ALT)
                ? trim((string) Setting::get(PortfolioSettings::PROFILE_IMAGE_ALT, ''))
                : (string) config('portfolio.profile.photo_alt'),
            'defaultPhoto' => (string) config('portfolio.profile.photo'),
            'photoMaxLabel' => $this->images->maximumUploadLabel(),
            'photoMaxBytes' => $this->images->maximumUploadKilobytes() * 1024,
        ]);
    }

    /**
     * Save the picture (when a new one was uploaded) and the details.
     *
     * Order matters: the new picture is written to storage first, so a failed
     * upload leaves the current picture untouched; the previous file is only
     * removed once the settings point at the new one. The settings writes are
     * transactional, so a database failure cannot leave the details and the
     * picture pointing at different versions.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $previousPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $previousOriginalPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH);
        $stored = null;

        try {
            if ($request->hasFile('photo')) {
                $stored = $this->images->store($request->file('photo'));
                $this->catalogue($request->file('photo'), $stored, $request);
            }

            DB::transaction(function () use ($data, $stored): void {
                $this->settings->setDetails($data);

                if ($stored !== null) {
                    $this->settings->setProfileImage(
                        $stored->path,
                        (string) ($data['photo_alt'] ?? ''),
                        $stored->originalPath,
                        $stored->isCutout,
                    );
                } elseif (array_key_exists('photo_alt', $data)) {
                    // Only the description changed: keep the existing image,
                    // original path and cutout flag untouched. An empty value
                    // is saved as empty so the old description cannot return.
                    $this->settings->setProfileImageAlt((string) ($data['photo_alt'] ?? ''));
                }
            });
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            if ($stored !== null) {
                $this->images->delete($stored->path);
                $this->images->delete($stored->originalPath);
                $this->library->forgetPath($stored->path);
                $this->library->forgetPath($stored->originalPath);
            }

            report($exception);

            throw ValidationException::withMessages([
                'photo' => 'The picture could not be saved. Your previous picture and profile details are unchanged. Please try again.',
            ]);
        }

        if ($stored !== null) {
            $this->deleteStoredFiles(
                [$previousPath, $previousOriginalPath],
                [$stored->path, $stored->originalPath],
            );
        }

        return redirect()
            ->route('admin.profile.edit')
            ->with('status', 'Your portfolio profile was updated.')
            ->with('saved', true);
    }

    /**
     * Reset to the default picture, with a confirmation in the interface.
     *
     * The settings are cleared before the files are deleted, so the site can
     * never keep referencing a picture that has already been removed.
     */
    public function destroyPicture(): RedirectResponse
    {
        $path = Setting::get(PortfolioSettings::PROFILE_IMAGE_PATH);
        $originalPath = Setting::get(PortfolioSettings::PROFILE_IMAGE_ORIGINAL_PATH);

        if (blank($path) && blank($originalPath)) {
            return back()->with('status', 'The default profile placeholder is already active; no uploaded picture was removed.');
        }

        $this->settings->clearProfileImage();

        $this->deleteStoredFiles([$path, $originalPath], []);

        return back()->with('status', 'Your profile picture was reset to the default placeholder.');
    }

    /**
     * Register a stored picture and its original in the media library.
     *
     * The active file and the untouched original are both browsable assets.
     * A cutout keeps the original as a separate file; when the original is
     * also the active picture only one row is created.
     */
    private function catalogue(UploadedFile $file, StoredProfileImage $stored, UpdateProfileRequest $request): void
    {
        $userId = $request->user()?->id;

        foreach (array_unique([$stored->path, $stored->originalPath]) as $path) {
            $this->library->recordPath(
                $path,
                $file->getClientOriginalName(),
                $userId,
            );
        }
    }

    /**
     * Delete old profile files without failing the request.
     *
     * The new picture and its original are already active by this point, so a
     * failed cleanup only leaves an orphaned file behind. The library row is
     * dropped with the file when nothing else references it.
     *
     * @param  array<int, string|null>  $paths
     * @param  array<int, string|null>  $keep
     */
    private function deleteStoredFiles(array $paths, array $keep): void
    {
        $keep = array_values(array_filter($keep, static fn (?string $path): bool => filled($path)));

        $paths = array_unique(array_filter($paths, static fn (?string $path): bool => filled($path)));

        foreach ($paths as $path) {
            if (in_array($path, $keep, true)) {
                continue;
            }

            try {
                $this->images->delete($path);
                $this->library->forgetPath($path);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
