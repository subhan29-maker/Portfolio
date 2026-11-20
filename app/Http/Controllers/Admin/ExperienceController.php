<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExperienceBulkRequest;
use App\Http\Requests\ExperienceRequest;
use App\Models\Experience;
use App\Support\PortfolioContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExperienceController extends Controller
{
    use ReordersRecords;

    public function __construct(private PortfolioContent $content) {}

    public function index(): View
    {
        return view('admin.experience.index', [
            'entries' => Experience::query()->ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.experience.create', [
            'experience' => null,
            'nextSortOrder' => $this->nextSortOrder(),
        ]);
    }

    public function store(ExperienceRequest $request): RedirectResponse
    {
        $data = $this->attributes($request);

        $experience = Experience::create($data);

        $this->content->markSeeded('experiences');

        return redirect()
            ->route('admin.experience.index')
            ->with('status', 'Experience entry "'.$experience->title.'" was created.')
            ->with('saved', true);
    }

    public function edit(Experience $experience): View
    {
        return view('admin.experience.edit', [
            'experience' => $experience,
            'nextSortOrder' => $experience->sort_order,
        ]);
    }

    public function update(ExperienceRequest $request, Experience $experience): RedirectResponse
    {
        $experience->update($this->attributes($request, $experience));
        $this->content->markSeeded('experiences');

        return redirect()
            ->route('admin.experience.index')
            ->with('status', 'Experience entry "'.$experience->title.'" was updated.')
            ->with('saved', true);
    }

    /**
     * Save every inline timeline edit from the experience index.
     */
    public function bulkUpdate(ExperienceBulkRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            foreach ((array) ($data['entries'] ?? []) as $row) {
                $experience = Experience::query()->find($row['id']);

                if ($experience === null) {
                    continue;
                }

                $isCurrent = (bool) $row['is_current'];

                $experience->update([
                    'step' => $row['step'] ?? '',
                    'title' => $row['title'] ?? '',
                    'company' => $row['company'] ?? '',
                    'start_date' => $row['start_date'] ?? null,
                    'end_date' => $isCurrent ? null : ($row['end_date'] ?? null),
                    'is_current' => $isCurrent,
                    'sort_order' => (int) $row['sort_order'],
                    'is_enabled' => (bool) $row['is_enabled'],
                ]);
            }
        });

        $this->content->markSeeded('experiences');

        return redirect()
            ->route('admin.experience.index')
            ->with('status', 'The experience timeline was saved.')
            ->with('saved', true);
    }

    public function destroy(Experience $experience): RedirectResponse
    {
        $title = $experience->title;
        $experience->delete();
        $this->content->markSeeded('experiences');

        return redirect()
            ->route('admin.experience.index')
            ->with('status', 'Experience entry "'.$title.'" was deleted.');
    }

    public function toggle(Experience $experience): RedirectResponse
    {
        $experience->update(['is_enabled' => ! $experience->is_enabled]);
        $this->content->markSeeded('experiences');

        return back()->with('status', 'Experience entry "'.$experience->title.'" is now '.($experience->is_enabled ? 'visible' : 'hidden').'.');
    }

    public function move(Experience $experience, string $direction): RedirectResponse
    {
        $this->moveRecord($experience, $direction);

        return back()->with('status', 'Experience order updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ExperienceRequest $request, ?Experience $experience = null): array
    {
        $data = $request->validated();
        $data['step'] = $data['step'] ?? '';
        $data['title'] = $data['title'] ?? '';
        $data['company'] = $data['company'] ?? '';
        $data['description'] = $data['description'] ?? '';
        $data['sort_order'] = filled($data['sort_order'] ?? null)
            ? max(0, (int) $data['sort_order'])
            : (int) ($experience?->sort_order ?? $this->nextSortOrder());
        $data['is_current'] = $request->boolean('is_current');
        $data['is_enabled'] = $request->boolean('is_enabled');

        if ($data['is_current']) {
            $data['end_date'] = null;
        }

        return $data;
    }

    private function nextSortOrder(): int
    {
        return (int) Experience::query()->max('sort_order') + 1;
    }
}
