<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\SkillBulkRequest;
use App\Http\Requests\SkillRequest;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Support\PortfolioContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SkillController extends Controller
{
    use ReordersRecords;

    public function __construct(private PortfolioContent $content) {}

    public function index(): View
    {
        return view('admin.skills.index', [
            'categories' => SkillCategory::query()
                ->with('skills')
                ->ordered()
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.skills.create', [
            'skill' => null,
            'categories' => $this->categories(),
            'nextSortOrder' => $this->nextSortOrder(),
        ]);
    }

    public function store(SkillRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['name'] = $data['name'] ?? '';
        $data['description'] = $data['description'] ?? '';
        $data['sort_order'] = $this->sortOrder($data['sort_order'] ?? null, (int) $data['skill_category_id']);
        $data['is_enabled'] = $request->boolean('is_enabled');

        $skill = Skill::create($data);

        $this->content->markSeeded('skills');

        return redirect()
            ->route('admin.skills.index')
            ->with('status', 'Skill "'.$skill->name.'" was created.')
            ->with('saved', true);
    }

    public function edit(Skill $skill): View
    {
        return view('admin.skills.edit', [
            'skill' => $skill,
            'categories' => $this->categories(),
            'nextSortOrder' => $skill->sort_order,
        ]);
    }

    public function update(SkillRequest $request, Skill $skill): RedirectResponse
    {
        $data = $request->validated();
        $data['name'] = $data['name'] ?? '';
        $data['description'] = $data['description'] ?? '';
        $data['sort_order'] = $this->sortOrder(
            $data['sort_order'] ?? null,
            (int) $data['skill_category_id'],
            $skill->sort_order,
        );
        $data['is_enabled'] = $request->boolean('is_enabled');

        $skill->update($data);
        $this->content->markSeeded('skills');

        return redirect()
            ->route('admin.skills.index')
            ->with('status', 'Skill "'.$skill->name.'" was updated.')
            ->with('saved', true);
    }

    /**
     * Save every inline category and skill edit from the skills index.
     */
    public function bulkUpdate(SkillBulkRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            foreach ((array) ($data['categories'] ?? []) as $row) {
                $category = SkillCategory::query()->find($row['id']);

                $category?->update([
                    'name' => $row['name'] ?? '',
                    'summary' => $row['summary'] ?? '',
                    'sort_order' => (int) $row['sort_order'],
                    'is_enabled' => (bool) $row['is_enabled'],
                ]);
            }

            foreach ((array) ($data['skills'] ?? []) as $row) {
                $skill = Skill::query()->find($row['id']);

                $skill?->update([
                    'skill_category_id' => (int) $row['skill_category_id'],
                    'name' => $row['name'] ?? '',
                    'description' => $row['description'] ?? '',
                    'sort_order' => (int) $row['sort_order'],
                    'is_enabled' => (bool) $row['is_enabled'],
                ]);
            }
        });

        $this->content->markSeeded('skills');

        return redirect()
            ->route('admin.skills.index')
            ->with('status', 'The skills library was saved.')
            ->with('saved', true);
    }

    public function destroy(Skill $skill): RedirectResponse
    {
        $name = $skill->name;
        $skill->delete();
        $this->content->markSeeded('skills');

        return redirect()
            ->route('admin.skills.index')
            ->with('status', 'Skill "'.$name.'" was deleted.');
    }

    public function toggle(Skill $skill): RedirectResponse
    {
        $skill->update(['is_enabled' => ! $skill->is_enabled]);
        $this->content->markSeeded('skills');

        return back()->with('status', 'Skill "'.$skill->name.'" is now '.($skill->is_enabled ? 'visible' : 'hidden').'.');
    }

    public function move(Skill $skill, string $direction): RedirectResponse
    {
        $this->moveRecord(
            $skill,
            $direction,
            fn ($query) => $query->where('skill_category_id', $skill->skill_category_id),
        );

        return back()->with('status', 'Skill order updated.');
    }

    /**
     * @return Collection<int, SkillCategory>
     */
    private function categories()
    {
        return SkillCategory::query()->ordered()->get();
    }

    private function nextSortOrder(?int $categoryId = null): int
    {
        return (int) Skill::query()
            ->when($categoryId !== null, fn ($query) => $query->where('skill_category_id', $categoryId))
            ->max('sort_order') + 1;
    }

    private function sortOrder(mixed $value, int $categoryId, ?int $fallback = null): int
    {
        return filled($value)
            ? max(0, (int) $value)
            : (int) ($fallback ?? $this->nextSortOrder($categoryId));
    }
}
