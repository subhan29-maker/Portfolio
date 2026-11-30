<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Resolves a stored image path to the URL the browser should request.
 *
 * The database has always held two kinds of local paths: newer uploads are
 * relative to the public disk (projects/covers/...), while older seeded and
 * imported assets are relative to public/ (images/projects/...). Both are
 * legitimate, so resolution checks where the file actually lives instead of
 * assuming one storage layout. URLs are built from the current request host,
 * never from APP_URL, so the same database row works in local, staging and
 * production environments. Absolute and protocol-relative URLs are rejected:
 * all managed media is local, and the site's CSP only permits same-origin
 * images.
 */
final class MediaUrl
{
    /**
     * True when the path exists on the public disk or in the public directory.
     */
    public static function exists(?string $path): bool
    {
        $normalized = self::normalize($path);

        if ($normalized === null || self::isAbsoluteUrl($normalized)) {
            return false;
        }

        $relative = self::stripStoragePrefix(ltrim($normalized, '/'));

        if (! self::isSafeRelative($relative)) {
            return false;
        }

        if (self::storedFileExists($relative)) {
            return true;
        }

        return is_file(public_path($relative));
    }

    /**
     * Resolve a stored path to a root-relative URL path.
     *
     * An optional fallback is used when the path is blank, unsafe or cannot be
     * found. Without one, a missing storage path is returned as a storage URL
     * so the caller's own placeholder logic can handle it.
     */
    public static function path(?string $path, ?string $fallback = null): ?string
    {
        $normalized = self::normalize($path);

        if ($normalized === null) {
            return self::fallbackPath($fallback);
        }

        if (self::isAbsoluteUrl($normalized)) {
            return self::fallbackPath($fallback);
        }

        $relative = ltrim($normalized, '/');

        if (! self::isSafeRelative($relative)) {
            return self::fallbackPath($fallback);
        }

        // Some older records already contain the "storage/" URL prefix. Do
        // not add it a second time.
        if (str_starts_with($relative, 'storage/')) {
            $stored = substr($relative, strlen('storage/'));

            if ($stored !== '' && self::storedFileExists($stored)) {
                return '/'.$relative;
            }
        }

        $stored = self::stripStoragePrefix($relative);

        if (self::storedFileExists($stored)) {
            return '/storage/'.$stored;
        }

        if (is_file(public_path($stored))) {
            return '/'.$stored;
        }

        return self::fallbackPath($fallback) ?? '/storage/'.$stored;
    }

    /**
     * Resolve a stored path to a URL suitable for an img src attribute.
     */
    public static function url(?string $path, bool $absolute = true, ?string $fallback = null): ?string
    {
        $resolved = self::path($path, $fallback);

        if ($resolved === null) {
            return null;
        }

        return $absolute ? asset($resolved) : $resolved;
    }

    private static function normalize(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $path = trim(str_replace('\\', '/', $path));

        return $path === '' ? null : $path;
    }

    private static function isAbsoluteUrl(string $path): bool
    {
        return preg_match('#^(https?:)?//#i', $path) === 1;
    }

    private static function fallbackPath(?string $fallback): ?string
    {
        $normalized = self::normalize($fallback);

        if ($normalized === null || self::isAbsoluteUrl($normalized)) {
            return null;
        }

        $relative = ltrim($normalized, '/');

        return self::isSafeRelative($relative) ? '/'.$relative : null;
    }

    private static function stripStoragePrefix(string $path): string
    {
        return str_starts_with($path, 'storage/')
            ? substr($path, strlen('storage/'))
            : $path;
    }

    private static function isSafeRelative(string $path): bool
    {
        return $path !== ''
            && ! str_contains($path, '..')
            && ! str_contains($path, "\0")
            && preg_match('#^[a-z]:#i', $path) !== 1;
    }

    private static function storedFileExists(string $path): bool
    {
        if (! self::isSafeRelative($path)) {
            return false;
        }

        try {
            if (Storage::disk('public')->exists($path)) {
                return true;
            }
        } catch (Throwable) {
            // A misconfigured disk must not break the public page; fall back
            // to the link-backed public directory check below.
        }

        return is_file(public_path('storage/'.$path));
    }
}
