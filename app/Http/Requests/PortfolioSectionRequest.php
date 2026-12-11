<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the portfolio section heading managed beside the project
 * library. The heading is homepage copy, but it belongs with the work it
 * introduces, so it is edited on the Projects screen.
 */
class PortfolioSectionRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:180'],
        ];
    }
}
