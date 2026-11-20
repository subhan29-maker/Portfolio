<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/**
 * One item in the public header navigation.
 *
 * A route plus an optional section keeps every link real: page links resolve
 * through Laravel's named routes, and section links resolve to a known anchor
 * on the home page.
 */
class NavigationItem extends Model
{
    use HasFactory;

    public const ROUTES = [
        'home' => 'Home page',
        'about' => 'About page',
        'skills' => 'Skills page',
        'projects.index' => 'Projects page',
        'contact' => 'Contact page',
    ];

    public const SECTIONS = [
        'home' => 'Home hero',
        'about' => 'About preview',
        'skills' => 'Skills band',
        'experience' => 'Experience timeline',
        'projects' => 'Selected projects',
        'contact' => 'Contact section',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'label',
        'route_name',
        'section',
        'sort_order',
        'is_enabled',
        'show_desktop',
        'show_mobile',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
            'show_desktop' => 'boolean',
            'show_mobile' => 'boolean',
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

    public function scopeDesktop(Builder $query): Builder
    {
        return $query->where('show_desktop', true);
    }

    public function scopeMobile(Builder $query): Builder
    {
        return $query->where('show_mobile', true);
    }

    /**
     * The public URL for this item, with a safe home-page fallback if an
     * editor ever saved a route that no longer exists.
     */
    public function url(): string
    {
        if (filled($this->section)) {
            return route('home').'#'.$this->section;
        }

        return Route::has($this->route_name)
            ? route($this->route_name)
            : route('home');
    }
}
