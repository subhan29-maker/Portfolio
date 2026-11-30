<?php

namespace App\Portfolio;

use App\Enums\ProjectLiveStatus;
use Illuminate\Support\Carbon;

/**
 * A single portfolio project, as the public pages read it.
 *
 * The dashboard stores projects in the database; `ProjectRepository` maps each
 * row onto this shape so the public controllers and views never depend on
 * storage details.
 */
final readonly class Project
{
    /**
     * @param  list<string>  $features
     * @param  list<string>  $highlights
     * @param  list<string>  $technologies
     * @param  list<array{src: string, alt: string}>  $gallery
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $tagline,
        public string $summary,
        public string $overview,
        public ?string $problem,
        public ?string $purpose,
        public array $features,
        public array $highlights,
        public array $technologies,
        public ?string $contribution,
        public string $cover,
        public array $gallery,
        public ?string $demoUrl,
        public ?string $repoUrl,
        public ?string $year,
        public ?string $role,
        public bool $isDemo,
        public ProjectLiveStatus $liveStatus = ProjectLiveStatus::Automatic,
        public ?string $updatedAt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $liveStatus = $data['liveStatus'] ?? $data['live_status'] ?? null;

        if (! $liveStatus instanceof ProjectLiveStatus) {
            $liveStatus = ProjectLiveStatus::tryFrom((string) $liveStatus) ?? ProjectLiveStatus::Automatic;
        }

        return new self(
            slug: (string) $data['slug'],
            title: (string) $data['title'],
            tagline: (string) ($data['tagline'] ?? ''),
            summary: (string) ($data['summary'] ?? ''),
            overview: (string) ($data['overview'] ?? ''),
            problem: filled($data['problem'] ?? null) ? (string) $data['problem'] : null,
            purpose: filled($data['purpose'] ?? null) ? (string) $data['purpose'] : null,
            features: array_values(array_filter((array) ($data['features'] ?? []))),
            highlights: array_values(array_filter((array) ($data['highlights'] ?? []))),
            technologies: array_values(array_filter((array) ($data['technologies'] ?? []))),
            contribution: filled($data['contribution'] ?? null) ? (string) $data['contribution'] : null,
            cover: (string) ($data['cover'] ?? ''),
            gallery: array_values((array) ($data['gallery'] ?? [])),
            demoUrl: filled($data['demo_url'] ?? null) ? (string) $data['demo_url'] : null,
            repoUrl: filled($data['repo_url'] ?? null) ? (string) $data['repo_url'] : null,
            year: filled($data['year'] ?? null) ? (string) $data['year'] : null,
            role: filled($data['role'] ?? null) ? (string) $data['role'] : null,
            isDemo: (bool) ($data['is_demo'] ?? false),
            liveStatus: $liveStatus,
            updatedAt: filled($data['updated_at'] ?? null)
                ? Carbon::parse($data['updated_at'])->toAtomString()
                : null,
        );
    }

    /**
     * Images shown on the detail page: the cover followed by any extra shots.
     *
     * @return list<array{src: string, alt: string}>
     */
    public function galleryWithCover(): array
    {
        return [
            ['src' => $this->cover, 'alt' => $this->title.' — project screenshot'],
            ...$this->gallery,
        ];
    }

    public function isLive(): bool
    {
        return $this->liveStatus->isLive(filled($this->demoUrl));
    }

    public function liveStatusLabel(): string
    {
        return $this->isLive() ? 'Live' : 'Live Not Yet';
    }

    /**
     * A manual Live project can be marked live without a URL to link to.
     */
    public function hasLiveLink(): bool
    {
        return $this->isLive() && filled($this->demoUrl);
    }

    public function hasExternalLinks(): bool
    {
        return $this->hasLiveLink() || filled($this->repoUrl);
    }
}
