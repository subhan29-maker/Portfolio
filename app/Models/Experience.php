<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A timeline entry shown on the homepage and the About page.
 *
 * Dates are optional because the existing portfolio content was honest about
 * not having exact periods. The accessor keeps date formatting out of Blade.
 */
class Experience extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'step',
        'title',
        'company',
        'description',
        'start_date',
        'end_date',
        'is_current',
        'sort_order',
        'is_enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * A human-readable period, or an empty string when no dates are known.
     */
    public function period(): string
    {
        $start = $this->start_date instanceof Carbon ? $this->start_date->format('M Y') : null;
        $end = $this->end_date instanceof Carbon ? $this->end_date->format('M Y') : null;

        if ($this->is_current) {
            return $start !== null ? $start.' — Present' : 'Present';
        }

        if ($start !== null && $end !== null) {
            return $start.' — '.$end;
        }

        if ($start !== null) {
            return 'From '.$start;
        }

        if ($end !== null) {
            return 'Until '.$end;
        }

        return '';
    }
}
