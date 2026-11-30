<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Checks that an upload is a readable image whose extension matches its real
 * content. Laravel's image/mimes rules inspect the content, but they do not
 * compare it with the filename extension; doing both prevents a dangerous or
 * misleading file from being stored under an image extension.
 */
final class ValidImageFile implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $path = $value->getRealPath();

        if ($path === false || $value->getSize() < 1) {
            $fail('The :attribute is empty or could not be read. Choose another image.');

            return;
        }

        $info = @getimagesize($path);

        if (! is_array($info) || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1) {
            $fail('The :attribute is not a readable image. It may be corrupted; choose another image.');

            return;
        }

        $mime = strtolower((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path));
        $extension = strtolower($value->getClientOriginalExtension());
        $allowed = match ($mime) {
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
            'image/webp' => ['webp'],
            default => [],
        };

        if (! in_array($extension, $allowed, true)) {
            $fail('The :attribute must be a JPG, PNG or WebP image, and its extension must match its content.');
        }
    }
}
