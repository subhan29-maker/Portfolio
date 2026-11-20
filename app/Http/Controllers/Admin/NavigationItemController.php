<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ReordersRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\NavigationBulkRequest;
use App\Http\Requests\NavigationItemRequest;
use App\Models\NavigationItem;
use App\Support\PortfolioContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NavigationItemController extends Controller
{
    use ReordersRecords;

    public function __construct(private PortfolioContent $content) {}

    public function index(): View
    {
        return view('admin.navigation.index', [
            'items' => NavigationItem::query()->ordered()->get(),
            'routes' => NavigationItem::ROUTES,
            'sections' => NavigationItem::SECTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.navigation.create', [
            'item' => null,
            'routes' => NavigationItem::ROUTES,
            'sections' => NavigationItem::SECTIONS,
            'nextSortOrder' => $this->nextSortOrder(),
        ]);
    }

    public function store(NavigationItemRequest $request): RedirectResponse
    {
        $data = $this->attributes($request);

        $item = NavigationItem::create($data);

        $this->content->markSeeded('navigation');

        return redirect()
            ->route('admin.navigation.index')
            ->with('status', 'Navigation item "'.$item->label.'" was created.')
            ->with('saved', true);
    }

    public function edit(NavigationItem $item): View
    {
        return view('admin.navigation.edit', [
            'item' => $item,
            'routes' => NavigationItem::ROUTES,
            'sections' => NavigationItem::SECTIONS,
            'nextSortOrder' => $item->sort_order,
        ]);
    }

    public function update(NavigationItemRequest $request, NavigationItem $item): RedirectResponse
    {
        $item->update($this->attributes($request, $item));
        $this->content->markSeeded('navigation');

        return redirect()
            ->route('admin.navigation.index')
            ->with('status', 'Navigation item "'.$item->label.'" was updated.')
            ->with('saved', true);
    }

    /**
     * Save every inline navigation edit from the navigation index.
     */
    public function bulkUpdate(NavigationBulkRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            foreach ((array) ($data['items'] ?? []) as $row) {
                $item = NavigationItem::query()->find($row['id']);

                $item?->update([
                    'label' => $row['label'] ?? '',
                    'sort_order' => (int) $row['sort_order'],
                    'is_enabled' => (bool) $row['is_enabled'],
                    'show_desktop' => (bool) $row['show_desktop'],
                    'show_mobile' => (bool) $row['show_mobile'],
                ]);
            }
        });

        $this->content->markSeeded('navigation');

        return redirect()
            ->route('admin.navigation.index')
            ->with('status', 'The header navigation was saved.')
            ->with('saved', true);
    }

    public function destroy(NavigationItem $item): RedirectResponse
    {
        $label = $item->label;
        $item->delete();
        $this->content->markSeeded('navigation');

        return redirect()
            ->route('admin.navigation.index')
            ->with('status', 'Navigation item "'.$label.'" was deleted.');
    }

    public function toggle(NavigationItem $item): RedirectResponse
    {
        $item->update(['is_enabled' => ! $item->is_enabled]);
        $this->content->markSeeded('navigation');

        return back()->with('status', 'Navigation item "'.$item->label.'" is now '.($item->is_enabled ? 'visible' : 'hidden').'.');
    }

    public function move(NavigationItem $item, string $direction): RedirectResponse
    {
        $this->moveRecord($item, $direction);

        return back()->with('status', 'Navigation order updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(NavigationItemRequest $request, ?NavigationItem $item = null): array
    {
        $data = $request->validated();
        $data['label'] = $data['label'] ?? '';

        // A section link always lives on the home page. Storing that fact
        // makes the public URL deterministic.
        if (filled($data['section'] ?? null)) {
            $data['route_name'] = 'home';
        }

        $data['sort_order'] = filled($data['sort_order'] ?? null)
            ? max(0, (int) $data['sort_order'])
            : (int) ($item?->sort_order ?? $this->nextSortOrder());
        $data['is_enabled'] = $request->boolean('is_enabled');
        $data['show_desktop'] = $request->boolean('show_desktop');
        $data['show_mobile'] = $request->boolean('show_mobile');

        return $data;
    }

    private function nextSortOrder(): int
    {
        return (int) NavigationItem::query()->max('sort_order') + 1;
    }
}
