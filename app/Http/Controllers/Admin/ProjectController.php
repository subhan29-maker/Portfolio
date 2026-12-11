<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectLiveStatus;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\PortfolioSectionRequest;
use App\Http\Requests\ProjectBulkRequest;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Services\MediaLibraryService;
use App\Services\ProjectMediaService;
use App\Support\PortfolioContent;
use App\Support\UploadLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class ProjectController extends Controller
{
    use ReordersRecords;

    public function __construct(
        private ProjectMediaService $media,
        private MediaLibraryService $library,
        private UploadLimit $uploadLimit,
        private PortfolioContent $content,
    ) {}

    /**
     * Paginated, filterable project list.
     */
    public function index(Request $request): View
    {
        $projects = Project::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->input('q').'%';

                $query->where(fn ($inner) => $inner
                    ->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term)
                    ->orWhere('category', 'like', $term));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('category'), fn ($query) => $query->where('category', $request->input('category')))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.projects.index', [
            'projects' => $projects,
            'categories' => Project::query()
                ->whereNotNull('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'nextSortOrder' => $this->nextSortOrder(),
            'work' => $this->content->work(),
        ]);
    }

    /**
     * Save the heading that introduces the selected work on the homepage.
     */
    public function updateSection(PortfolioSectionRequest $request): RedirectResponse
    {
        $this->content->saveWork([
            'title' => (string) $request->validated('title'),
        ]);

        return redirect()
            ->route('admin.projects.index')
            ->with('status', 'The portfolio section title was updated.')
            ->with('saved', true);
    }

    public function create(): View
    {
        return view('admin.projects.create', [
            'project' => null,
            'nextSortOrder' => $this->nextSortOrder(),
            ...$this->imageViewData(),
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $data = $this->validatedAttributes($request);
        $stagedPaths = [];

        try {
            if ($request->hasFile('cover_image')) {
                $file = $request->file('cover_image');
                $data['cover_image'] = $this->media->storeCover($file);
                $stagedPaths[] = $data['cover_image'];
                $this->catalogue($file, $data['cover_image'], $request);
            }

            if ($request->hasFile('gallery')) {
                $files = collect($request->file('gallery'))
                    ->map(function (UploadedFile $file) use (&$stagedPaths, $request): string {
                        $path = $this->media->storeGalleryImage($file);
                        $stagedPaths[] = $path;
                        $this->catalogue($file, $path, $request);

                        return $path;
                    })
                    ->values()
                    ->all();

                $data['gallery'] = $files;
                $data['gallery_alt'] = $this->submittedGalleryAlts($request, array_keys($files));
            }

            // The record is committed before uploads are considered final. If
            // the insert fails, staged files are rolled back below.
            $project = DB::transaction(fn (): Project => Project::create($data));
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($stagedPaths);

            throw $exception;
        }

        return redirect()
            ->route('admin.projects.edit', $project)
            ->with('status', 'Project "'.$project->title.'" was created.')
            ->with('saved', true);
    }

    public function show(Project $project): View
    {
        return view('admin.projects.show', [
            'project' => $project,
        ]);
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.edit', [
            'project' => $project,
            'nextSortOrder' => $project->sort_order,
            ...$this->imageViewData(),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $data = $this->validatedAttributes($request, $project);
        $stagedPaths = [];

        try {
            // Stage new uploads first so a failed store never leaves the
            // database pointing at a file that was already removed.
            if ($request->hasFile('cover_image')) {
                $file = $request->file('cover_image');
                $data['cover_image'] = $this->media->storeCover($file);
                $stagedPaths[] = $data['cover_image'];
                $this->catalogue($file, $data['cover_image'], $request);
            } elseif ($request->boolean('remove_cover') && $project->cover_image) {
                $data['cover_image'] = null;
            }

            // Gallery: remove selected images, then append any new uploads.
            // Descriptions stay aligned with their image even when an earlier
            // item is removed, so deleting one screenshot cannot relabel the
            // ones after it.
            $existing = array_values((array) ($project->gallery ?? []));
            $existingAlts = array_values((array) ($project->gallery_alt ?? []));
            $removedGallery = [];
            $keptPaths = [];
            $keptAltIndexes = [];

            foreach ($existing as $index => $path) {
                if (is_string($path) && in_array($path, (array) $request->input('remove_gallery', []), true)) {
                    $removedGallery[] = $path;

                    continue;
                }

                if (! is_string($path) || $path === '') {
                    continue;
                }

                $keptPaths[] = $path;
                $keptAltIndexes[] = $index;
            }

            $submitted = (array) $request->input('gallery_alt', []);
            $submittedAlts = $this->submittedGalleryAlts($request, $keptAltIndexes);

            foreach ($keptAltIndexes as $slot => $index) {
                // A focused save that does not send descriptions keeps the
                // stored ones; an explicitly submitted empty string clears one.
                if (! array_key_exists($index, $submitted) && array_key_exists($index, $existingAlts)) {
                    $submittedAlts[$slot] = trim((string) $existingAlts[$index]);
                }
            }

            foreach ((array) $request->file('gallery', []) as $file) {
                if ($file instanceof UploadedFile) {
                    $path = $this->media->storeGalleryImage($file);
                    $stagedPaths[] = $path;
                    $this->catalogue($file, $path, $request);
                    $keptPaths[] = $path;
                    $submittedAlts[] = '';
                }
            }

            $data['gallery'] = $keptPaths;
            $data['gallery_alt'] = $submittedAlts;

            // Old files are deleted only after the database commit succeeds.
            // The database remains the source of truth if anything fails.
            $pathsToDelete = $removedGallery;

            if (array_key_exists('cover_image', $data) && $data['cover_image'] !== $project->cover_image) {
                $pathsToDelete[] = $project->cover_image;
            }

            DB::transaction(fn () => $project->update($data));
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($stagedPaths);

            throw $exception;
        }

        $this->deleteStoredFiles($pathsToDelete, [
            $data['cover_image'] ?? $project->cover_image,
            ...(array) ($data['gallery'] ?? []),
        ]);

        return redirect()
            ->route('admin.projects.edit', $project)
            ->with('status', 'Project "'.$project->title.'" was updated.')
            ->with('saved', true);
    }

    /**
     * Save the inline project-library edits in one transaction.
     */
    public function bulkUpdate(ProjectBulkRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            foreach ((array) ($data['projects'] ?? []) as $row) {
                $project = Project::query()->find($row['id']);

                $project?->update([
                    'title' => $row['title'] ?? '',
                    'summary' => $row['summary'] ?? '',
                    'status' => ProjectStatus::from($row['status']),
                    'live_status' => array_key_exists('live_status', $row)
                        ? ProjectLiveStatus::from($row['live_status'])
                        : ($project?->liveStatus() ?? ProjectLiveStatus::Automatic),
                    'is_featured' => (bool) $row['is_featured'],
                    'sort_order' => (int) $row['sort_order'],
                ]);
            }
        });

        return redirect()
            ->route('admin.projects.index')
            ->with('status', 'The project library was saved.')
            ->with('saved', true);
    }

    public function publish(Project $project): RedirectResponse
    {
        $project->update([
            'status' => ProjectStatus::Published,
            'published_at' => $project->published_at ?? now(),
        ]);

        return back()->with('status', 'Project "'.$project->title.'" is now published.');
    }

    public function unpublish(Project $project): RedirectResponse
    {
        $project->update(['status' => ProjectStatus::Unpublished]);

        return back()->with('status', 'Project "'.$project->title.'" was unpublished.');
    }

    public function move(Project $project, string $direction): RedirectResponse
    {
        $this->moveRecord($project, $direction);

        return back()->with('status', 'Project order updated.');
    }

    public function destroyGalleryImage(Project $project, int $index): RedirectResponse
    {
        $gallery = array_values((array) ($project->gallery ?? []));
        $alts = array_values((array) ($project->gallery_alt ?? []));

        if (array_key_exists($index, $gallery)) {
            $path = $gallery[$index];
            unset($gallery[$index], $alts[$index]);

            DB::transaction(fn () => $project->update([
                'gallery' => array_values($gallery),
                'gallery_alt' => array_values($alts),
            ]));

            $this->deleteStoredFiles([$path], [$project->cover_image]);
        }

        return back()->with('status', 'Gallery image removed.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $title = $project->title;
        $cover = $project->cover_image;
        $gallery = (array) ($project->gallery ?? []);

        DB::transaction(fn () => $project->delete());

        // Cleanup is best-effort: an orphaned file is recoverable, a deleted
        // record pointing at a missing file is not.
        $this->deleteStoredFiles([$cover, ...$gallery]);

        return redirect()
            ->route('admin.projects.index')
            ->with('status', 'Project "'.$title.'" was deleted.');
    }

    /**
     * Attributes shared by create and update.
     *
     * @return array<string, mixed>
     */
    private function validatedAttributes(ProjectRequest $request, ?Project $project = null): array
    {
        $data = [
            'title' => $request->string('title')->trim()->value(),
            'summary' => $request->input('summary'),
            'tagline' => $request->input('tagline'),
            'description' => $request->input('description'),
            'problem' => $request->input('problem'),
            'purpose' => $request->input('purpose'),
            'features' => $this->parseLines($request->input('features')),
            'highlights' => $this->parseLines($request->input('highlights')),
            'contribution' => $request->input('contribution'),
            'role' => $request->input('role'),
            'year' => $request->input('year'),
            'technologies' => $this->parseTechnologies($request->input('technologies')),
            'category' => $request->input('category'),
            'live_demo_url' => $request->input('live_demo_url'),
            'repository_url' => $request->input('repository_url'),
            'is_featured' => $request->boolean('is_featured'),
            'is_demo' => $request->boolean('is_demo'),
            'status' => $request->input('status'),
        ];

        // An omitted control means a partial save: keep the saved mode instead
        // of silently reverting a deliberate manual choice to automatic.
        if ($request->has('live_status')) {
            $data['live_status'] = $request->input('live_status');
        }

        // Display position: whatever was typed, otherwise keep the current one,
        // otherwise append to the end of the public list.
        $data['sort_order'] = $request->filled('sort_order')
            ? max(0, (int) $request->input('sort_order'))
            : (int) ($project?->sort_order ?? $this->nextSortOrder());

        // Only overwrite the slug when one was supplied, so editing a project
        // never silently changes its public URL.
        if ($request->filled('slug')) {
            $data['slug'] = $request->string('slug')->trim()->value();
        }

        return $data;
    }

    /**
     * The next free display position (1 for the first project).
     */
    private function nextSortOrder(): int
    {
        return (int) Project::query()->max('sort_order') + 1;
    }

    /**
     * Turn a comma / newline separated string into a clean list.
     *
     * Used for short values (technologies) where commas are natural
     * separators.
     *
     * @return list<string>
     */
    private function parseTechnologies(?string $value): array
    {
        return $this->cleanList(preg_split('/[,\n]+/', (string) $value));
    }

    /**
     * Turn a newline separated string into a clean list.
     *
     * Features and highlights are full sentences that may contain commas, so
     * only line breaks separate them.
     *
     * @return list<string>
     */
    private function parseLines(?string $value): array
    {
        return $this->cleanList(preg_split('/\r?\n/', (string) $value));
    }

    /**
     * @param  array<int, string>|false  $items
     * @return list<string>
     */
    private function cleanList(array|false $items): array
    {
        return array_values(
            collect($items)
                ->map(fn (?string $item) => trim((string) $item))
                ->filter()
                ->unique()
                ->values()
                ->all()
        );
    }

    /**
     * Read the submitted gallery descriptions by their original image index.
     *
     * @param  list<int>  $indexes
     * @return list<string>
     */
    private function submittedGalleryAlts(Request $request, array $indexes): array
    {
        $submitted = (array) $request->input('gallery_alt', []);
        $alts = [];

        foreach ($indexes as $slot => $index) {
            $value = $submitted[$index] ?? '';
            $alts[$slot] = is_string($value) ? trim($value) : '';
        }

        return $alts;
    }

    /**
     * Upload limits shared by validation, the form hint and the browser guard.
     *
     * @return array<string, int|string>
     */
    private function imageViewData(): array
    {
        $kilobytes = $this->uploadLimit->kilobytes(ProjectRequest::MAX_IMAGE_KILOBYTES);

        return [
            'imageUploadKilobytes' => $kilobytes,
            'imageUploadMaxBytes' => $kilobytes * 1024,
            'imageUploadLabel' => $this->uploadLimit->label(ProjectRequest::MAX_IMAGE_KILOBYTES),
        ];
    }

    /**
     * Register an upload that already landed on the disk in the media library.
     *
     * Project covers and gallery shots are stored by ProjectMediaService, but
     * they still belong in /admin/media: the library is the one place to
     * browse every asset. Failure here must not undo a successful store, so
     * the caller treats it as part of the staged upload.
     */
    private function catalogue(UploadedFile $file, string $path, Request $request): void
    {
        $this->library->recordPath(
            $path,
            $file->getClientOriginalName(),
            $request->user()?->id,
            $file->getMimeType(),
            $file->getSize(),
        );
    }

    /**
     * Delete managed files without ever turning a successful database write
     * into a failed request. A path still referenced by the project is kept.
     *
     * @param  array<int, string|null>  $paths
     * @param  array<int, string|null>  $keep
     */
    private function deleteStoredFiles(array $paths, array $keep = []): void
    {
        $keep = array_values(array_filter($keep, static fn (?string $path): bool => filled($path)));
        $paths = array_unique(array_filter($paths, static fn (?string $path): bool => filled($path)));

        foreach ($paths as $path) {
            if (in_array($path, $keep, true)) {
                continue;
            }

            try {
                $this->media->delete($path);
                $this->library->forgetPath($path);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
