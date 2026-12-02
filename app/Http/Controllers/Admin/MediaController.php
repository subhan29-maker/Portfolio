<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MediaUploadRequest;
use App\Models\Media;
use App\Services\MediaLibraryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * The media library: every uploaded visual asset in one place.
 *
 * Uploading here never publishes or deploys anything. The files are stored on
 * the public disk and become available to the profile, projects and floating
 * objects immediately; content still has to be saved on its own screen.
 */
class MediaController extends Controller
{
    public function __construct(private MediaLibraryService $library) {}

    public function index(Request $request): View
    {
        $media = Media::query()
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->input('q').'%';

                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('path', 'like', $term)
                    ->orWhere('alt', 'like', $term));
            })
            ->latest()
            ->paginate(24)
            ->withQueryString();

        $media->getCollection()->each(function (Media $item): void {
            $item->setAttribute('usage_count', $this->library->usageCount($item->path));
        });

        return view('admin.media.index', [
            'media' => $media,
            'total' => Media::query()->count(),
            'totalBytes' => (int) Media::query()->sum('size'),
        ]);
    }

    public function store(MediaUploadRequest $request): RedirectResponse
    {
        $files = (array) $request->file('files', []);
        $name = $request->input('name');
        $stored = 0;
        $failed = 0;

        foreach ($files as $file) {
            try {
                $this->library->store($file, $name, $request->user()?->id);
                $stored++;
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
            }
        }

        if ($stored === 0) {
            return back()
                ->withErrors(['files' => 'The upload could not be stored. Please try again.'])
                ->withInput();
        }

        $message = $stored.' '.($stored === 1 ? 'image was' : 'images were').' added to the library.';

        if ($failed > 0) {
            $message .= ' '.$failed.' could not be stored.';
        }

        return redirect()
            ->route('admin.media.index')
            ->with('status', $message)
            ->with('saved', true);
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'alt' => ['nullable', 'string', 'max:160'],
        ]);

        $media->update($data);

        return back()->with('status', 'Media details were updated.')->with('saved', true);
    }

    public function destroy(Media $media): RedirectResponse
    {
        $usage = $this->library->usageCount($media->path);

        if ($usage > 0) {
            return back()->withErrors([
                'media' => '“'.$media->name.'” is still used in '.$usage.' place'.($usage === 1 ? '' : 's')
                    .'. Remove it there before deleting it from the library.',
            ]);
        }

        $this->library->delete($media);

        return back()->with('status', '“'.$media->name.'” was deleted from the library.');
    }
}
