<?php

namespace App\Support;

use App\Models\Experience;
use App\Models\NavigationItem;
use App\Models\Setting;
use App\Models\SkillCategory;
use App\Models\Technology;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The database-backed content shared by the public pages.
 *
 * Long-form page copy is stored as JSON in the settings table, while ordered
 * collections (skills, experience and navigation) have their own tables. Each
 * reader falls back to config/portfolio.php until the content has been seeded
 * or edited, so a fresh checkout renders the original portfolio immediately.
 */
class PortfolioContent
{
    public const WORK = 'content_work';

    public const ABOUT = 'content_about';

    public const CONTACT = 'content_contact';

    public const SKILLS_SEEDED = 'content_skills_seeded';

    public const EXPERIENCES_SEEDED = 'content_experiences_seeded';

    public const NAVIGATION_SEEDED = 'content_navigation_seeded';

    public const TECHNOLOGIES_SEEDED = 'content_technologies_seeded';

    /**
     * Hero call-to-action targets. Values are safe tokens rather than free
     * URLs, so a saved destination can never become a broken link.
     */
    public const TARGETS = [
        'home' => 'Home hero',
        'about' => 'About preview',
        'skills' => 'Skills band',
        'experience' => 'Experience timeline',
        'projects' => 'Selected projects',
        'contact' => 'Contact section',
        'about-page' => 'About page',
        'skills-page' => 'Skills page',
        'projects-page' => 'Projects page',
        'contact-page' => 'Contact page',
    ];

    public function work(): array
    {
        return $this->section(self::WORK, (array) config('portfolio.content.work', []));
    }

    public function about(): array
    {
        return $this->section(self::ABOUT, (array) config('portfolio.content.about', []));
    }

    public function contact(): array
    {
        return $this->section(self::CONTACT, (array) config('portfolio.content.contact', []));
    }

    public function saveWork(array $content): void
    {
        $this->saveSection(self::WORK, $content);
    }

    public function saveAbout(array $content): void
    {
        $this->saveSection(self::ABOUT, $content);
    }

    public function saveContact(array $content): void
    {
        $this->saveSection(self::CONTACT, $content);
    }

    /**
     * @return list<array{key: string, title: string, icon: string, summary: string, items: list<array{name: string, description: string}>}>
     */
    public function skillGroups(): array
    {
        try {
            if (! Schema::hasTable('skill_categories') || ! Schema::hasTable('skills')) {
                return $this->defaultSkillGroups();
            }

            $seeded = Setting::get(self::SKILLS_SEEDED) === '1';

            if (! $seeded && SkillCategory::query()->count() === 0) {
                return $this->defaultSkillGroups();
            }

            return SkillCategory::query()
                ->with('skills')
                ->ordered()
                ->get()
                ->filter(fn (SkillCategory $category): bool => $category->is_enabled)
                ->map(function (SkillCategory $category): array {
                    $items = $category->skills
                        ->filter(fn ($skill): bool => $skill->is_enabled && filled($skill->name))
                        ->map(fn ($skill): array => [
                            'name' => (string) $skill->name,
                            'description' => (string) ($skill->description ?? ''),
                        ])
                        ->values()
                        ->all();

                    return [
                        'key' => (string) $category->slug,
                        'title' => (string) ($category->name ?? ''),
                        'icon' => $category->icon ?: 'sparkle',
                        'summary' => (string) ($category->summary ?? ''),
                        'items' => $items,
                    ];
                })
                ->filter(fn (array $category): bool => filled($category['title'])
                    || filled($category['summary'])
                    || $category['items'] !== [])
                ->values()
                ->all();
        } catch (Throwable) {
            return $this->defaultSkillGroups();
        }
    }

    /**
     * The editable technology and skill objects.
     *
     * Only visible rows are returned. Until the collection has been seeded or
     * edited, the original config list is used so a fresh checkout still shows
     * the same marquees and hero chips.
     *
     * @return list<array<string, mixed>>
     */
    public function technologies(): array
    {
        try {
            if (! Schema::hasTable('technologies')) {
                return $this->defaultTechnologies();
            }

            $seeded = Setting::get(self::TECHNOLOGIES_SEEDED) === '1';

            if (! $seeded && Technology::query()->count() === 0) {
                return $this->defaultTechnologies();
            }

            return Technology::query()
                ->enabled()
                ->ordered()
                ->get()
                ->map(fn (Technology $technology): array => $technology->toPublicArray())
                ->values()
                ->all();
        } catch (Throwable) {
            return $this->defaultTechnologies();
        }
    }

