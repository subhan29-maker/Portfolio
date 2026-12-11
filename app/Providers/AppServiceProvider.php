<?php

namespace App\Providers;

use App\Portfolio\ProjectRepository;
use App\Support\PortfolioContent;
use App\Support\PortfolioSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ProjectRepository::class);
        $this->app->singleton(PortfolioSettings::class);
        $this->app->singleton(PortfolioContent::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->shareProfileWithViews();
        Paginator::defaultView('pagination.default');
    }

    /**
     * The contact form has its own limiter so a burst of messages cannot use
     * up the general web allowance for the rest of the site.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('contact', function (Request $request) {
            return [
                Limit::perMinute(3)->by('contact:'.$request->ip()),
                Limit::perDay(25)->by('contact-day:'.$request->ip()),
            ];
        });

        // Sign-in attempts are limited per source IP and per submitted
        // address. A hashed key avoids placing a raw e-mail address in the
        // cache while still slowing password spraying against one account.
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(10)->by('login-ip:'.$request->ip()),
                Limit::perMinute(5)->by('login-email:'.hash('sha256', $email)),
            ];
        });
    }

    /**
     * Every view receives the pieces the shared layout needs, so headers,
     * navigation, heroes, footers and forms stay consistent.
     */
    private function shareProfileWithViews(): void
    {
        $technologies = (array) config('portfolio.technologies', []);

        View::composer('*', fn ($view) => $view->with([
            'profile' => $this->profileForRequest(),
            'technologies' => $technologies,
            ...$this->contentForRequest(),
        ]));
    }

    /**
     * The editable public content, resolved once per request so a page with
     * many components does not repeat the same queries.
     *
     * @return array<string, mixed>
     */
    private function contentForRequest(): array
    {
        $attributes = request()->attributes;

        if (! $attributes->has('portfolio.content')) {
            $attributes->set('portfolio.content', $this->portfolioContent());
        }

        return $attributes->get('portfolio.content');
    }

    /**
     * @return array<string, mixed>
     */
    private function portfolioContent(): array
    {
        try {
            $content = app(PortfolioContent::class);
            $technologyObjects = $content->technologies();

            return [
                'navigation' => $content->navigation(),
                'skillGroups' => $content->skillGroups(),
                'experiences' => $content->experiences(),
                'workContent' => $content->work(),
                'aboutContent' => $content->about(),
                'contactContent' => $content->contact(),
                'technologies' => array_values(array_filter(array_map(
                    fn (array $technology): string => (string) ($technology['name'] ?? ''),
                    $technologyObjects,
                ))),
                'technologyObjects' => $technologyObjects,
                'floatingItems' => $content->floatingTechnologies(),
            ];
        } catch (Throwable) {
            return [
                'navigation' => (array) config('portfolio.navigation', []),
                'skillGroups' => (array) config('portfolio.skills', []),
                'experiences' => (array) config('portfolio.experience_items', []),
                'workContent' => (array) config('portfolio.content.work', []),
                'aboutContent' => (array) config('portfolio.content.about', []),
                'contactContent' => (array) config('portfolio.content.contact', []),
                'technologies' => (array) config('portfolio.technologies', []),
                'technologyObjects' => [],
                'floatingItems' => [],
            ];
        }
    }

    /**
     * Resolve the profile once for the current request, so every view on the
     * page agrees while a later request — or a save made in the dashboard —
     * always sees fresh values.
     */
    private function profileForRequest(): array
    {
        $attributes = request()->attributes;

        if (! $attributes->has('portfolio.profile')) {
            $attributes->set('portfolio.profile', $this->portfolioProfile());
        }

        return $attributes->get('portfolio.profile');
    }

    /**
     * The author profile shown across the public pages.
     *
     * The dashboard owns the editable values (name, title, introduction,
     * contact details, social links and the profile picture); the values in
     * config/portfolio.php stay the default so the site renders identically
     * before anything has been saved there.
     *
     * A settings lookup must never be able to break a page render, so any
     * failure simply falls back to the configured profile.
     *
     * @return array<string, mixed>
     */
    private function portfolioProfile(): array
    {
        try {
            return app(PortfolioSettings::class)->profile();
        } catch (Throwable) {
            return (array) config('portfolio.profile');
        }
    }
}
