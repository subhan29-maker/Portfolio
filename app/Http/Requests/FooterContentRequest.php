<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the footer identity and contact links.
 *
 * These values are the same profile fields used elsewhere, so the footer
 * screen saves a subset instead of creating a second copy.
 */
class FooterContentRequest extends FormRequest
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
            'name' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:190'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
        ];
    }
}
