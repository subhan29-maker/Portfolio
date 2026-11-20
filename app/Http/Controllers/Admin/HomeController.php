<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\HomeContentRequest;
use App\Services\ProfileImageService;
use App\Support\PortfolioContent;
use App\Support\PortfolioSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Home / Hero: the first screen visitors see.
 *
 * Hero copy shares the profile details store so there is one source of truth
 * for the name, role, introduction and profile picture.
 */
class HomeController extends Controller
{
    public function __construct(
        private PortfolioSettings $settings,
        private ProfileImageService $images,
    ) {}

    public function edit(): View
    {
        $picture = $this->settings->profileImage();

        return view('admin.home.edit', [
            'values' => $this->settings->formValues(),
            'picture' => $picture,
            'defaultPhoto' => (string) config('portfolio.profile.photo'),
            'targets' => PortfolioContent::TARGETS,
            'photoMaxLabel' => $this->images->maximumUploadLabel(),
        ]);
    }

    public function update(HomeContentRequest $request): RedirectResponse
    {
        $this->settings->setDetails($request->validated());

        return redirect()
            ->route('admin.home.edit')
            ->with('status', 'The homepage hero was updated.')
            ->with('saved', true);
    }
}
