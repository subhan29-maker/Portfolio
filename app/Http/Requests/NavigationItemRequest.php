<?php

namespace App\Http\Requests;

use App\Models\NavigationItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NavigationItemRequest extends FormRequest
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
            'label' => ['nullable', 'string', 'max:60'],
            'route_name' => ['required', Rule::in(array_keys(NavigationItem::ROUTES))],
            'section' => ['nullable', Rule::in(array_keys(NavigationItem::SECTIONS))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_enabled' => ['sometimes', 'boolean'],
            'show_desktop' => ['sometimes', 'boolean'],
            'show_mobile' => ['sometimes', 'boolean'],
        ];
    }
}
