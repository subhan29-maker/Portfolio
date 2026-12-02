<?php

namespace App\Http\Requests;

use App\Rules\ValidImageFile;
use App\Support\UploadLimit;
use Illuminate\Foundation\Http\FormRequest;

class MediaUploadRequest extends FormRequest
{
    public const MAX_IMAGE_KILOBYTES = 4096;

    public const MAX_FILES = 20;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKilobytes = app(UploadLimit::class)->kilobytes(self::MAX_IMAGE_KILOBYTES);

        return [
            'name' => ['nullable', 'string', 'max:150'],
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => [
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'extensions:jpg,jpeg,png,webp',
                'max:'.$maxKilobytes,
                new ValidImageFile,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'files.required' => 'Choose at least one image to upload.',
            'files.max' => 'Upload at most '.self::MAX_FILES.' images at a time.',
            'files.*.image' => 'Every file must be an image.',
            'files.*.mimes' => 'Images must be JPG, PNG or WebP files.',
            'files.*.max' => 'Each image must not be larger than the upload limit.',
        ];
    }
}
