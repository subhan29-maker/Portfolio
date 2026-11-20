<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\SkillCategoryRequest;
use App\Models\SkillCategory;
use App\Support\PortfolioContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SkillCategoryController extends Controller
{
    use ReordersRecords;

    public function __construct(private PortfolioContent $content) {}

    public function create(): View
    {
        return view('admin.skills.categories.create', [
            'category' => null,
            'nextSortOrder' => $this->nextSortOrder(),
        ]);
    }

    public function store(SkillCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['name'] = $data['name'] ?? '';
        $data['slug'] = $this->uniqueSlug((string) ($data['slug'] ?? $data['name']));
        $data['sort_order'] = $this->sortOrder($data['sort_order'] ?? null);
        $data['is_enabled'] = $request->boolean('is_enabled');

        $category = SkillCategory::create($data);

        $this->content->markSeeded('skills');

        return redirect()
            ->route('admin.skills.index')
            ->with('status', 'Skill category "'.$category->name.'" was created.')
            ->with('saved', true);
    }

    public function edit(SkillCategory $category): View
    {
        return view('admin.skills.categories.edit', [
            'category' => $category,
            'nextSortOrder' => $category->sort_order,
        ]);
    }

    public function update(SkillCategoryRequest $request, SkillCategory $category): RedirectResponse
    {
        $data = $request->validated();
        $data['name'] = $data['name'] ?? '';
        $data['slug'] = filled($data['slug'] ?? null)
            ? $this->uniqueSlug((string) $data['slug'], $category)
            : $category->slug;
        $data['sort_order'] = $this->sortOrder($data['sort_order'] ?? null, $category->sort_order);
        $data['is_enabled'] = $request->boolean('is_enabled');

        $category->update($data);
        $this->content->markSeeded('skills');

        return redirect()
            ->route('admin.skills.index')
            ->with('status', 'Skill category "'.$category->name.'" was updated.')
            ->with('saved', true);
    }

    public function destroy(SkillCategory $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        $this->content->markSeeded('skills');

        return redirect()
            ->route('admin.skills.index')
            ->with('status', 'Skill category "'.$name.'" and its skills were deleted.');
    }

    public function toggle(SkillCategory $category): RedirectResponse
    {
        $category->update(['is_enabled' => ! $category->is_enabled]);
        $this->content->markSeeded('skills');

        return back()->with('status', 'Skill category "'.$category->name.'" is now '.($category->is_enabled ? 'visible' : 'hidden').'.');
    }

    public function move(SkillCategory $category, string $direction): RedirectResponse
    {
        $this->moveRecord($category, $direction);

        return back()->with('status', 'Skill category order updated.');
    }

    private function nextSortOrder(): int
    {
        return (int) SkillCategory::query()->max('sort_order') + 1;
    }

    private function sortOrder(mixed $value, ?int $fallback = null): int
    {
        return filled($value) ? max(0, (int) $value) : (int) ($fallback ?? $this->nextSortOrder());
    }

    private function uniqueSlug(string $value, ?SkillCategory $ignore = null): string
    {
        $base = Str::slug($value) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (SkillCategory::query()
            ->where('slug', $slug)
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
