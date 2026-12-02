<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Technology;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores, records and removes files in the media library.
 *
 * Files live on a Laravel disk; the metadata lives in the media table. Uploads
 * are staged first and only recorded once the file write succeeded, so a
 * failed request never leaves a row pointing at a missing file.
 */
class MediaLibraryService
{
    public function __construct(
        private string $disk = 'public',
    ) {}

    /**
     * Store one upload and return its library record.
     */
    public function store(
        UploadedFile $file,
        ?string $name = null,
        ?int $userId = null,
        string $directory = 'media',
    ): Media {
        $path = $file->store($directory, $this->disk);

        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('The uploaded file could not be stored.');
        }

        return $this->record($path, $file, $name, $userId);
    }

    /**
     * Record a path that is already on the disk.
     *
     * This lets project and profile uploads appear in the library without
     * re-uploading them. An existing record is returned rather than duplicated.
     */
    public function recordPath(
        string $path,
        ?string $name = null,
        ?int $userId = null,
        ?string $mime = null,
        ?int $size = null,
    ): Media {
        $existing = Media::query()->where('path', $path)->first();

        if ($existing) {
            return $existing;
        }

        [$width, $height] = $this->dimensions($this->absolutePath($path));

        return Media::create([
            'name' => $this->cleanName($name, $path),
            'path' => $path,
            'disk' => $this->disk,
            'mime' => $mime ?? $this->mimeType($path),
            'size' => max(0, (int) ($size ?? $this->fileSize($path))),
            'width' => $width,
            'height' => $height,
            'uploaded_by' => $userId,
        ]);
    }

    public function delete(Media $media): void
    {
        DB::transaction(fn () => $media->delete());

        try {
            Storage::disk($media->disk)->delete($media->path);
        } catch (Throwable $exception) {
            // The database is the source of truth; an orphaned file is
            // recoverable, a row pointing at a deleted file is not.
            report($exception);
        }
    }

    /**
     * How many managed records still reference this path.
     */
    public function usageCount(string $path): int
    {
        $path = trim($path);

        if ($path === '') {
            return 0;
        }

        $usages = 0;

        try {
            $usages += Project::query()->where('cover_image', $path)->count();
        } catch (Throwable) {
            // A fresh install may not have the projects table yet.
        }

        try {
            $usages += Project::query()->whereJsonContains('gallery', $path)->count();
        } catch (Throwable) {
            // JSON queries are unavailable on some legacy drivers; fall back
            // to a conservative in-PHP check below.
            try {
                $usages += Project::query()
                    ->whereNotNull('gallery')
                    ->get(['gallery'])
                    ->filter(fn (Project $project): bool => in_array($path, (array) $project->gallery, true))
                    ->count();
            } catch (Throwable) {
                //
            }
        }

        try {
            $usages += Technology::query()->where('image_path', $path)->count();
        } catch (Throwable) {
            //
        }

        try {
            $usages += Setting::query()->where('value', $path)->count();
        } catch (Throwable) {
            //
        }

        return $usages;
    }

    public function isInUse(string $path): bool
    {
        return $this->usageCount($path) > 0;
    }

    /**
     * Drop the library row for a file that another service removed.
     *
     * The row is kept while any project, technology or setting still points at
     * the path, so shared files never disappear from the library by accident.
     */
    public function forgetPath(string $path): void
    {
        $path = trim($path);

        if ($path === '') {
            return;
        }

        $media = Media::query()->where('path', $path)->first();

        if ($media === null || $this->usageCount($path) > 0) {
            return;
        }

        $this->delete($media);
    }

    private function record(string $path, UploadedFile $file, ?string $name, ?int $userId): Media
    {
        [$width, $height] = $this->dimensions($file->getRealPath());

        return Media::create([
            'name' => $this->cleanName($name, $path, $file->getClientOriginalName()),
            'path' => $path,
            'disk' => $this->disk,
            'mime' => $file->getMimeType(),
            'size' => max(0, (int) $file->getSize()),
            'width' => $width,
            'height' => $height,
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function dimensions(string|false $absolutePath): array
    {
        if (! is_string($absolutePath) || $absolutePath === '' || ! is_file($absolutePath)) {
            return [null, null];
        }

        $info = @getimagesize($absolutePath);

        if (! is_array($info)) {
            return [null, null];
        }

        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);

        return [$width > 0 ? $width : null, $height > 0 ? $height : null];
    }

    private function absolutePath(string $path): string|false
    {
        try {
            return Storage::disk($this->disk)->path($path);
        } catch (Throwable) {
            return false;
        }
    }

    private function fileSize(string $path): int
    {
        try {
            return (int) Storage::disk($this->disk)->size($path);
        } catch (Throwable) {
            return 0;
        }
    }

    private function mimeType(string $path): ?string
    {
        try {
            return Storage::disk($this->disk)->mimeType($path) ?: null;
        } catch (Throwable) {
            return null;
        }
    }

    private function cleanName(?string $name, string $path, ?string $fallback = null): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            $name = (string) ($fallback ?? basename($path));
            $name = (string) pathinfo($name, PATHINFO_FILENAME);
        }

        $name = Str::limit(Str::of($name)->replace(['-', '_'], ' ')->squish()->value(), 150, '');

        return $name !== '' ? $name : 'Untitled media';
    }
}
