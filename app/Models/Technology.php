<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One editable technology or skill object.
 *
 * A record can appear in the public marquees, as a floating object in the
 * hero, or both. Nothing here is rendered unless is_enabled is true, so the
 * dashboard can keep unfinished entries around without exposing them.
 */
class Technology extends Model
{
    public const KINDS = [
        'technology' => 'Technology',
        'skill' => 'Skill',
    ];

    public const SIZES = [
        'sm' => 'Small',
        'md' => 'Medium',
        'lg' => 'Large',
    ];

    public const ANIMATIONS = [
        'none' => 'Still',
        'float' => 'Float',
        'drift' => 'Drift',
        'pulse' => 'Pulse',
        'orbit' => 'Orbit',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'kind',
        'description',
        'icon',
        'image_path',
        'link_url',
        'sort_order',
        'is_enabled',
        'show_in_marquee',
        'is_floating',
        'size',
        'position_x',
        'position_y',
        'animation',
        'animation_delay',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
            'show_in_marquee' => 'boolean',
            'is_floating' => 'boolean',
            'position_x' => 'integer',
            'position_y' => 'integer',
            'animation_delay' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $technology): void {
            if (blank($technology->slug)) {
                $technology->slug = static::uniqueSlug((string) $technology->name, $technology->id);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = (string) Str::slug($name) ?: 'technology';
        $slug = $base;
        $suffix = 1;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeMarquee(Builder $query): Builder
    {
        return $query->where('show_in_marquee', true);
    }

    public function scopeFloating(Builder $query): Builder
    {
        return $query->where('is_floating', true);
    }

    public function imageUrl(bool $absolute = true): ?string
    {
        return MediaUrl::url($this->image_path, $absolute);
    }

    public function iconName(): string
    {
        $icon = trim((string) $this->icon);

        return $icon !== '' ? $icon : 'sparkle';
    }

    public function sizeClass(): string
    {
        return array_key_exists((string) $this->size, self::SIZES) ? (string) $this->size : 'md';
    }

    public function animationClass(): string
    {
        return array_key_exists((string) $this->animation, self::ANIMATIONS) ? (string) $this->animation : 'float';
    }

    /**
     * The shape the public views and the admin preview consume.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => (string) $this->name,
            'slug' => (string) $this->slug,
            'kind' => (string) $this->kind,
            'description' => (string) ($this->description ?? ''),
            'icon' => $this->iconName(),
            'has_icon' => filled($this->icon),
            'image_path' => $this->image_path,
            'image' => $this->imageUrl(false),
            'link' => filled($this->link_url) ? (string) $this->link_url : null,
            'size' => $this->sizeClass(),
            'position_x' => (int) $this->position_x,
            'position_y' => (int) $this->position_y,
            'animation' => $this->animationClass(),
            'animation_delay' => (int) $this->animation_delay,
            'is_floating' => (bool) $this->is_floating,
            'show_in_marquee' => (bool) $this->show_in_marquee,
        ];
    }
}
