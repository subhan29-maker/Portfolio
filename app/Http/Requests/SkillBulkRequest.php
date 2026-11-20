<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for the inline skills editor on the skills index.
 *
 * The index saves every visible category and skill in one request so the page
 * has a single, predictable Save Changes action. Full detail editing still
 * happens on the dedicated create/edit screens.
 */
class SkillBulkRequest extends FormRequest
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
            'categories' => ['nullable', 'array'],
            'categories.*.id' => ['required', 'integer', 'distinct', Rule::exists('skill_categories', 'id')],
            'categories.*.name' => ['nullable', 'string', 'max:80'],
            'categories.*.summary' => ['nullable', 'string', 'max:300'],
            'categories.*.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'categories.*.is_enabled' => ['required', 'boolean'],

            'skills' => ['nullable', 'array'],
            'skills.*.id' => ['required', 'integer', 'distinct', Rule::exists('skills', 'id')],
            'skills.*.skill_category_id' => ['required', 'integer', Rule::exists('skill_categories', 'id')],
            'skills.*.name' => ['nullable', 'string', 'max:80'],
            'skills.*.description' => ['nullable', 'string', 'max:500'],
            'skills.*.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'skills.*.is_enabled' => ['required', 'boolean'],
        ];
    }
}
