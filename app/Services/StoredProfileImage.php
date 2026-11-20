<?php

namespace App\Services;

/**
 * The result of storing a profile upload.
 *
 * The active path is what the public site renders. The original path points
 * at the untouched upload, which is kept as a fallback and so the original
 * can always be recovered. When the active path is a background-removed
 * cutout, $isCutout is true and the views use transparent framing.
 */
final readonly class StoredProfileImage
{
    public function __construct(
        public string $path,
        public string $originalPath,
        public bool $isCutout,
    ) {}
}
