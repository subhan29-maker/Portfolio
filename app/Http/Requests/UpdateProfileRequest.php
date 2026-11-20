<?php

namespace App\Http\Requests;

use App\Services\ProfileImageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Validation for the Profile & settings screen.
 *
 * One form saves everything: the optional new picture (when one is attached)
 * and the portfolio details shown on the public pages. The upload rules run
 * against the real file content, not just its name, so a non-image can never
 * reach the storage disk.
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $photoMaxKilobytes = app(ProfileImageService::class)->maximumUploadKilobytes();

        return [
            // Profile picture (optional: absent means "keep the current one").
            'photo' => [
                'nullable',
                'file',
                'image',
                'mimetypes:image/jpeg,image/png,image/webp',
                'extensions:jpg,jpeg,png,webp',
                'max:'.$photoMaxKilobytes,
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile || ! $value->isValid()) {
                        return;
                    }

                    $path = $value->getRealPath();

                    if ($path === false || $value->getSize() < 1) {
                        $fail('The picture is empty or could not be read. Choose another image.');

                        return;
                    }

                    $info = @getimagesize($path);

                    if (! is_array($info) || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1) {
                        $fail('The picture is not a readable image. It may be corrupted; choose another image.');

                        return;
                    }

                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
                    $extension = strtolower($value->getClientOriginalExtension());
                    $allowedExtensions = match ($mime) {
                        'image/jpeg' => ['jpg', 'jpeg'],
                        'image/png' => ['png'],
                        'image/webp' => ['webp'],
                        default => [],
                    };

                    if (! in_array($extension, $allowedExtensions, true)) {
                        $fail('The picture extension must match its actual image content. Use JPG/JPEG, PNG or WebP.');
                    }
                },
            ],
            'photo_alt' => ['nullable', 'string', 'max:160'],

            // Portfolio identity. These may be cleared intentionally; the
            // public views hide whatever is empty instead of restoring a
            // configured default.
            'name' => ['nullable', 'string', 'max:80'],
            'role' => ['nullable', 'string', 'max:80'],
            'hero_label' => ['nullable', 'string', 'max:80'],
            'hero_headline' => ['nullable', 'string', 'max:80'],
            'hero_lead' => ['nullable', 'string', 'max:400'],
            'availability' => ['nullable', 'string', 'max:120'],

            // Contact details: hidden from the interface while empty.
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'location' => ['nullable', 'string', 'max:120'],

            // Social links: hidden from the interface while empty.
            'github' => ['nullable', 'url', 'max:2048'],
            'linkedin' => ['nullable', 'url', 'max:2048'],
            'x' => ['nullable', 'url', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.image' => 'The picture must be an image file.',
            'photo.mimetypes' => 'The picture must be a valid JPG, JPEG, PNG or WebP image.',
            'photo.extensions' => 'The picture file extension must be JPG, JPEG, PNG or WebP.',
            'photo.max' => 'The picture must not be larger than '.app(ProfileImageService::class)->maximumUploadLabel().'.',
            'photo.uploaded' => 'The picture could not be uploaded. It may exceed the server upload limit; choose a smaller image.',
            'github.url' => 'The GitHub link must be a valid URL (for example https://github.com/you).',
            'linkedin.url' => 'The LinkedIn link must be a valid URL (for example https://www.linkedin.com/in/you).',
            'x.url' => 'The X link must be a valid URL (for example https://x.com/you).',
        ];
    }
}
