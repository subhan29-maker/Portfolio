<?php

namespace App\Models;

use App\Enums\ProjectLiveStatus;
use App\Enums\ProjectStatus;
use App\Portfolio\ProjectRepository;
use App\Support\MediaUrl;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A portfolio project as stored by this application.
 *
 * The public website reads these rows through App\Portfolio\ProjectRepository,
 * which maps them onto the immutable project shape the Blade views expect.
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'summary',
        'tagline',
        'description',
        'problem',
        'purpose',
        'features',
        'highlights',
        'contribution',
        'role',
        'year',
        'technologies',
        'category',
        'live_demo_url',
        'live_status',
        'repository_url',
        'is_featured',
        'is_demo',
        'status',
        'cover_image',
        'gallery',
        'gallery_alt',
        'sort_order',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'technologies' => 'array',
            'features' => 'array',
            'highlights' => 'array',
            'gallery' => 'array',
            'gallery_alt' => 'array',
            'is_featured' => 'boolean',
            'is_demo' => 'boolean',
            'status' => ProjectStatus::class,
            'live_status' => ProjectLiveStatus::class,
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $project): void {
            if (blank($project->slug)) {
                $project->slug = static::uniqueSlug((string) $project->title, $project->id);
            }

            if ($project->status === ProjectStatus::Published && blank($project->published_at)) {
                $project->published_at = now();
            }
        });

        static::saved(fn () => app(ProjectRepository::class)->flush());
        static::deleted(fn () => app(ProjectRepository::class)->flush());
    }

    /**
     * Generate a URL-safe slug that is guaranteed to be unique in the table.
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = (string) str($title)->slug() ?: 'project';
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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /*
    |--------------------------------------------------------------------------
    | Query scopes
    |--------------------------------------------------------------------------
    */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::Published);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::Draft);
    }

    public function scopeUnpublished(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::Unpublished);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * The order visitors see: the explicit display position, falling back to
     * creation order for projects that have never been positioned.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isPublished(): bool
    {
        return $this->status === ProjectStatus::Published;
    }

    public function isFeatured(): bool
    {
        return (bool) $this->is_featured;
    }

    public function isDemo(): bool
    {
        return (bool) $this->is_demo;
    }

    /**
     * The saved mode, with a safe fallback for rows written before this field.
     */
    public function liveStatus(): ProjectLiveStatus
    {
        return $this->live_status ?? ProjectLiveStatus::Automatic;
    }

    public function isLive(): bool
    {
        return $this->liveStatus()->isLive(filled($this->live_demo_url));
    }

    public function liveStatusLabel(): string
    {
        return $this->isLive() ? 'Live' : 'Live Not Yet';
    }

    /**
     * Resolve a stored media path to a URL for the current request host.
     *
     * Both public-disk uploads and legacy public-root assets are supported.
     * Absolute and protocol-relative URLs are rejected because managed media
     * is local, and blank values stay blank so callers can distinguish "no
     * image" from a missing file.
     */
    protected function mediaUrl(?string $path, bool $absolute = true): ?string
    {
        return MediaUrl::url($path, $absolute);
    }

    public function coverUrl(bool $absolute = true): ?string
    {
        return $this->mediaUrl($this->cover_image, $absolute);
    }

    /**
     * @return list<string>
     */
    public function galleryUrls(bool $absolute = true): array
    {
        $urls = [];

        foreach ((array) ($this->gallery ?? []) as $path) {
            if (is_string($path) && ($url = $this->mediaUrl($path, $absolute))) {
                $urls[] = $url;
            }
        }

        return $urls;
    }
}
