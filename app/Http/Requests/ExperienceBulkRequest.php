<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation for the inline experience editor.
 */
class ExperienceBulkRequest extends FormRequest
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
            'entries' => ['nullable', 'array'],
            'entries.*.id' => ['required', 'integer', 'distinct', Rule::exists('experiences', 'id')],
            'entries.*.step' => ['nullable', 'string', 'max:80'],
            'entries.*.title' => ['nullable', 'string', 'max:160'],
            'entries.*.company' => ['nullable', 'string', 'max:120'],
            'entries.*.start_date' => ['nullable', 'date'],
            'entries.*.end_date' => ['nullable', 'date'],
            'entries.*.is_current' => ['required', 'boolean'],
            'entries.*.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'entries.*.is_enabled' => ['required', 'boolean'],
        ];
    }

    /**
     * Compare each row's dates against its own start date.
     *
     * Laravel's wildcard replacement cannot resolve a sibling wildcard inside
     * after_or_equal, so the per-row comparison is explicit.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $entries = $this->input('entries');

                if (! is_array($entries)) {
                    return;
                }

                foreach ($entries as $key => $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }

                    $start = $entry['start_date'] ?? null;
                    $end = $entry['end_date'] ?? null;

                    if (! is_string($start) || ! is_string($end) || $start === '' || $end === '') {
                        continue;
                    }

                    try {
                        $startDate = Carbon::parse($start);
                        $endDate = Carbon::parse($end);
                    } catch (\Throwable) {
                        continue;
                    }

                    if ($endDate->lt($startDate)) {
                        $validator->errors()->add(
                            "entries.{$key}.end_date",
                            'The end date must be after or equal to the start date.',
                        );
                    }
                }
            },
        ];
    }
}
