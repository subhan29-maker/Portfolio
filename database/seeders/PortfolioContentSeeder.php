<?php

namespace Database\Seeders;

use App\Models\Experience;
use App\Models\NavigationItem;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Support\PortfolioContent;
use Illuminate\Database\Seeder;

/**
 * Copy the original portfolio content into the CMS tables.
 *
 * Re-running is safe: categories, skills, experience entries, navigation
 * items and page copy are only created when missing, so edits made in the
 * dashboard are never overwritten by a later seed.
 */
class PortfolioContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSkills();
        $this->seedExperiences();
        $this->seedNavigation();
        $this->seedPageContent();
    }

    private function seedSkills(): void
    {
        foreach ((array) config('portfolio.skills', []) as $categoryIndex => $group) {
            $slug = (string) ($group['key'] ?? '');
            $title = (string) ($group['title'] ?? '');

            if ($slug === '' || $title === '') {
                continue;
            }

            $category = SkillCategory::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $title,
                    'icon' => $group['icon'] ?? null,
                    'summary' => $group['summary'] ?? null,
                    'sort_order' => $categoryIndex + 1,
                    'is_enabled' => true,
                ],
            );

            foreach ((array) ($group['items'] ?? []) as $itemIndex => $item) {
                $name = (string) ($item['name'] ?? '');

                if ($name === '') {
                    continue;
                }

                Skill::query()->firstOrCreate(
                    [
                        'skill_category_id' => $category->id,
                        'name' => $name,
                    ],
                    [
                        'description' => $item['description'] ?? null,
                        'sort_order' => $itemIndex + 1,
                        'is_enabled' => true,
                    ],
                );
            }
        }

        app(PortfolioContent::class)->markSeeded('skills');
    }

    private function seedExperiences(): void
    {
        foreach ((array) config('portfolio.experience_items', []) as $index => $item) {
            $title = (string) ($item['title'] ?? '');

            if ($title === '') {
                continue;
            }

            Experience::query()->firstOrCreate(
                ['title' => $title],
                [
                    'step' => $item['step'] ?? null,
                    'company' => $item['company'] ?? null,
                    'description' => $item['description'] ?? null,
                    'start_date' => $item['start_date'] ?? null,
                    'end_date' => $item['end_date'] ?? null,
                    'is_current' => (bool) ($item['is_current'] ?? false),
                    'sort_order' => $index + 1,
                    'is_enabled' => true,
                ],
            );
        }

        app(PortfolioContent::class)->markSeeded('experiences');
    }

    private function seedNavigation(): void
    {
        foreach ((array) config('portfolio.navigation', []) as $index => $item) {
            $label = (string) ($item['label'] ?? '');

            if ($label === '') {
                continue;
            }

            NavigationItem::query()->firstOrCreate(
                [
                    'label' => $label,
                    'route_name' => (string) ($item['route'] ?? 'home'),
                    'section' => $item['section'] ?? null,
                ],
                [
                    'sort_order' => $index + 1,
                    'is_enabled' => true,
                    'show_desktop' => true,
                    'show_mobile' => true,
                ],
            );
        }

        app(PortfolioContent::class)->markSeeded('navigation');
    }

    private function seedPageContent(): void
    {
        if (Setting::get(PortfolioContent::ABOUT) === null) {
            Setting::put(
                PortfolioContent::ABOUT,
                json_encode(config('portfolio.content.about', []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            );
        }

        if (Setting::get(PortfolioContent::CONTACT) === null) {
            Setting::put(
                PortfolioContent::CONTACT,
                json_encode(config('portfolio.content.contact', []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            );
        }
    }
}
