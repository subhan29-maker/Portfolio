<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\TechnologyRequest;
use App\Models\Media;
use App\Models\Technology;
use App\Services\MediaLibraryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The floating skills and technology objects shown in the hero and marquees.
 *
 * Every row can be ordered, hidden, given an icon or an uploaded logo, and
 * positioned/animated independently. Saving here is content-only: the public
 * site reads the database on the next request and nothing is deployed.
 */
class TechnologyController extends Controller
{
    use ReordersRecords;

    public function __construct(private MediaLibraryService $library) {}

    public function index(): View
    {
        return view('admin.technologies.index', [
            'objects' => Technology::query()->ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.technologies.create', [
            'technology' => null,
            'kinds' => Technology::KINDS,
            'sizes' => Technology::SIZES,
            'animations' => Technology::ANIMATIONS,
            'nextSortOrder' => $this->nextSortOrder(),
            'libraryImages' => $this->libraryImages(),
        ]);
    }

    public function store(TechnologyRequest $request): RedirectResponse
    {
        $data = $this->attributes($request);
        $data['image_path'] = $this->resolveImage($request, null);

        $technology = Technology::create($data);

        return redirect()
            ->route('admin.technologies.edit', $technology)
            ->with('status', '“'.$technology->name.'” was added.')
            ->with('saved', true);
    }

    public function edit(Technology $technology): View
    {
        return view('admin.technologies.edit', [
            'technology' => $technology,
            'kinds' => Technology::KINDS,
            'sizes' => Technology::SIZES,
            'animations' => Technology::ANIMATIONS,
            'nextSortOrder' => $technology->sort_order,
            'libraryImages' => $this->libraryImages(),
        ]);
    }

    public function update(TechnologyRequest $request, Technology $technology): RedirectResponse
    {
        $data = $this->attributes($request, $technology);
        $oldImage = $technology->image_path;
        $data['image_path'] = $this->resolveImage($request, $technology);

        DB::transaction(fn () => $technology->update($data));

        // A replaced upload is only removed when nothing else references it.
        if ($oldImage && $oldImage !== $technology->image_path) {
            $this->releaseImage($oldImage);
        }

        return redirect()
            ->route('admin.technologies.edit', $technology)
            ->with('status', '“'.$technology->name.'” was updated.')
            ->with('saved', true);
    }

    public function toggle(Technology $technology): RedirectResponse
    {
        $technology->update(['is_enabled' => ! $technology->is_enabled]);

        return back()->with('status', '“'.$technology->name.'” is now '.($technology->is_enabled ? 'visible' : 'hidden').'.');
    }

    public function move(Technology $technology, string $direction): RedirectResponse
    {
        $this->moveRecord($technology, $direction);

        return back()->with('status', 'Object order updated.');
    }

    public function destroy(Technology $technology): RedirectResponse
    {
        $name = $technology->name;
        $image = $technology->image_path;

        DB::transaction(fn () => $technology->delete());

        if ($image) {
            $this->releaseImage($image);
        }

        return redirect()
            ->route('admin.technologies.index')
            ->with('status', '“'.$name.'” was deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(TechnologyRequest $request, ?Technology $technology = null): array
    {
        $data = [
            'name' => $request->string('name')->trim()->value(),
            'kind' => $request->string('kind')->value(),
            'description' => $request->input('description'),
            'icon' => $request->input('icon'),
            'link_url' => $request->input('link_url'),
            'is_enabled' => $request->boolean('is_enabled'),
            'show_in_marquee' => $request->boolean('show_in_marquee'),
            'is_floating' => $request->boolean('is_floating'),
            'size' => $request->string('size')->value(),
            'position_x' => max(0, min(100, (int) $request->input('position_x', 50))),
            'position_y' => max(0, min(100, (int) $request->input('position_y', 50))),
            'animation' => $request->string('animation')->value(),
            'animation_delay' => max(0, min(20000, (int) $request->input('animation_delay', 0))),
        ];

        $data['sort_order'] = $request->filled('sort_order')
            ? max(0, (int) $request->input('sort_order'))
            : (int) ($technology?->sort_order ?? $this->nextSortOrder());

        if ($request->filled('slug')) {
            $data['slug'] = $request->string('slug')->trim()->value();
        }

        return $data;
    }

    /**
     * New upload wins, then a chosen library image, then an explicit removal.
     */
    private function resolveImage(TechnologyRequest $request, ?Technology $technology): ?string
    {
        if ($request->hasFile('image')) {
            $media = $this->library->store(
                $request->file('image'),
                $request->string('name')->value(),
                $request->user()?->id,
                'media/technologies',
            );

            return $media->path;
        }

        if ($request->filled('library_image')) {
            $path = (string) $request->input('library_image');

            if (Media::query()->where('path', $path)->exists()) {
                return $path;
            }
        }

        if ($request->boolean('remove_image')) {
            return null;
        }

        return $technology?->image_path;
    }

    /**
     * Remove the library record and file only when nothing else uses it.
     */
    private function releaseImage(string $path): void
    {
        $media = Media::query()->where('path', $path)->first();

        if ($media === null) {
            return;
        }

        if ($this->library->isInUse($path)) {
            return;
        }

        $this->library->delete($media);
    }

    private function nextSortOrder(): int
    {
        return (int) Technology::query()->max('sort_order') + 1;
    }

    /**
     * @return Collection<int, Media>
     */
    private function libraryImages()
    {
        return Media::query()->images()->latest()->take(60)->get();
    }
}
