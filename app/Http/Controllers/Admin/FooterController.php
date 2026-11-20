<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FooterContentRequest;
use App\Support\PortfolioSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Footer identity and contact links.
 *
 * The footer deliberately reuses the profile name, email and WhatsApp number
 * instead of keeping a second copy that could drift out of date.
 */
class FooterController extends Controller
{
    public function __construct(private PortfolioSettings $settings) {}

    public function edit(): View
    {
        return view('admin.footer.edit', [
            'values' => $this->settings->formValues(),
        ]);
    }

    public function update(FooterContentRequest $request): RedirectResponse
    {
        $this->settings->setDetails($request->validated());

        return redirect()
            ->route('admin.footer.edit')
            ->with('status', 'The footer contact details were updated.')
            ->with('saved', true);
    }
}
