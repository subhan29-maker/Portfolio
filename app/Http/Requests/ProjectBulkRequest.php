<?php

namespace App\Http\Requests;

use App\Enums\ProjectLiveStatus;
use App\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for the inline project library editor.
 *
 * Media, URLs and long-form story fields remain on the dedicated project edit
 * screen; the list saves the fields that make sense to scan and update there.
 */
class ProjectBulkRequest extends FormRequest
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
        return [
            'projects' => ['nullable', 'array'],
            'projects.*.id' => ['required', 'integer', 'distinct', Rule::exists('projects', 'id')],
            'projects.*.title' => ['nullable', 'string', 'max:150'],
            'projects.*.summary' => ['nullable', 'string', 'max:300'],
            'projects.*.status' => ['required', Rule::enum(ProjectStatus::class)],
            'projects.*.live_status' => ['sometimes', 'required', Rule::enum(ProjectLiveStatus::class)],
            'projects.*.is_featured' => ['required', 'boolean'],
            'projects.*.sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
        ];
    }
}
