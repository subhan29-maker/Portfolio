<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for the inline navigation editor.
 */
class NavigationBulkRequest extends FormRequest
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
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required', 'integer', 'distinct', Rule::exists('navigation_items', 'id')],
            'items.*.label' => ['nullable', 'string', 'max:60'],
            'items.*.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'items.*.is_enabled' => ['required', 'boolean'],
            'items.*.show_desktop' => ['required', 'boolean'],
            'items.*.show_mobile' => ['required', 'boolean'],
        ];
    }
}
