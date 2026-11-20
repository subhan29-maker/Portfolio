<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AboutContentRequest;
use App\Support\ContentLists;
use App\Support\PortfolioContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * About page content, including the homepage preview and the copy around the
 * shared experience timeline.
 */
class AboutController extends Controller
{
    public function __construct(private PortfolioContent $content) {}

    public function edit(): View
    {
        return view('admin.about.edit', [
            'content' => $this->content->about(),
        ]);
    }

    public function update(AboutContentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $data['story_paragraphs'] = ContentLists::lines($data['story_paragraphs'] ?? '');
        $data['facts'] = ContentLists::pairs($data['facts'] ?? '');
        $data['courses'] = ContentLists::lines($data['courses'] ?? '');
        $data['principles'] = ContentLists::principles($data['principles'] ?? '');
        $data['focus_items'] = ContentLists::lines($data['focus_items'] ?? '');
        $data['preview_paragraphs'] = ContentLists::lines($data['preview_paragraphs'] ?? '');
        $data['preview_stats'] = ContentLists::stats($data['preview_stats'] ?? '');

        $this->content->saveAbout($data);

        return redirect()
            ->route('admin.about.edit')
            ->with('status', 'The About page content was updated.')
            ->with('saved', true);
    }
}
