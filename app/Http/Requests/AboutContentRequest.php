<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for the About page content.
 *
 * Structured lists arrive as plain text from one textarea each; the
 * controller turns them into arrays with App\Support\ContentLists.
 */
class AboutContentRequest extends FormRequest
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

            'story_eyebrow' => ['nullable', 'string', 'max:60'],
            'story_title' => ['nullable', 'string', 'max:160'],
            'story_paragraphs' => ['nullable', 'string', 'max:12000'],
            'facts' => ['nullable', 'string', 'max:4000'],
            'education' => ['nullable', 'string', 'max:2000'],
            'courses' => ['nullable', 'string', 'max:4000'],

            'journey_eyebrow' => ['nullable', 'string', 'max:60'],
            'journey_title' => ['nullable', 'string', 'max:160'],
            'journey_lead' => ['nullable', 'string', 'max:600'],
            'journey_link_label' => ['nullable', 'string', 'max:80'],

            'principles_eyebrow' => ['nullable', 'string', 'max:60'],
            'principles_title' => ['nullable', 'string', 'max:160'],
            'principles_lead' => ['nullable', 'string', 'max:600'],
            'principles' => ['nullable', 'string', 'max:12000'],

            'focus_eyebrow' => ['nullable', 'string', 'max:60'],
            'focus_title' => ['nullable', 'string', 'max:160'],
            'focus_lead' => ['nullable', 'string', 'max:600'],
            'focus_items' => ['nullable', 'string', 'max:6000'],

            'cta_title' => ['nullable', 'string', 'max:160'],
            'cta_lead' => ['nullable', 'string', 'max:600'],

            'preview_eyebrow' => ['nullable', 'string', 'max:60'],
            'preview_title' => ['nullable', 'string', 'max:180'],
            'preview_paragraphs' => ['nullable', 'string', 'max:6000'],
            'preview_stats' => ['nullable', 'string', 'max:1000'],
            'preview_journey_label' => ['nullable', 'string', 'max:80'],
            'preview_contact_label' => ['nullable', 'string', 'max:80'],
        ];
    }
}
