<?php

use App\Http\Controllers\Admin\AboutController;
use App\Http\Controllers\Admin\ContactContentController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExperienceController;
use App\Http\Controllers\Admin\FooterController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NavigationItemController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\SkillCategoryController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\TechnologyController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public portfolio
|--------------------------------------------------------------------------
|
| These URLs are the site visitors see and must not change: home, about,
| skills, the project list and detail pages, and the contact form.
|
*/

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/skills', [PageController::class, 'skills'])->name('skills');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

// Deployment probe used by scripts/deploy/release.sh. Public, but it only
// reports the release marker and database reachability — never secrets.
Route::get('/health', HealthController::class)->name('health');

Route::resource('projects', ProjectController::class)->only(['index', 'show']);

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');

/*
|--------------------------------------------------------------------------
| Administrator sign-in
|--------------------------------------------------------------------------
|
| There is no public registration: accounts only exist when they are created
| with "php artisan portfolio:make-admin". Guests who reach /admin/* are
| redirected here by the auth middleware, and signing in lands on the
| dashboard.
|
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Admin dashboard
|--------------------------------------------------------------------------
|
| Everything behind "auth" (a signed-in user) and "admin" (an administrator).
| Nothing here is reachable by visitors, and none of it is linked from the
| public pages.
|
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [DashboardController::class, '__invoke'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/picture', [ProfileController::class, 'destroyPicture'])->name('profile.picture.destroy');

    // Home / Hero
    Route::get('home', [HomeController::class, 'edit'])->name('home.edit');
    Route::put('home', [HomeController::class, 'update'])->name('home.update');

    // About page content
    Route::get('about', [AboutController::class, 'edit'])->name('about.edit');
    Route::put('about', [AboutController::class, 'update'])->name('about.update');

    // Contact page and homepage contact copy
    Route::get('contact', [ContactContentController::class, 'edit'])->name('contact.edit');
    Route::put('contact', [ContactContentController::class, 'update'])->name('contact.update');

    // Footer identity and links (shared with the profile details)
    Route::get('footer', [FooterController::class, 'edit'])->name('footer.edit');
    Route::put('footer', [FooterController::class, 'update'])->name('footer.update');

    // Skills
    Route::get('skills', [SkillController::class, 'index'])->name('skills.index');
    Route::get('skills/create', [SkillController::class, 'create'])->name('skills.create');
    Route::post('skills', [SkillController::class, 'store'])->name('skills.store');
    Route::put('skills/bulk', [SkillController::class, 'bulkUpdate'])->name('skills.bulk');
    Route::get('skills/{skill}/edit', [SkillController::class, 'edit'])->name('skills.edit');
    Route::put('skills/{skill}', [SkillController::class, 'update'])->name('skills.update');
    Route::patch('skills/{skill}/toggle', [SkillController::class, 'toggle'])->name('skills.toggle');
    Route::patch('skills/{skill}/move/{direction}', [SkillController::class, 'move'])
        ->whereIn('direction', ['up', 'down'])
        ->name('skills.move');
    Route::delete('skills/{skill}', [SkillController::class, 'destroy'])->name('skills.destroy');

    // Skill categories
    Route::get('skill-categories/create', [SkillCategoryController::class, 'create'])->name('skill-categories.create');
    Route::post('skill-categories', [SkillCategoryController::class, 'store'])->name('skill-categories.store');
    Route::get('skill-categories/{category}/edit', [SkillCategoryController::class, 'edit'])->name('skill-categories.edit');
    Route::put('skill-categories/{category}', [SkillCategoryController::class, 'update'])->name('skill-categories.update');
    Route::patch('skill-categories/{category}/toggle', [SkillCategoryController::class, 'toggle'])->name('skill-categories.toggle');
    Route::patch('skill-categories/{category}/move/{direction}', [SkillCategoryController::class, 'move'])
        ->whereIn('direction', ['up', 'down'])
        ->name('skill-categories.move');
    Route::delete('skill-categories/{category}', [SkillCategoryController::class, 'destroy'])->name('skill-categories.destroy');

    // Experience timeline
    Route::get('experience', [ExperienceController::class, 'index'])->name('experience.index');
    Route::get('experience/create', [ExperienceController::class, 'create'])->name('experience.create');
    Route::post('experience', [ExperienceController::class, 'store'])->name('experience.store');
    Route::put('experience/bulk', [ExperienceController::class, 'bulkUpdate'])->name('experience.bulk');
    Route::get('experience/{experience}/edit', [ExperienceController::class, 'edit'])->name('experience.edit');
    Route::put('experience/{experience}', [ExperienceController::class, 'update'])->name('experience.update');
    Route::patch('experience/{experience}/toggle', [ExperienceController::class, 'toggle'])->name('experience.toggle');
    Route::patch('experience/{experience}/move/{direction}', [ExperienceController::class, 'move'])
        ->whereIn('direction', ['up', 'down'])
        ->name('experience.move');
    Route::delete('experience/{experience}', [ExperienceController::class, 'destroy'])->name('experience.destroy');

    // Floating skills and technology objects
    Route::get('technologies', [TechnologyController::class, 'index'])->name('technologies.index');
    Route::get('technologies/create', [TechnologyController::class, 'create'])->name('technologies.create');
    Route::post('technologies', [TechnologyController::class, 'store'])->name('technologies.store');
    Route::get('technologies/{technology}/edit', [TechnologyController::class, 'edit'])->name('technologies.edit');
    Route::put('technologies/{technology}', [TechnologyController::class, 'update'])->name('technologies.update');
    Route::patch('technologies/{technology}/toggle', [TechnologyController::class, 'toggle'])->name('technologies.toggle');
    Route::patch('technologies/{technology}/move/{direction}', [TechnologyController::class, 'move'])
        ->whereIn('direction', ['up', 'down'])
        ->name('technologies.move');
    Route::delete('technologies/{technology}', [TechnologyController::class, 'destroy'])->name('technologies.destroy');

    // Media library
    Route::get('media', [MediaController::class, 'index'])->name('media.index');
    Route::post('media', [MediaController::class, 'store'])->name('media.store');
    Route::put('media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    // Public navigation
    Route::get('navigation', [NavigationItemController::class, 'index'])->name('navigation.index');
    Route::get('navigation/create', [NavigationItemController::class, 'create'])->name('navigation.create');
    Route::post('navigation', [NavigationItemController::class, 'store'])->name('navigation.store');
    Route::put('navigation/bulk', [NavigationItemController::class, 'bulkUpdate'])->name('navigation.bulk');
    Route::get('navigation/{item}/edit', [NavigationItemController::class, 'edit'])->name('navigation.edit');
    Route::put('navigation/{item}', [NavigationItemController::class, 'update'])->name('navigation.update');
    Route::patch('navigation/{item}/toggle', [NavigationItemController::class, 'toggle'])->name('navigation.toggle');
    Route::patch('navigation/{item}/move/{direction}', [NavigationItemController::class, 'move'])
        ->whereIn('direction', ['up', 'down'])
        ->name('navigation.move');
    Route::delete('navigation/{item}', [NavigationItemController::class, 'destroy'])->name('navigation.destroy');

    Route::get('messages', [ContactMessageController::class, 'index'])->name('messages.index');
    Route::get('messages/{message}', [ContactMessageController::class, 'show'])->name('messages.show');
    Route::post('messages/{message}/reply', [ContactMessageController::class, 'reply'])->name('messages.reply');
    Route::post('messages/{message}/read', [ContactMessageController::class, 'markRead'])->name('messages.read');
    Route::post('messages/{message}/unread', [ContactMessageController::class, 'markUnread'])->name('messages.unread');
    Route::patch('messages/{message}/status', [ContactMessageController::class, 'updateStatus'])->name('messages.status');
    Route::delete('messages/{message}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('projects', [AdminProjectController::class, 'index'])->name('projects.index');
    Route::get('projects/create', [AdminProjectController::class, 'create'])->name('projects.create');
    Route::post('projects', [AdminProjectController::class, 'store'])->name('projects.store');
    Route::put('projects/bulk', [AdminProjectController::class, 'bulkUpdate'])->name('projects.bulk');
    Route::put('projects/section', [AdminProjectController::class, 'updateSection'])->name('projects.section.update');
    Route::get('projects/{project}', [AdminProjectController::class, 'show'])->name('projects.show');
    Route::get('projects/{project}/edit', [AdminProjectController::class, 'edit'])->name('projects.edit');
    Route::put('projects/{project}', [AdminProjectController::class, 'update'])->name('projects.update');

    Route::patch('projects/{project}/publish', [AdminProjectController::class, 'publish'])->name('projects.publish');
    Route::patch('projects/{project}/unpublish', [AdminProjectController::class, 'unpublish'])->name('projects.unpublish');
    Route::patch('projects/{project}/move/{direction}', [AdminProjectController::class, 'move'])
        ->whereIn('direction', ['up', 'down'])
        ->name('projects.move');

    Route::delete('projects/{project}/gallery/{index}', [AdminProjectController::class, 'destroyGalleryImage'])
        ->whereNumber('index')
        ->name('projects.gallery.destroy');

    Route::delete('projects/{project}', [AdminProjectController::class, 'destroy'])->name('projects.destroy');
});
