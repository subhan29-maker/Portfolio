<?php

namespace Tests\Feature;

use App\Enums\ProjectLiveStatus;
use App\Models\Project;
use App\Portfolio\ProjectRepository;
use Database\Seeders\ProjectsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortfolioPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The public pages read published rows, so the starter content has to
        // be in the database exactly as it is on a freshly installed site.
        $this->seed(ProjectsSeeder::class);
    }

    public function test_home_page_renders_the_hero_and_featured_projects(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeText('Subhan');
        $response->assertSeeText('Full-Stack Developer');
        $response->assertSeeText('View projects');
        $response->assertSeeText('Inventory Dashboard');
        $response->assertSee('data-hero-scene', false);
        $response->assertSee('hero__scene-fallback-core', false);
        $response->assertSee('hero__orbit--one', false);
        $response->assertSee('data-warp-field', false);
        $response->assertSee('data-speed="15"', false);
    }

    public function test_about_page_renders_experience_honestly(): void
    {
        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertSeeText('Two years of learning, six months of building');
        $response->assertSeeText('Around six months of hands-on development');
    }

    public function test_skills_page_lists_skill_groups_and_technologies(): void
    {
        $response = $this->get(route('skills'));

        $response->assertOk();
        $response->assertSeeText('Frontend');
        $response->assertSeeText('Backend');
        $response->assertSeeText('Tools');
        $response->assertSeeText('Laravel');
        $response->assertSeeText('MySQL');
        $response->assertSeeText('Database Integration');
        $response->assertSeeText('Redis');
        $response->assertSeeText('VS Code');
        $response->assertSeeText('Visual Studio Code');
    }

    public function test_projects_index_lists_every_project_and_flags_placeholders(): void
    {
        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertSeeText('Inventory Dashboard');
        $response->assertSeeText('ThinkCode CRM');
        $response->assertSeeText('Portfolio CRM');
        $response->assertSeeText('Developer Portfolio');
        $response->assertSeeText('Developer Portfolio');

        // The "everything is a placeholder" notice is hidden once a real project is listed.
        $response->assertDontSeeText('These entries are placeholders');

        // The remaining demo entries are still labelled individually.
        $response->assertSeeText('Demo placeholder');
    }

    public function test_project_detail_page_renders_for_a_known_slug(): void
    {
        $response = $this->get(route('projects.show', 'inventory-dashboard'));

        $response->assertOk();
        $response->assertSeeText('Inventory Dashboard');
        $response->assertSeeText('Overview');
        $response->assertSeeText('Key features');
        $response->assertSeeText('Demo placeholder');
        $response->assertSee('Inventory Dashboard — stock overview placeholder screenshot', false);
    }

    public function test_unknown_project_slug_returns_a_not_found_response(): void
    {
        $this->get(route('projects.show', 'this-project-does-not-exist'))->assertNotFound();
    }

    public function test_unknown_route_renders_the_custom_not_found_page(): void
    {
        $response = $this->get('/a-page-that-was-never-published');

        $response->assertNotFound();
        $response->assertSeeText("That page doesn't exist");
        $response->assertSeeText('Back to home');
    }

    public function test_every_page_has_a_unique_title_and_a_meta_description(): void
    {
        $pages = [
            route('home') => 'Subhan — Full-Stack Developer',
            route('about') => 'About — Subhan',
            route('skills') => 'Skills — Subhan',
            route('projects.index') => 'Projects — Subhan',
            route('contact') => 'Contact — Subhan',
            route('projects.show', 'inventory-dashboard') => 'Inventory Dashboard — Subhan',
        ];

        foreach ($pages as $url => $title) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('<title>'.$title.'</title>', false);
            $response->assertSee('<meta name="description" content="', false);
            $response->assertSee('<link rel="canonical" href="'.$url.'">', false);
        }

        $this->assertSame(count($pages), count(array_unique($pages)), 'Page titles must be unique.');
    }

    public function test_sitemap_lists_public_pages_and_published_projects_only(): void
    {
        Project::factory()->unpublished()->create([
            'title' => 'Hidden Project',
            'slug' => 'hidden-project',
        ]);

        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false);
        $response->assertSee('<loc>'.route('home').'</loc>', false);
        $response->assertSee('<loc>'.route('projects.index').'</loc>', false);
        $response->assertSee('<loc>'.route('projects.show', 'inventory-dashboard').'</loc>', false);
        $response->assertSee('<lastmod>', false);
        $response->assertDontSee('hidden-project', false);
    }

    public function test_navigation_indexes_every_home_section_on_the_bar_and_in_the_mobile_menu(): void
    {
        $response = $this->get(route('home'));

        // The floating header carries the brand, the primary navigation,
        // a contact CTA and the mobile menu trigger.
        $response->assertSee('class="brand"', false);
        $response->assertSee('data-menu-toggle', false);
        $response->assertSee('data-mobile-menu', false);
        $response->assertSee('aria-current="location"', false);
        $response->assertSeeText("Let's talk");
        $response->assertSee('mailto:'.config('portfolio.profile.email'), false);

        $html = (string) $response->getContent();

        preg_match('/<nav class="site-nav".*?<\/nav>/s', $html, $desktop);
        preg_match('/<nav class="mobile-menu__nav".*?<\/nav>/s', $html, $mobile);

        $this->assertNotEmpty($desktop, 'The primary navigation should render.');
        $this->assertNotEmpty($mobile, 'The mobile navigation should render.');

        $sections = ['home', 'about', 'skills', 'experience', 'projects', 'contact'];

        foreach ([$desktop[0], $mobile[0]] as $navigation) {
            foreach ($sections as $section) {
                $this->assertStringContainsString(route('home').'#'.$section, $navigation);
            }

            $this->assertStringContainsString('data-section-link', $navigation);
        }

        // The dedicated pages stay published and reachable from the content.
        $this->get(route('about'))->assertOk();
        $this->get(route('skills'))->assertOk();
        $this->get(route('contact'))->assertOk();
    }

    public function test_project_showcase_exposes_live_and_github_actions_only_when_urls_exist(): void
    {
        Project::factory()->published()->create([
            'title' => 'Linked Project',
            'slug' => 'linked-project',
            'live_demo_url' => 'https://example.test/live-demo',
            'repository_url' => 'https://github.com/example/linked-project',
        ]);

        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertSee('class="worklist__ext"', false);
        $response->assertSee('https://example.test/live-demo', false);
        $response->assertSee('https://github.com/example/linked-project', false);
        $response->assertSeeText('Live');
        $response->assertSeeText('GitHub');
    }

    /**
     * @return array<string, array{ProjectLiveStatus, bool, string, bool}>
     */
    public static function liveStatusDisplayCases(): array
    {
        return [
            'automatic follows a saved URL' => [ProjectLiveStatus::Automatic, true, 'Live', true],
            'automatic without a URL is not yet live' => [ProjectLiveStatus::Automatic, false, 'Live Not Yet', false],
            'manual live links when a URL exists' => [ProjectLiveStatus::ManualLive, true, 'Live', true],
            'manual live has no link when the URL is empty' => [ProjectLiveStatus::ManualLive, false, 'Live', false],
            'manual not yet overrides a saved URL' => [ProjectLiveStatus::ManualNotYet, true, 'Live Not Yet', false],
        ];
    }

    #[DataProvider('liveStatusDisplayCases')]
    public function test_public_pages_show_the_saved_live_status_and_link_only_when_allowed(
        ProjectLiveStatus $mode,
        bool $hasUrl,
        string $expectedLabel,
        bool $expectsLink,
    ): void {
        $url = $hasUrl ? 'https://live-status.example/app' : null;

        Project::factory()->published()->create([
            'title' => 'Live Status Project',
            'slug' => 'live-status-project',
            'live_demo_url' => $url,
            'live_status' => $mode,
        ]);

        $detail = $this->get(route('projects.show', 'live-status-project'));

        $detail->assertOk()
            ->assertSeeText('Live status')
            ->assertSeeText($expectedLabel);

        $index = $this->get(route('projects.index'));

        $index->assertOk()
            ->assertSeeText('Live Status Project');

        if ($expectsLink) {
            $detail->assertSee('href="'.$url.'"', false)->assertSeeText('View Live');
            $index->assertSee('href="'.$url.'"', false);
        } else {
            $detail->assertDontSeeText('View Live');

            if ($hasUrl) {
                $detail->assertDontSee((string) $url, false);
                $index->assertDontSee((string) $url, false);
            }
        }

        if ($expectedLabel === 'Live Not Yet') {
            $detail->assertDontSeeText('View Live');
        } else {
            $detail->assertDontSeeText('Live Not Yet');
        }
    }

    public function test_footer_renders_a_whatsapp_link_only_when_a_number_is_configured(): void
    {
        config(['portfolio.profile.whatsapp' => '+92 300 1234567']);

        $withNumber = $this->get(route('home'));

        $withNumber->assertOk();
        $withNumber->assertSee('https://wa.me/923001234567', false);
        $withNumber->assertSeeText('+92 300 1234567');

        config(['portfolio.profile.whatsapp' => '']);

        $withoutNumber = $this->get(route('home'));

        $withoutNumber->assertOk();
        $withoutNumber->assertDontSee('wa.me', false);
    }

    public function test_project_repository_exposes_ordered_projects_and_related_ones(): void
    {
        $projects = app(ProjectRepository::class);

        $this->assertCount(4, $projects->all());
        $this->assertSame('inventory-dashboard', $projects->all()->first()->slug);

        $related = $projects->related($projects->findOrFail('inventory-dashboard'));

        $this->assertTrue($related->every(fn ($project) => $project->slug !== 'inventory-dashboard'));
    }
}