    /**
     * The objects that float around the hero.
     *
     * Only explicitly floating rows are returned. When none are configured the
     * hero keeps its original three decorative chips, so an installation that
     * has not been edited still looks exactly as designed.
     *
     * @return list<array<string, mixed>>
     */
    public function floatingTechnologies(): array
    {
        return array_values(array_filter(
            $this->technologies(),
            fn (array $technology): bool => (bool) ($technology['is_floating'] ?? false),
        ));
    }

    /**
     * @return list<string>
     */
    public function technologyNames(): array
    {
        return array_values(array_filter(array_map(
            fn (array $technology): string => (string) ($technology['name'] ?? ''),
            $this->technologies(),
        )));
    }

    /**
     * @return list<array{step: string, title: string, company: string, description: string, period: string}>
     */
    public function experiences(): array
    {
        try {
            if (! Schema::hasTable('experiences')) {
                return $this->defaultExperiences();
            }

            $seeded = Setting::get(self::EXPERIENCES_SEEDED) === '1';

            if (! $seeded && Experience::query()->count() === 0) {
                return $this->defaultExperiences();
            }

            return Experience::query()
                ->enabled()
                ->ordered()
                ->get()
                ->map(fn (Experience $experience): array => [
                    'step' => (string) ($experience->step ?? ''),
                    'title' => (string) ($experience->title ?? ''),
                    'company' => (string) ($experience->company ?? ''),
                    'description' => (string) ($experience->description ?? ''),
                    'period' => $experience->period(),
                ])
                ->filter(fn (array $experience): bool => filled($experience['step'])
                    || filled($experience['title'])
                    || filled($experience['company'])
                    || filled($experience['description'])
                    || filled($experience['period']))
                ->values()
                ->all();
        } catch (Throwable) {
            return $this->defaultExperiences();
        }
    }

    /**
     * @return list<array{label: string, route: string, route_name: string, section: string|null, href: string, show_desktop: bool, show_mobile: bool}>
     */
    public function navigation(): array
    {
        try {
            if (! Schema::hasTable('navigation_items')) {
                return $this->defaultNavigation();
            }

            $seeded = Setting::get(self::NAVIGATION_SEEDED) === '1';

            if (! $seeded && NavigationItem::query()->count() === 0) {
                return $this->defaultNavigation();
            }

            return NavigationItem::query()
                ->enabled()
                ->ordered()
                ->get()
                ->filter(fn (NavigationItem $item): bool => filled($item->label))
                ->map(fn (NavigationItem $item): array => [
                    'label' => (string) $item->label,
                    'route' => $item->route_name,
                    'route_name' => $item->route_name,
                    'section' => filled($item->section) ? $item->section : null,
                    'href' => $item->url(),
                    'show_desktop' => (bool) $item->show_desktop,
                    'show_mobile' => (bool) $item->show_mobile,
                ])
                ->values()
                ->all();
        } catch (Throwable) {
            return $this->defaultNavigation();
        }
    }

    /**
     * Resolve a saved CTA target token to a real URL.
     */
    public static function targetUrl(?string $target): string
    {
        $target = trim((string) $target);

        $pageRoutes = [
            'about-page' => 'about',
            'skills-page' => 'skills',
            'projects-page' => 'projects.index',
            'contact-page' => 'contact',
        ];

        if (isset($pageRoutes[$target]) && Route::has($pageRoutes[$target])) {
            return route($pageRoutes[$target]);
        }

        if (str_starts_with($target, 'route:')) {
            $route = substr($target, 6);

            return Route::has($route) ? route($route) : route('home');
        }

        if (str_starts_with($target, '#')) {
            return route('home').$target;
        }

        if (array_key_exists($target, self::TARGETS)) {
            return route('home').'#'.$target;
        }

        return route('home');
    }

    public function markSeeded(string $area): void
    {
        $key = match ($area) {
            'skills' => self::SKILLS_SEEDED,
            'experiences' => self::EXPERIENCES_SEEDED,
            'navigation' => self::NAVIGATION_SEEDED,
            'technologies' => self::TECHNOLOGIES_SEEDED,
            default => null,
        };

        if ($key !== null) {
            Setting::put($key, '1');
        }
    }

