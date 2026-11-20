<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the Contact page and homepage contact section copy.
 */
class ContactContentRequest extends FormRequest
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
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'index' => ['nullable', 'string', 'max:2'],
            'title' => ['nullable', 'string', 'max:180'],
            'lead' => ['nullable', 'string', 'max:600'],
            'meta' => ['nullable', 'string', 'max:160'],

            'channels_eyebrow' => ['nullable', 'string', 'max:60'],
            'channels_title' => ['nullable', 'string', 'max:160'],
            'hints_title' => ['nullable', 'string', 'max:160'],
            'hints_items' => ['nullable', 'string', 'max:4000'],

            'form_eyebrow' => ['nullable', 'string', 'max:60'],
            'form_title' => ['nullable', 'string', 'max:160'],
            'form_lead' => ['nullable', 'string', 'max:600'],

            'home_eyebrow' => ['nullable', 'string', 'max:60'],
            'home_title' => ['nullable', 'string', 'max:160'],
            'home_lead' => ['nullable', 'string', 'max:600'],
            'home_form_eyebrow' => ['nullable', 'string', 'max:60'],
            'home_form_title' => ['nullable', 'string', 'max:160'],
            'home_form_lead' => ['nullable', 'string', 'max:600'],
        ];
    }
}
