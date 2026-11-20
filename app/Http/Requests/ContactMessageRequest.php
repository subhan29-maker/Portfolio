<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    /**
     * The contact form is public, so there is nothing to authorize here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'string', 'email:rfc', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{4,29}$/'],
            'subject' => ['required', 'string', 'min:3', 'max:140'],
            'budget' => ['nullable', 'string', 'max:40', 'not_regex:/[<>\x00-\x1F\x7F]/u'],
            'custom_budget' => ['nullable', 'string', 'max:40', 'not_regex:/[<>\x00-\x1F\x7F]/u'],
            'message' => ['required', 'string', 'min:20', 'max:2000'],

            // Honeypot: hidden from people, tempting to bots. Must stay empty.
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a phone number using digits, spaces, or + ( ) - . characters.',
            'message.min' => 'Please tell me a little more — at least :min characters.',
            'website.prohibited' => 'This submission could not be processed.',
            'budget.max' => 'Please keep the budget range to :max characters or fewer.',
            'budget.not_regex' => 'Please use normal text, numbers, currency symbols or separators for the budget range.',
            'custom_budget.max' => 'Please keep the custom budget range to :max characters or fewer.',
            'custom_budget.not_regex' => 'Please use normal text, numbers, currency symbols or separators for the custom range.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'name',
            'email' => 'email address',
            'phone' => 'phone number',
            'subject' => 'subject',
            'budget' => 'budget range',
            'custom_budget' => 'custom budget range',
            'message' => 'message',
        ];
    }

    /**
     * Normalise input before it is validated.
     */
    protected function prepareForValidation(): void
    {
        $customBudget = $this->input('custom_budget');

        if (is_string($customBudget)) {
            $customBudget = preg_replace('/\s+/u', ' ', trim($customBudget));
            $customBudget = is_string($customBudget) && $customBudget !== '' ? $customBudget : null;
        }

        $budget = $this->input('budget');

        if (is_string($budget)) {
            $budget = preg_replace('/\s+/u', ' ', trim($budget));
            $budget = is_string($budget) && $budget !== '' ? $budget : null;
        }

        // Accept submissions from a form version that still used the custom sentinel.
        if ($budget === 'custom' && $this->exists('custom_budget')) {
            $budget = $customBudget;
        }

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
            'phone' => is_string($this->input('phone')) && trim($this->input('phone')) !== ''
                ? trim($this->input('phone'))
                : null,
            'subject' => is_string($this->input('subject')) ? trim($this->input('subject')) : $this->input('subject'),
            'budget' => $budget,
            'custom_budget' => $customBudget,
        ]);
    }
}