    /**
     * The original config technology list, shaped like an editable object.
     *
     * @return list<array<string, mixed>>
     */
    public function defaultTechnologies(): array
    {
        $positions = [[6, 22], [94, 55], [8, 86]];
        $delays = [0, 1900, 3700];

        return collect((array) config('portfolio.technologies', []))
            ->values()
            ->map(function (mixed $name, int $index) use ($positions, $delays): array {
                $name = (string) $name;
                $slot = $index % 3;

                return [
                    'id' => null,
                    'name' => $name,
                    'slug' => (string) str($name)->slug(),
                    'kind' => 'technology',
                    'description' => '',
                    'icon' => 'sparkle',
                    'has_icon' => false,
                    'image_path' => null,
                    'image' => null,
                    'link' => null,
                    'size' => 'md',
                    'position_x' => $positions[$slot][0],
                    'position_y' => $positions[$slot][1],
                    'animation' => 'float',
                    'animation_delay' => $delays[$slot],
                    'is_floating' => false,
                    'show_in_marquee' => true,
                ];
            })
            ->all();
    }

    /**
     * @return list<array{key: string, title: string, icon: string, summary: string, items: list<array{name: string, description: string}>}>
     */
    private function defaultSkillGroups(): array
    {
        return collect((array) config('portfolio.skills', []))
            ->map(fn (array $group): array => [
                'key' => (string) ($group['key'] ?? 'default'),
                'title' => (string) ($group['title'] ?? ''),
                'icon' => (string) ($group['icon'] ?? 'sparkle'),
                'summary' => (string) ($group['summary'] ?? ''),
                'items' => collect((array) ($group['items'] ?? []))
                    ->map(fn (array $item): array => [
                        'name' => (string) ($item['name'] ?? ''),
                        'description' => (string) ($item['description'] ?? ''),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{step: string, title: string, company: string, description: string, period: string}>
     */
    private function defaultExperiences(): array
    {
        return collect((array) config('portfolio.experience_items', []))
            ->map(fn (array $item): array => [
                'step' => (string) ($item['step'] ?? ''),
                'title' => (string) ($item['title'] ?? ''),
                'company' => (string) ($item['company'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
                'period' => '',
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{label: string, route: string, route_name: string, section: string|null, href: string, show_desktop: bool, show_mobile: bool}>
     */
    private function defaultNavigation(): array
    {
        return collect((array) config('portfolio.navigation', []))
            ->map(function (array $item): array {
                $route = (string) ($item['route'] ?? 'home');
                $section = filled($item['section'] ?? null) ? (string) $item['section'] : null;

                return [
                    'label' => (string) ($item['label'] ?? ''),
                    'route' => $route,
                    'route_name' => $route,
                    'section' => $section,
                    'href' => $section !== null
                        ? route('home').'#'.$section
                        : (Route::has($route) ? route($route) : route('home')),
                    'show_desktop' => true,
                    'show_mobile' => true,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    private function section(string $key, array $defaults): array
    {
        try {
            $decoded = json_decode((string) Setting::get($key, ''), true);

            return is_array($decoded)
                ? $this->merge($defaults, $this->normalise($decoded))
                : $defaults;
        } catch (Throwable) {
            return $defaults;
        }
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function saveSection(string $key, array $content): void
    {
        Setting::put(
            $key,
            json_encode($this->normalise($content), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }

    /**
     * Treat a cleared scalar as an empty string rather than null.
     *
     * Laravel converts empty form fields to null. If null reaches the stored
     * JSON, Blade's `??` operator cannot tell "the editor cleared this" apart
     * from "this key was never saved" and falls back to the old default copy.
     * Normalising here makes an intentional empty value authoritative.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private function normalise(array $content): array
    {
        foreach ($content as $key => $value) {
            if ($value === null) {
                $content[$key] = '';

                continue;
            }

            if (is_array($value)) {
                $content[$key] = $this->normalise($value);
            }
        }

        return $content;
    }

    /**
     * Merge stored content over defaults without dropping new keys added to
     * the defaults after an installation has already saved its content.
     *
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    private function merge(array $defaults, array $stored): array
    {
        foreach ($stored as $key => $value) {
            if (
                is_array($value)
                && isset($defaults[$key])
                && is_array($defaults[$key])
                && ! array_is_list($value)
                && ! array_is_list($defaults[$key])
            ) {
                $defaults[$key] = $this->merge($defaults[$key], $value);

                continue;
            }

            $defaults[$key] = $value;
        }

        return $defaults;
    }
}
