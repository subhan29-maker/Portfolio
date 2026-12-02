<?php

namespace App\Http\Requests;

use App\Models\Technology;
use App\Rules\ValidImageFile;
use App\Support\UploadLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TechnologyRequest extends FormRequest
{
    public const MAX_IMAGE_KILOBYTES = 2048;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $technology = $this->route('technology');
        $maxKilobytes = app(UploadLimit::class)->kilobytes(self::MAX_IMAGE_KILOBYTES);

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => [
                'nullable', 'string', 'max:80', 'alpha_dash',
                Rule::unique('technologies', 'slug')->ignore($technology?->id),
            ],
            'kind' => ['required', Rule::in(array_keys(Technology::KINDS))],
            'description' => ['nullable', 'string', 'max:300'],
            'icon' => ['nullable', 'string', 'max:40', 'alpha_dash'],
            'link_url' => ['nullable', 'url:http,https', 'max:2048'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'is_enabled' => ['sometimes', 'boolean'],
            'show_in_marquee' => ['sometimes', 'boolean'],
            'is_floating' => ['sometimes', 'boolean'],
            'size' => ['required', Rule::in(array_keys(Technology::SIZES))],
            'position_x' => ['required', 'integer', 'min:0', 'max:100'],
            'position_y' => ['required', 'integer', 'min:0', 'max:100'],
            'animation' => ['required', Rule::in(array_keys(Technology::ANIMATIONS))],
            'animation_delay' => ['required', 'integer', 'min:0', 'max:20000'],

            'image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'extensions:jpg,jpeg,png,webp',
                'max:'.$maxKilobytes,
                new ValidImageFile,
            ],
            'remove_image' => ['nullable', 'boolean'],
            'library_image' => ['nullable', 'string', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Give the object a name.',
            'image.image' => 'The uploaded logo must be an image.',
            'image.mimes' => 'The uploaded logo must be a JPG, PNG or WebP image.',
            'image.max' => 'The uploaded logo must not be larger than the upload limit.',
            'link_url.url' => 'The link must be a valid URL (for example https://example.com).',
        ];
    }
}
