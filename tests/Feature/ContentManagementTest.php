<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Experience;
use App\Models\NavigationItem;
use App\Models\Project;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\User;
use Database\Seeders\ProjectsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProjectsSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_home_hero_content_can_be_edited_and_appears_on_the_public_site(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.home.update'), [
                'name' => 'Ayesha Malik',
                'role' => 'Laravel Engineer',
                'hero_label' => 'Hello from Karachi',
                'hero_headline' => 'Building calm, useful software',
                'hero_lead' => 'I turn careful interfaces into dependable Laravel applications.',
                'availability' => 'Booking projects for next month',
                'hero_primary_label' => 'Browse selected work',
                'hero_primary_target' => 'projects',
                'hero_secondary_label' => 'Send a brief',
                'hero_secondary_target' => 'contact',
            ])
            ->assertRedirect(route('admin.home.edit'))
            ->assertSessionHasNoErrors();

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeText('Ayesha Malik');
        $response->assertSeeText('Laravel Engineer');
        $response->assertSeeText('Hello from Karachi');
        $response->assertSeeText('Building calm, useful software');
        $response->assertSeeText('I turn careful interfaces into dependable Laravel applications.');
        $response->assertSeeText('Booking projects for next month');
        $response->assertSeeText('Browse selected work');
        $response->assertSeeText('Send a brief');
        $response->assertSee(route('home').'#projects', false);
        $response->assertSee(route('home').'#contact', false);
    }

    public function test_home_hero_rejects_an_unknown_call_to_action_target(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.home.update'), [
                'name' => 'Subhan',
                'role' => 'Full-Stack Developer',
                'hero_primary_target' => 'https://example.test/not-allowed',
                'hero_secondary_target' => 'contact',
            ])
            ->assertSessionHasErrors('hero_primary_target');
    }

    public function test_about_content_controls_the_about_page_and_homepage_preview(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.about.update'), [
                'eyebrow' => 'Profile',
                'index' => '02',
                'title' => 'A developer who reads the whole request',
                'lead' => 'Custom About introduction.',
                'meta' => 'Open to focused Laravel work',
                'story_eyebrow' => 'The short version',
                'story_title' => 'Careful interfaces, dependable backends',
                'story_paragraphs' => "First custom story paragraph.\nSecond custom story paragraph.",
                'facts' => "Focus | Laravel applications\nEditor | PhpStorm",
                'education' => 'BS Computer Science',
                'courses' => "Laravel from scratch\nModern CSS",
                'journey_eyebrow' => 'Timeline',
                'journey_title' => 'A measured path into development',
                'journey_lead' => 'Custom timeline introduction.',
                'journey_link_label' => 'Browse the work',
                'principles_eyebrow' => 'Approach',
                'principles_title' => 'How the work gets done',
                'principles_lead' => 'Custom principles introduction.',
                'principles' => "Readable first | Clear names and small methods.\nTest the boundary | Validate every request.",
                'focus_eyebrow' => 'Next',
                'focus_title' => 'What comes next',
                'focus_lead' => 'Custom focus introduction.',
                'focus_items' => "Automated testing\nQuery performance",
                'cta_title' => 'Start a conversation',
                'cta_lead' => 'Tell me what you are building.',
                'preview_eyebrow' => 'Introduction',
                'preview_title' => 'I build the interface <em>and</em> the application.',
                'preview_paragraphs' => "Custom homepage preview paragraph.\nA second preview paragraph.",
                'preview_stats' => "03 | Years learning | years\n09 | Months building | months",
                'preview_journey_label' => 'Read the timeline',
                'preview_contact_label' => 'Talk to me',
            ])
            ->assertRedirect(route('admin.about.edit'))
            ->assertSessionHasNoErrors();

        $about = $this->get(route('about'));
        $about->assertOk();
        $about->assertSeeText('A developer who reads the whole request');
        $about->assertSeeText('Careful interfaces, dependable backends');
        $about->assertSeeText('First custom story paragraph.');
        $about->assertSeeText('BS Computer Science');
        $about->assertSeeText('Modern CSS');
        $about->assertSeeText('A measured path into development');
        $about->assertSeeText('Readable first');
        $about->assertSeeText('What comes next');
        $about->assertSeeText('Query performance');
        $about->assertSeeText('Start a conversation');

        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSeeText('Custom homepage preview paragraph.');
        $home->assertSeeText('Years learning');
        $home->assertSeeText('Read the timeline');
        $home->assertSeeText('Talk to me');
        $home->assertSee('I build the interface <em>and</em> the application.', false);
    }

    public function test_contact_content_controls_both_contact_forms_copy(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.contact.update'), [
                'eyebrow' => 'Say hello',
                'index' => '06',
                'title' => 'Tell me about the product',
                'lead' => 'A custom contact introduction.',
                'meta' => 'Usually replies within two days',
                'channels_eyebrow' => 'Direct lines',
                'channels_title' => 'Ways to reach me',
                'hints_title' => 'Useful context',
                'hints_items' => "The goal of the build\nThe deadline",
                'form_eyebrow' => 'Brief',
                'form_title' => 'Share the details',
                'form_lead' => 'A few sentences are enough.',
                'home_eyebrow' => 'Contact',
                'home_title' => 'Let us build something <em>useful</em>.',
                'home_lead' => 'Custom homepage contact introduction.',
                'home_form_eyebrow' => 'Project brief',
                'home_form_title' => 'Tell me what you need',
                'home_form_lead' => 'Custom homepage form introduction.',
            ])
            ->assertRedirect(route('admin.contact.edit'))
            ->assertSessionHasNoErrors();

        $contact = $this->get(route('contact'));
        $contact->assertOk();
        $contact->assertSeeText('Tell me about the product');
        $contact->assertSeeText('Ways to reach me');
        $contact->assertSeeText('The deadline');
        $contact->assertSeeText('Share the details');

        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSeeText('Custom homepage contact introduction.');
        $home->assertSeeText('Tell me what you need');
        $home->assertSee('Let us build something <em>useful</em>.', false);
    }

    public function test_footer_details_are_saved_once_and_reused_by_the_public_footer(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.footer.update'), [
                'name' => 'Subhan Rasheed',
                'email' => 'footer@example.com',
                'whatsapp' => '+92 300 7654321',
            ])
            ->assertRedirect(route('admin.footer.edit'))
            ->assertSessionHasNoErrors();

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeText('Subhan Rasheed');
        $response->assertSee('mailto:footer@example.com', false);
        $response->assertSee('https://wa.me/923007654321', false);
    }

    public function test_skill_categories_and_skills_can_be_created_ordered_and_hidden(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.skill-categories.store'), [
                'name' => 'Testing',
                'slug' => 'testing',
                'icon' => 'check',
                'summary' => 'Automated checks that keep changes safe.',
                'sort_order' => 9,
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.skills.index'))
            ->assertSessionHasNoErrors();

        $category = SkillCategory::query()->where('slug', 'testing')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.skill-categories.update', $category), [
                'name' => 'Testing & QA',
                'slug' => 'testing',
                'icon' => 'check',
                'summary' => 'Updated automated checks summary.',
                'sort_order' => 9,
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.skills.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Testing & QA', $category->fresh()->name);

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Testing & QA')
            ->assertSeeText('Updated automated checks summary.');

        $this->actingAs($admin)
            ->post(route('admin.skills.store'), [
                'skill_category_id' => $category->id,
                'name' => 'Pest Testing',
                'description' => 'Feature and unit tests with clear assertions.',
                'sort_order' => 1,
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.skills.index'))
            ->assertSessionHasNoErrors();

        $skill = Skill::query()->where('name', 'Pest Testing')->firstOrFail();

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Testing & QA')
            ->assertSeeText('Updated automated checks summary.')
            ->assertSeeText('Pest Testing');

        $this->actingAs($admin)
            ->put(route('admin.skills.update', $skill), [
                'skill_category_id' => $category->id,
                'name' => 'Pest and PHPUnit',
                'description' => 'Updated test description.',
                'sort_order' => 1,
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.skills.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Pest and PHPUnit', $skill->fresh()->name);

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Pest and PHPUnit')
            ->assertSeeText('Updated test description.');

        $this->actingAs($admin)
            ->patch(route('admin.skills.toggle', $skill))
            ->assertRedirect();

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Testing & QA')
            ->assertDontSeeText('Pest and PHPUnit');

        $this->actingAs($admin)
            ->post(route('admin.skills.store'), [
                'skill_category_id' => $category->id,
                'name' => 'Browser Testing',
                'sort_order' => 2,
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.skills.index'));

        $browser = Skill::query()->where('name', 'Browser Testing')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.skills.move', [$browser, 'up']))
            ->assertRedirect();

        $this->assertSame(1, (int) $browser->fresh()->sort_order);
        $this->assertSame(2, (int) $skill->fresh()->sort_order);

        $this->actingAs($admin)
            ->patch(route('admin.skill-categories.toggle', $category))
            ->assertRedirect();

        $this->get(route('skills'))
            ->assertOk()
            ->assertDontSeeText('Testing & QA')
            ->assertDontSeeText('Browser Testing');

        $this->actingAs($admin)
            ->patch(route('admin.skill-categories.toggle', $category))
            ->assertRedirect();

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Testing & QA')
            ->assertSeeText('Browser Testing');

        $this->actingAs($admin)
            ->delete(route('admin.skill-categories.destroy', $category))
            ->assertRedirect(route('admin.skills.index'));

        $this->assertDatabaseMissing('skill_categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('skills', ['skill_category_id' => $category->id]);
    }

    public function test_a_skill_can_move_to_another_category_without_a_manual_position(): void
    {
        $admin = $this->admin();
        $frontend = SkillCategory::create([
            'name' => 'Frontend',
            'slug' => 'frontend',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
        $backend = SkillCategory::create([
            'name' => 'Backend',
            'slug' => 'backend',
            'sort_order' => 2,
            'is_enabled' => true,
        ]);
        $skill = Skill::create([
            'skill_category_id' => $frontend->id,
            'name' => 'Blade',
            'description' => 'Server-rendered templates.',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.skills.update', $skill), [
                'skill_category_id' => $backend->id,
                'name' => 'Blade templates',
                'description' => 'Now grouped with backend work.',
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.skills.index'))
            ->assertSessionHasNoErrors();

        $skill->refresh();

        $this->assertSame($backend->id, $skill->skill_category_id);
        $this->assertSame(1, (int) $skill->sort_order);
    }

    public function test_experience_entries_control_both_public_timelines(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.experience.store'), [
                'step' => 'Freelance',
                'title' => 'Building a custom booking system',
                'company' => 'Independent',
                'description' => 'A real project with scheduling, notifications and an admin dashboard.',
                'start_date' => '2025-02-01',
                'is_current' => '1',
                'sort_order' => 1,
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.experience.index'))
            ->assertSessionHasNoErrors();

        $experience = Experience::query()->where('title', 'Building a custom booking system')->firstOrFail();
        $this->assertTrue($experience->is_current);
        $this->assertNull($experience->end_date);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Building a custom booking system')
            ->assertSeeText('Independent')
            ->assertSeeText('A real project with scheduling, notifications and an admin dashboard.');

        $this->get(route('about'))
            ->assertOk()
            ->assertSeeText('Building a custom booking system');

        $this->actingAs($admin)
            ->put(route('admin.experience.update', $experience), [
                'step' => 'Freelance',
                'title' => 'Building a booking and invoicing system',
                'company' => 'Independent',
                'description' => 'Updated project description with invoicing.',
                'start_date' => '2025-02-01',
                'is_current' => '1',
                'sort_order' => 1,
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.experience.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Building a booking and invoicing system', $experience->fresh()->title);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Building a booking and invoicing system')
            ->assertSeeText('Updated project description with invoicing.');

        $this->get(route('about'))
            ->assertOk()
            ->assertSeeText('Building a booking and invoicing system');

        $this->actingAs($admin)
            ->patch(route('admin.experience.toggle', $experience))
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Building a booking and invoicing system');
    }

    public function test_navigation_items_are_limited_to_real_routes_and_sections(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.navigation.store'), [
                'label' => 'Journal',
                'route_name' => 'about',
                'section' => 'about',
                'sort_order' => 7,
                'is_enabled' => '1',
                'show_desktop' => '1',
                'show_mobile' => '1',
            ])
            ->assertRedirect(route('admin.navigation.index'))
            ->assertSessionHasNoErrors();

        $item = NavigationItem::query()->where('label', 'Journal')->firstOrFail();
        $this->assertSame('home', $item->route_name);
        $this->assertSame(route('home').'#about', $item->url());

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Journal')
            ->assertSee(route('home').'#about', false);

        $this->actingAs($admin)
            ->put(route('admin.navigation.update', $item), [
                'label' => 'Notes',
                'route_name' => 'about',
                'section' => 'contact',
                'sort_order' => 7,
                'is_enabled' => '1',
                'show_desktop' => '1',
                'show_mobile' => '1',
            ])
            ->assertRedirect(route('admin.navigation.index'))
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('Notes', $item->label);
        $this->assertSame('home', $item->route_name);
        $this->assertSame(route('home').'#contact', $item->url());

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Notes')
            ->assertSee(route('home').'#contact', false)
            ->assertDontSeeText('Journal');

        $this->actingAs($admin)
            ->post(route('admin.navigation.store'), [
                'label' => 'Broken',
                'route_name' => 'about',
                'section' => 'missing-section',
                'is_enabled' => '1',
                'show_desktop' => '1',
                'show_mobile' => '1',
            ])
            ->assertSessionHasErrors('section');

        $this->actingAs($admin)
            ->patch(route('admin.navigation.toggle', $item))
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Notes');
    }

    public function test_cms_routes_require_an_authenticated_admin(): void
    {
        $this->get(route('admin.home.edit'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.home.edit'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->put(route('admin.about.update'), [
                'title' => 'Nope',
                'story_title' => 'Nope',
                'journey_title' => 'Nope',
            ])
            ->assertForbidden();
    }

    public function test_every_editable_admin_page_has_a_save_changes_button(): void
    {
        $admin = $this->admin();

        $category = SkillCategory::create([
            'name' => 'Frontend',
            'slug' => 'frontend',
            'summary' => 'Interfaces and interactions.',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $skill = Skill::create([
            'skill_category_id' => $category->id,
            'name' => 'Blade',
            'description' => 'Server-rendered templates.',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $experience = Experience::create([
            'step' => 'Learning',
            'title' => 'Building the first portfolio',
            'company' => 'Independent',
            'start_date' => '2024-01-01',
            'is_current' => true,
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $navigation = NavigationItem::create([
            'label' => 'About',
            'route_name' => 'home',
            'section' => 'about',
            'sort_order' => 1,
            'is_enabled' => true,
            'show_desktop' => true,
            'show_mobile' => true,
        ]);

        $project = Project::query()->firstOrFail();

        $pages = [
            route('admin.profile.edit'),
            route('admin.home.edit'),
            route('admin.about.edit'),
            route('admin.skills.index'),
            route('admin.skills.create'),
            route('admin.skills.edit', $skill),
            route('admin.skill-categories.create'),
            route('admin.skill-categories.edit', $category),
            route('admin.experience.index'),
            route('admin.experience.create'),
            route('admin.experience.edit', $experience),
            route('admin.projects.index'),
            route('admin.projects.create'),
            route('admin.projects.edit', $project),
            route('admin.navigation.index'),
            route('admin.navigation.create'),
            route('admin.navigation.edit', $navigation),
            route('admin.contact.edit'),
            route('admin.footer.edit'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('Save Changes')
                ->assertSee('data-save-form', false)
                ->assertSee('data-save-button', false);
        }
    }

    public function test_skills_bulk_save_updates_inline_fields_and_the_public_site(): void
    {
        $admin = $this->admin();

        $category = SkillCategory::create([
            'name' => 'Frontend',
            'slug' => 'frontend',
            'summary' => 'Interfaces and interactions.',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $skill = Skill::create([
            'skill_category_id' => $category->id,
            'name' => 'Blade',
            'description' => 'Server-rendered templates.',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.skills.index'))
            ->assertOk()
            ->assertSee('name="categories['.$category->id.'][id]"', false)
            ->assertSee('name="skills['.$skill->id.'][id]"', false);

        $payload = [
            'categories' => [
                $category->id => [
                    'id' => $category->id,
                    'name' => 'Interface craft',
                    'summary' => 'Updated category summary.',
                    'sort_order' => 4,
                    'is_enabled' => '1',
                ],
            ],
            'skills' => [
                $skill->id => [
                    'id' => $skill->id,
                    'skill_category_id' => $category->id,
                    'name' => 'Blade components',
                    'description' => 'Updated skill description.',
                    'sort_order' => 2,
                    'is_enabled' => '1',
                ],
            ],
        ];

        $this->actingAs($admin)
            ->put(route('admin.skills.bulk'), $payload)
            ->assertRedirect(route('admin.skills.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('saved', true);

        $this->assertDatabaseHas('skill_categories', [
            'id' => $category->id,
            'name' => 'Interface craft',
            'summary' => 'Updated category summary.',
            'sort_order' => 4,
            'is_enabled' => true,
        ]);

        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'name' => 'Blade components',
            'description' => 'Updated skill description.',
            'sort_order' => 2,
            'is_enabled' => true,
        ]);

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Interface craft')
            ->assertSeeText('Updated category summary.')
            ->assertSeeText('Blade components')
            ->assertSeeText('Updated skill description.');

        $payload['skills'][$skill->id]['is_enabled'] = '0';

        $this->actingAs($admin)
            ->put(route('admin.skills.bulk'), $payload)
            ->assertRedirect(route('admin.skills.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Interface craft')
            ->assertDontSeeText('Blade components');
    }

    public function test_experience_bulk_save_updates_the_public_timeline(): void
    {
        $admin = $this->admin();

        $experience = Experience::create([
            'step' => 'Learning',
            'title' => 'Original timeline title',
            'company' => 'Original Studio',
            'description' => 'Original timeline description.',
            'start_date' => '2024-01-01',
            'is_current' => true,
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.experience.index'))
            ->assertOk()
            ->assertSee('name="entries['.$experience->id.'][id]"', false);

        $payload = [
            'entries' => [
                $experience->id => [
                    'id' => $experience->id,
                    'step' => 'Freelance',
                    'title' => 'Updated timeline title',
                    'company' => 'Updated Studio',
                    'start_date' => '2024-02-01',
                    'end_date' => '2025-03-01',
                    'is_current' => '0',
                    'sort_order' => 3,
                    'is_enabled' => '1',
                ],
            ],
        ];

        $this->actingAs($admin)
            ->put(route('admin.experience.bulk'), $payload)
            ->assertRedirect(route('admin.experience.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('saved', true);

        $experience->refresh();

        $this->assertSame('Updated timeline title', $experience->title);
        $this->assertSame('Updated Studio', $experience->company);
        $this->assertSame('2024-02-01', $experience->start_date->format('Y-m-d'));
        $this->assertSame('2025-03-01', $experience->end_date->format('Y-m-d'));
        $this->assertFalse($experience->is_current);
        $this->assertSame(3, $experience->sort_order);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Updated timeline title')
            ->assertSeeText('Updated Studio');

        $this->get(route('about'))
            ->assertOk()
            ->assertSeeText('Updated timeline title');

        $payload['entries'][$experience->id]['is_enabled'] = '0';

        $this->actingAs($admin)
            ->put(route('admin.experience.bulk'), $payload)
            ->assertRedirect(route('admin.experience.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Updated timeline title');
    }

    public function test_navigation_bulk_save_updates_the_public_header(): void
    {
        $admin = $this->admin();

        $item = NavigationItem::create([
            'label' => 'Journal',
            'route_name' => 'home',
            'section' => 'about',
            'sort_order' => 1,
            'is_enabled' => true,
            'show_desktop' => true,
            'show_mobile' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.navigation.index'))
            ->assertOk()
            ->assertSee('name="items['.$item->id.'][id]"', false);

        $payload = [
            'items' => [
                $item->id => [
                    'id' => $item->id,
                    'label' => 'Notes',
                    'sort_order' => 2,
                    'is_enabled' => '1',
                    'show_desktop' => '1',
                    'show_mobile' => '0',
                ],
            ],
        ];

        $this->actingAs($admin)
            ->put(route('admin.navigation.bulk'), $payload)
            ->assertRedirect(route('admin.navigation.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('saved', true);

        $item->refresh();

        $this->assertSame('Notes', $item->label);
        $this->assertTrue($item->show_desktop);
        $this->assertFalse($item->show_mobile);
        $this->assertSame(2, $item->sort_order);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Notes')
            ->assertSee(route('home').'#about', false);

        $payload['items'][$item->id]['is_enabled'] = '0';

        $this->actingAs($admin)
            ->put(route('admin.navigation.bulk'), $payload)
            ->assertRedirect(route('admin.navigation.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Notes');
    }

    public function test_projects_bulk_save_updates_the_public_portfolio(): void
    {
        $admin = $this->admin();

        $project = Project::factory()->published()->create([
            'title' => 'Original Project',
            'slug' => 'original-project',
            'summary' => 'Original summary.',
            'is_featured' => false,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('name="projects['.$project->id.'][id]"', false);

        $payload = [
            'projects' => [
                $project->id => [
                    'id' => $project->id,
                    'title' => 'Updated Project',
                    'summary' => 'Updated summary.',
                    'status' => ProjectStatus::Published->value,
                    'is_featured' => '1',
                    'sort_order' => 2,
                ],
            ],
        ];

        $this->actingAs($admin)
            ->put(route('admin.projects.bulk'), $payload)
            ->assertRedirect(route('admin.projects.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('saved', true);

        $project->refresh();

        $this->assertSame('Updated Project', $project->title);
        $this->assertSame('Updated summary.', $project->summary);
        $this->assertTrue($project->isFeatured());
        $this->assertSame(2, $project->sort_order);

        $this->get(route('projects.show', $project->slug))
            ->assertOk()
            ->assertSeeText('Updated Project')
            ->assertSeeText('Updated summary.');

        $payload['projects'][$project->id]['status'] = ProjectStatus::Draft->value;

        $this->actingAs($admin)
            ->put(route('admin.projects.bulk'), $payload)
            ->assertRedirect(route('admin.projects.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('projects.show', $project->slug))->assertNotFound();
    }

    public function test_bulk_saves_store_cleared_names_as_empty_strings(): void
    {
        $admin = $this->admin();

        $category = SkillCategory::create([
            'name' => 'Frontend',
            'slug' => 'frontend',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $skill = Skill::create([
            'skill_category_id' => $category->id,
            'name' => 'HTML',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $experience = Experience::create([
            'title' => 'Original timeline title',
            'is_current' => true,
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $item = NavigationItem::create([
            'label' => 'About',
            'route_name' => 'home',
            'section' => 'about',
            'sort_order' => 1,
            'is_enabled' => true,
            'show_desktop' => true,
            'show_mobile' => true,
        ]);

        $project = Project::query()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.skills.bulk'), [
                'categories' => [
                    $category->id => [
                        'id' => $category->id,
                        'name' => '',
                        'summary' => '',
                        'sort_order' => 1,
                        'is_enabled' => '1',
                    ],
                ],
                'skills' => [
                    $skill->id => [
                        'id' => $skill->id,
                        'skill_category_id' => $category->id,
                        'name' => '',
                        'description' => '',
                        'sort_order' => 1,
                        'is_enabled' => '1',
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('', $category->fresh()->name);
        $this->assertSame('', $skill->fresh()->name);

        $this->actingAs($admin)
            ->put(route('admin.experience.bulk'), [
                'entries' => [
                    $experience->id => [
                        'id' => $experience->id,
                        'step' => '',
                        'title' => '',
                        'company' => '',
                        'is_current' => '0',
                        'sort_order' => 1,
                        'is_enabled' => '1',
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('', $experience->fresh()->title);

        $this->actingAs($admin)
            ->put(route('admin.navigation.bulk'), [
                'items' => [
                    $item->id => [
                        'id' => $item->id,
                        'label' => '',
                        'sort_order' => 1,
                        'is_enabled' => '1',
                        'show_desktop' => '1',
                        'show_mobile' => '1',
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('', $item->fresh()->label);

        $this->actingAs($admin)
            ->put(route('admin.projects.bulk'), [
                'projects' => [
                    $project->id => [
                        'id' => $project->id,
                        'title' => '',
                        'summary' => '',
                        'status' => ProjectStatus::Draft->value,
                        'is_featured' => '0',
                        'sort_order' => $project->sort_order,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('', $project->fresh()->title);
    }

    public function test_bulk_saves_reject_invalid_rows(): void
    {
        $admin = $this->admin();

        $category = SkillCategory::create([
            'name' => 'Frontend',
            'slug' => 'frontend',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $experience = Experience::create([
            'title' => 'Original timeline title',
            'is_current' => true,
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $item = NavigationItem::create([
            'label' => 'About',
            'route_name' => 'home',
            'section' => 'about',
            'sort_order' => 1,
            'is_enabled' => true,
            'show_desktop' => true,
            'show_mobile' => true,
        ]);

        $project = Project::query()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.skills.bulk'), [
                'categories' => [
                    $category->id => [
                        'id' => $category->id,
                        'name' => 'Frontend',
                        'sort_order' => -1,
                        'is_enabled' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors('categories.'.$category->id.'.sort_order');

        $this->actingAs($admin)
            ->put(route('admin.experience.bulk'), [
                'entries' => [
                    $experience->id => [
                        'id' => $experience->id,
                        'title' => 'Valid title',
                        'is_current' => '0',
                        'sort_order' => -1,
                        'is_enabled' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors('entries.'.$experience->id.'.sort_order');

        $this->actingAs($admin)
            ->put(route('admin.experience.bulk'), [
                'entries' => [
                    $experience->id => [
                        'id' => $experience->id,
                        'title' => 'Valid title',
                        'start_date' => '2025-05-01',
                        'end_date' => '2025-04-01',
                        'is_current' => '0',
                        'sort_order' => 1,
                        'is_enabled' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors('entries.'.$experience->id.'.end_date');

        $this->actingAs($admin)
            ->put(route('admin.navigation.bulk'), [
                'items' => [
                    $item->id => [
                        'id' => $item->id,
                        'label' => 'About',
                        'sort_order' => -1,
                        'is_enabled' => '1',
                        'show_desktop' => '1',
                        'show_mobile' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors('items.'.$item->id.'.sort_order');

        $this->actingAs($admin)
            ->put(route('admin.projects.bulk'), [
                'projects' => [
                    $project->id => [
                        'id' => $project->id,
                        'title' => 'Valid title',
                        'status' => 'not-a-status',
                        'is_featured' => '1',
                        'sort_order' => 1,
                    ],
                ],
            ])
            ->assertSessionHasErrors('projects.'.$project->id.'.status');
    }

    public function test_bulk_saves_require_an_authenticated_admin(): void
    {
        $routes = [
            route('admin.skills.bulk'),
            route('admin.experience.bulk'),
            route('admin.navigation.bulk'),
            route('admin.projects.bulk'),
        ];

        foreach ($routes as $url) {
            $this->put($url, [])->assertRedirect(route('login'));
        }

        $user = User::factory()->create();

        foreach ($routes as $url) {
            $this->actingAs($user)->put($url, [])->assertForbidden();
        }
    }

    public function test_clearing_hero_copy_removes_the_custom_text_and_actions(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.home.update'), [
                'name' => 'Hero Name',
                'role' => 'Hero Role',
                'hero_label' => 'Hero Label',
                'hero_headline' => 'Hero Headline',
                'hero_lead' => 'Hero lead copy.',
                'availability' => 'Hero Availability',
                'hero_primary_label' => 'Hero Primary',
                'hero_primary_target' => 'projects',
                'hero_secondary_label' => 'Hero Secondary',
                'hero_secondary_target' => 'contact',
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Hero Name')
            ->assertSeeText('Hero Role')
            ->assertSeeText('Hero Label')
            ->assertSeeText('Hero Headline')
            ->assertSeeText('Hero lead copy.')
            ->assertSeeText('Hero Availability')
            ->assertSeeText('Hero Primary')
            ->assertSeeText('Hero Secondary');

        $this->actingAs($admin)
            ->put(route('admin.home.update'), [
                'name' => '',
                'role' => '',
                'hero_label' => '',
                'hero_headline' => '',
                'hero_lead' => '',
                'availability' => '',
                'hero_primary_label' => '',
                'hero_primary_target' => 'projects',
                'hero_secondary_label' => '',
                'hero_secondary_target' => 'contact',
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Hero Name')
            ->assertDontSeeText('Hero Role')
            ->assertDontSeeText('Hero Label')
            ->assertDontSeeText('Hero Headline')
            ->assertDontSeeText('Hero lead copy.')
            ->assertDontSeeText('Hero Availability')
            ->assertDontSeeText('Hero Primary')
            ->assertDontSeeText('Hero Secondary');
    }

    public function test_clearing_about_copy_hides_every_optional_block(): void
    {
        $admin = $this->admin();

        $payload = [
            'eyebrow' => 'About Eyebrow',
            'index' => '02',
            'title' => 'About Title',
            'lead' => 'About lead.',
            'meta' => 'About meta.',
            'story_eyebrow' => 'Story Eyebrow',
            'story_title' => 'Story Title',
            'story_paragraphs' => "Story paragraph one.\nStory paragraph two.",
            'facts' => 'Fact | Value',
            'education' => 'Education Value',
            'courses' => "Course One\nCourse Two",
            'journey_eyebrow' => 'Journey Eyebrow',
            'journey_title' => 'Journey Title',
            'journey_lead' => 'Journey lead.',
            'journey_link_label' => 'Journey Link',
            'principles_eyebrow' => 'Principles Eyebrow',
            'principles_title' => 'Principles Title',
            'principles_lead' => 'Principles lead.',
            'principles' => 'Principle One | Principle text.',
            'focus_eyebrow' => 'Focus Eyebrow',
            'focus_title' => 'Focus Title',
            'focus_lead' => 'Focus lead.',
            'focus_items' => "Focus one\nFocus two",
            'cta_title' => 'CTA Title',
            'cta_lead' => 'CTA lead.',
            'preview_eyebrow' => 'Preview Eyebrow',
            'preview_title' => 'Preview Title',
            'preview_paragraphs' => 'Preview paragraph.',
            'preview_stats' => '03 | Preview stat | years',
            'preview_journey_label' => 'Preview Journey',
            'preview_contact_label' => 'Preview Contact',
        ];

        $this->actingAs($admin)
            ->put(route('admin.about.update'), $payload)
            ->assertSessionHasNoErrors();

        $this->get(route('about'))
            ->assertOk()
            ->assertSeeText('About Title')
            ->assertSeeText('Story Title')
            ->assertSeeText('Journey Title')
            ->assertSeeText('Principles Title')
            ->assertSeeText('Focus Title')
            ->assertSeeText('CTA Title');

        $this->actingAs($admin)
            ->put(route('admin.about.update'), array_fill_keys(array_keys($payload), ''))
            ->assertSessionHasNoErrors();

        $this->get(route('about'))
            ->assertOk()
            ->assertDontSeeText('About Title')
            ->assertDontSeeText('Story Title')
            ->assertDontSeeText('Story paragraph one.')
            ->assertDontSeeText('Journey Title')
            ->assertDontSeeText('Principles Title')
            ->assertDontSeeText('Focus Title')
            ->assertDontSeeText('CTA Title')
            ->assertDontSeeText('A developer who likes the whole request')
            ->assertDontSeeText('Two years of learning, six months of building')
            ->assertDontSeeText('Principles I try to code by')
            ->assertDontSeeText("Where I'm heading next")
            ->assertDontSeeText('Want to know more?');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Preview Title')
            ->assertDontSeeText('Preview paragraph.')
            ->assertDontSeeText('Preview Journey')
            ->assertDontSeeText('Preview Contact');
    }

    public function test_clearing_contact_copy_hides_every_optional_block(): void
    {
        $admin = $this->admin();

        $payload = [
            'eyebrow' => 'Contact Eyebrow',
            'index' => '06',
            'title' => 'Contact Title',
            'lead' => 'Contact lead.',
            'meta' => 'Contact meta.',
            'channels_eyebrow' => 'Channels Eyebrow',
            'channels_title' => 'Channels Title',
            'hints_title' => 'Hints Title',
            'hints_items' => "Hint one\nHint two",
            'form_eyebrow' => 'Form Eyebrow',
            'form_title' => 'Form Title',
            'form_lead' => 'Form lead.',
            'home_eyebrow' => 'Home Eyebrow',
            'home_title' => 'Home Title',
            'home_lead' => 'Home lead.',
            'home_form_eyebrow' => 'Home Form Eyebrow',
            'home_form_title' => 'Home Form Title',
            'home_form_lead' => 'Home form lead.',
        ];

        $this->actingAs($admin)
            ->put(route('admin.contact.update'), $payload)
            ->assertSessionHasNoErrors();

        $this->get(route('contact'))
            ->assertOk()
            ->assertSeeText('Contact Title')
            ->assertSeeText('Contact meta.')
            ->assertSeeText('Channels Title')
            ->assertSeeText('Hints Title')
            ->assertSeeText('Form Title');

        $this->actingAs($admin)
            ->put(route('admin.contact.update'), array_fill_keys(array_keys($payload), ''))
            ->assertSessionHasNoErrors();

        $this->get(route('contact'))
            ->assertOk()
            ->assertDontSeeText('Contact Title')
            ->assertDontSeeText('Contact meta.')
            ->assertDontSeeText('I usually reply within one to two working days.')
            ->assertDontSeeText('Channels Title')
            ->assertDontSeeText('Hints Title')
            ->assertDontSeeText('Form Title')
            ->assertDontSeeText("Tell me what you're building")
            ->assertDontSeeText('How to reach me')
            ->assertDontSeeText('Helpful to include')
            ->assertDontSeeText('Tell me about it');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Home Title')
            ->assertDontSeeText('Home Form Title')
            ->assertDontSeeText("Let's build something worth using.");
    }

    public function test_clearing_footer_details_does_not_restore_configured_contacts(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.footer.update'), [
                'name' => 'Footer Name',
                'email' => 'footer-clear@example.com',
                'whatsapp' => '+92 300 1112223',
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Footer Name')
            ->assertSee('mailto:footer-clear@example.com', false)
            ->assertSee('https://wa.me/923001112223', false);

        $this->actingAs($admin)
            ->put(route('admin.footer.update'), [
                'name' => '',
                'email' => '',
                'whatsapp' => '',
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Footer Name')
            ->assertDontSee('mailto:footer-clear@example.com', false)
            ->assertDontSee('https://wa.me/923001112223', false)
            ->assertDontSee((string) config('portfolio.profile.email'), false);
    }

    public function test_deleting_every_skill_row_does_not_restore_the_configured_skills(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.skill-categories.store'), [
                'name' => 'Deletable Category',
                'summary' => 'Deletable category summary.',
                'sort_order' => 1,
                'is_enabled' => '1',
            ])
            ->assertSessionHasNoErrors();

        $category = SkillCategory::query()->where('name', 'Deletable Category')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.skills.store'), [
                'skill_category_id' => $category->id,
                'name' => 'Deletable Skill',
                'description' => 'Deletable skill description.',
                'sort_order' => 1,
                'is_enabled' => '1',
            ])
            ->assertSessionHasNoErrors();

        $skill = Skill::query()->where('name', 'Deletable Skill')->firstOrFail();

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Deletable Category')
            ->assertSeeText('Deletable category summary.')
            ->assertSeeText('Deletable Skill')
            ->assertSeeText('Deletable skill description.');

        $this->actingAs($admin)
            ->put(route('admin.skills.bulk'), [
                'categories' => [
                    $category->id => [
                        'id' => $category->id,
                        'name' => 'Deletable Category',
                        'summary' => '',
                        'sort_order' => 1,
                        'is_enabled' => '1',
                    ],
                ],
                'skills' => [
                    $skill->id => [
                        'id' => $skill->id,
                        'skill_category_id' => $category->id,
                        'name' => 'Deletable Skill',
                        'description' => '',
                        'sort_order' => 1,
                        'is_enabled' => '1',
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('skills'))
            ->assertOk()
            ->assertSeeText('Deletable Category')
            ->assertSeeText('Deletable Skill')
            ->assertDontSeeText('Deletable category summary.')
            ->assertDontSeeText('Deletable skill description.');

        $this->actingAs($admin)
            ->delete(route('admin.skills.destroy', $skill))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->delete(route('admin.skill-categories.destroy', $category))
            ->assertSessionHasNoErrors();

        $this->get(route('skills'))
            ->assertOk()
            ->assertDontSeeText('Deletable Category')
            ->assertDontSeeText('Deletable Skill')
            ->assertDontSeeText('Semantic markup, modern CSS layouts and interactive interfaces.');
    }

    public function test_deleting_every_experience_row_does_not_restore_the_configured_timeline(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.experience.store'), [
                'step' => 'Deletable Step',
                'title' => 'Deletable Experience',
                'company' => 'Deletable Company',
                'description' => 'Deletable experience description.',
                'is_current' => '1',
                'sort_order' => 1,
                'is_enabled' => '1',
            ])
            ->assertSessionHasNoErrors();

        $experience = Experience::query()->where('title', 'Deletable Experience')->firstOrFail();

        $this->get(route('about'))
            ->assertOk()
            ->assertSeeText('Deletable Experience');

        $this->actingAs($admin)
            ->delete(route('admin.experience.destroy', $experience))
            ->assertSessionHasNoErrors();

        $this->get(route('about'))
            ->assertOk()
            ->assertDontSeeText('Deletable Experience')
            ->assertDontSeeText('Around two years of study and practice');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Deletable Experience')
            ->assertDontSeeText('Around two years of study and practice');
    }

    public function test_deleting_every_navigation_row_does_not_restore_the_configured_menu(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.navigation.store'), [
                'label' => 'Deletable Nav',
                'route_name' => 'home',
                'section' => 'about',
                'sort_order' => 1,
                'is_enabled' => '1',
                'show_desktop' => '1',
                'show_mobile' => '1',
            ])
            ->assertSessionHasNoErrors();

        $item = NavigationItem::query()->where('label', 'Deletable Nav')->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Deletable Nav');

        $this->actingAs($admin)
            ->delete(route('admin.navigation.destroy', $item))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Deletable Nav')
            ->assertDontSee('class="nav-link', false);
    }

    public function test_deleting_every_project_hides_the_selected_work_section(): void
    {
        Project::query()->get()->each->delete();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Selected work')
            ->assertDontSeeText('Applications, not just screenshots.')
            ->assertDontSee('id="projects-title"', false);
    }

    public function test_portfolio_section_title_is_editable_from_the_projects_screen(): void
    {
        $admin = $this->admin();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Application')
            ->assertDontSeeText('Applications, not just screenshots.');

        $this->actingAs($admin)
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSeeText('Portfolio Section Title')
            ->assertSee('name="title"', false)
            ->assertSee('value="Application"', false);

        $this->actingAs($admin)
            ->put(route('admin.projects.section.update'), ['title' => 'Chosen builds'])
            ->assertRedirect(route('admin.projects.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Chosen builds')
            ->assertDontSeeText('Application');

        $this->actingAs($admin)
            ->put(route('admin.projects.section.update'), ['title' => 'Application'])
            ->assertRedirect(route('admin.projects.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Application')
            ->assertDontSeeText('Chosen builds');
    }

    public function test_clearing_the_portfolio_section_title_hides_the_heading(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.projects.section.update'), ['title' => ''])
            ->assertRedirect(route('admin.projects.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Selected work')
            ->assertDontSee('id="projects-title"', false)
            ->assertDontSeeText('Application');
    }
}
