<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactContentRequest;
use App\Support\ContentLists;
use App\Support\PortfolioContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Contact page and homepage contact-section copy.
 *
 * The email address, WhatsApp number and social links remain on the Profile
 * screen so the same details are used everywhere.
 */
class ContactContentController extends Controller
{
    public function __construct(private PortfolioContent $content) {}

    public function edit(): View
    {
        return view('admin.contact.edit', [
            'content' => $this->content->contact(),
        ]);
    }

    public function update(ContactContentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['hints_items'] = ContentLists::lines($data['hints_items'] ?? '');

        $this->content->saveContact($data);

        return redirect()
            ->route('admin.contact.edit')
            ->with('status', 'The contact content was updated.')
            ->with('saved', true);
    }
}
