<?php

namespace App\Portfolio;

use App\Models\Project as ProjectModel;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

/**
 * Provides the portfolio projects.
 *
 * The database is the single source of truth: only published projects are
 * handed to the public pages, in the same display order the admin sees
 * (the explicit "sort position" field, then creation order). Rows are mapped
 * onto the immutable project shape the Blade views expect, and the whole list
 * is resolved once per request so the index page, related projects and the
 * detail page do no repeated work.
 */
final class ProjectRepository
{
    /** @var Collection<int, Project>|null */
    private ?Collection $projects = null;

    /**
     * Drop the per-request list so the next read sees a saved project change.
     *
     * The repository is a singleton for the life of one application instance.
     * Model events call this after any project write, which keeps the public
     * pages correct in long-lived workers and in tests that reuse the app.
     */
    public function flush(): void
    {
        $this->projects = null;
    }

    /**
     * @return Collection<int, Project>
     */
    public function all(): Collection
    {
        return $this->projects ??= ProjectModel::query()
            ->published()
            ->ordered()
            ->get()
            ->map(fn (ProjectModel $project) => $this->toProject($project))
            ->values();
    }

    /**
     * Look a published project up by its public URL slug.
     *
     * Draft and unpublished projects behave exactly like unknown slugs: the
     * caller gets a ModelNotFoundException, which Laravel renders as a 404.
     *
     * @throws ModelNotFoundException
     */
    public function findOrFail(string $slug): Project
    {
        $found = $this->all()->firstWhere('slug', $slug);

        if ($found instanceof Project) {
            return $found;
        }

        throw (new ModelNotFoundException)->setModel(ProjectModel::class, [$slug]);
    }

    /**
     * @return Collection<int, Project>
     */
    public function take(int $limit): Collection
    {
        return $this->all()->take($limit);
    }

    /**
     * Projects that share at least one technology with the given project.
     *
     * @return Collection<int, Project>
     */
    public function related(Project $project, int $limit = 3): Collection
    {
        return $this->all()
            ->reject(fn (Project $candidate) => $candidate->slug === $project->slug)
            ->sortByDesc(fn (Project $candidate) => count(array_intersect($candidate->technologies, $project->technologies)))
            ->take($limit)
            ->values();
    }

    /**
     * True while every listed project is still a demo placeholder.
     */
    public function onlyContainsDemoProjects(): bool
    {
        return $this->all()->isNotEmpty() && $this->all()->every(fn (Project $project) => $project->isDemo);
    }

    /**
     * Map a database row onto the shape the views use.
     */
    private function toProject(ProjectModel $project): Project
    {
        $storedAlts = (array) ($project->gallery_alt ?? []);

        $gallery = collect((array) ($project->gallery ?? []))
            ->filter(fn ($path) => is_string($path) && filled($path))
            ->map(function (string $path, int $index) use ($project, $storedAlts): ?array {
                $src = MediaUrl::url($path, false);

                if ($src === null || $src === '') {
                    return null;
                }

                // An editor's empty description is authoritative. Only images
                // with no saved description get the generated fallback.
                return [
                    'src' => $src,
                    'alt' => array_key_exists($index, $storedAlts)
                        ? trim((string) $storedAlts[$index])
                        : $project->title.' — screenshot '.($index + 2),
                ];
            })
            ->filter()
            ->values()
            ->all();

        return new Project(
            slug: $project->slug,
            title: $project->title,
            tagline: filled($project->tagline) ? (string) $project->tagline : (string) $project->summary,
            summary: (string) $project->summary,
            overview: (string) $project->description,
            problem: $project->problem,
            purpose: $project->purpose,
            features: array_values((array) ($project->features ?? [])),
            highlights: array_values((array) ($project->highlights ?? [])),
            technologies: array_values((array) ($project->technologies ?? [])),
            contribution: $project->contribution,
            cover: (string) $project->coverUrl(false),
            gallery: $gallery,
            demoUrl: $project->live_demo_url,
            repoUrl: $project->repository_url,
            year: $project->year,
            role: $project->role,
            isDemo: $project->isDemo(),
            liveStatus: $project->liveStatus(),
            updatedAt: $project->updated_at?->toAtomString(),
        );
    }
}
