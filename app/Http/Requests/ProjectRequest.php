<?php

namespace App\Http\Requests;

use App\Enums\ProjectLiveStatus;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Rules\ValidImageFile;
use App\Support\UploadLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation for creating and updating a project.
 *
 * Shared by store() and update(); the unique-slug rule ignores the project
 * currently being edited. Image rules check the real file content and use the
 * smaller of the application ceiling and the PHP runtime ceiling.
 */
class ProjectRequest extends FormRequest
{
    public const MAX_IMAGE_KILOBYTES = 4096;

    public const MAX_GALLERY_IMAGES = 12;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $imageMaxKilobytes = app(UploadLimit::class)->kilobytes(self::MAX_IMAGE_KILOBYTES);

        return [
            'title' => ['nullable', 'string', 'max:150'],
            'slug' => [
                'nullable', 'string', 'max:180', 'alpha_dash',
                Rule::unique('projects', 'slug')->ignore($project?->id),
            ],
            'summary' => ['nullable', 'string', 'max:300'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            'problem' => ['nullable', 'string', 'max:2000'],
            'purpose' => ['nullable', 'string', 'max:2000'],
            'features' => ['nullable', 'string', 'max:4000'],
            'highlights' => ['nullable', 'string', 'max:4000'],
            'contribution' => ['nullable', 'string', 'max:4000'],
            'role' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'string', 'max:20'],
            'technologies' => ['nullable', 'string', 'max:1000'],
            'category' => ['nullable', 'string', 'max:80'],
            'live_demo_url' => ['nullable', 'url:http,https', 'max:2048'],
            'live_status' => ['sometimes', 'required', Rule::enum(ProjectLiveStatus::class)],
            'repository_url' => ['nullable', 'url:http,https', 'max:2048'],
            'is_featured' => ['nullable', 'boolean'],
            'is_demo' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],

            'cover_image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'extensions:jpg,jpeg,png,webp',
                'max:'.$imageMaxKilobytes,
                new ValidImageFile,
            ],
            'remove_cover' => ['nullable', 'boolean'],

            'gallery' => ['nullable', 'array', 'max:'.self::MAX_GALLERY_IMAGES],
            'gallery.*' => [
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'extensions:jpg,jpeg,png,webp',
                'max:'.$imageMaxKilobytes,
                new ValidImageFile,
            ],
            'gallery_alt' => ['nullable', 'array'],
            'gallery_alt.*' => ['nullable', 'string', 'max:160'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string'],
        ];
    }

    /**
     * The per-request limit is not enough: an update can keep existing images
     * and append new ones, so validate the gallery size it will actually store.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasGalleryError = collect($validator->errors()->keys())
                    ->contains(fn (string $key) => str_starts_with($key, 'gallery')
                        || str_starts_with($key, 'remove_gallery'));

                if ($hasGalleryError) {
                    return;
                }

                $project = $this->route('project');

                if (! $project instanceof Project) {
                    return;
                }

                $existing = (array) ($project->gallery ?? []);
                $removed = (array) $this->input('remove_gallery', []);
                $remaining = array_values(array_diff($existing, $removed));
                $total = count($remaining) + count((array) $this->file('gallery', []));

                if ($total > self::MAX_GALLERY_IMAGES) {
                    $validator->errors()->add(
                        'gallery',
                        'A project can have at most '.self::MAX_GALLERY_IMAGES.' gallery images.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover_image.image' => 'The cover must be an image file.',
            'cover_image.mimes' => 'The cover must be a JPG, PNG or WebP image.',
            'cover_image.max' => 'The cover image must not be larger than the upload limit.',
            'gallery.max' => 'A project can have at most '.self::MAX_GALLERY_IMAGES.' gallery images per upload.',
            'gallery.*.image' => 'Every gallery file must be an image.',
            'gallery.*.mimes' => 'Gallery images must be JPG, PNG or WebP files.',
            'gallery.*.max' => 'Each gallery image must not be larger than the upload limit.',
            'gallery_alt.*.max' => 'A gallery image description must not be longer than 160 characters.',
            'live_demo_url.url' => 'The live demo URL must be a valid URL (for example https://example.com).',
            'repository_url.url' => 'The repository URL must be a valid URL (for example https://github.com/you/repo).',
        ];
    }
}
