<?php

namespace App\Http\Requests;

use App\Support\PortfolioContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for the Home / Hero screen.
 *
 * The hero shares the profile details stored by Profile & settings, so a
 * focused save only touches the fields shown here.
 */
class HomeContentRequest extends FormRequest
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
            'role' => ['nullable', 'string', 'max:80'],
            'hero_label' => ['nullable', 'string', 'max:80'],
            'hero_headline' => ['nullable', 'string', 'max:80'],
            'hero_lead' => ['nullable', 'string', 'max:400'],
            'availability' => ['nullable', 'string', 'max:120'],
            'hero_primary_label' => ['nullable', 'string', 'max:60'],
            'hero_primary_target' => ['required', Rule::in(array_keys(PortfolioContent::TARGETS))],
            'hero_secondary_label' => ['nullable', 'string', 'max:60'],
            'hero_secondary_target' => ['required', Rule::in(array_keys(PortfolioContent::TARGETS))],
        ];
    }
}
