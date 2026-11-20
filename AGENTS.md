# AGENTS.md

Single **Laravel 13 / PHP 8.4** application that serves the public portfolio *and* the private admin dashboard. Blade + vanilla CSS/JS, bundled by Vite. **No Tailwind, Alpine, React, Livewire or SPA.** `CLAUDE.md` holds the Laravel Boost/PHP conventions; this file holds the repo-specific facts.

## Commands (Windows)

- `npm.ps1` is blocked by this machine's execution policy. Use `npm.cmd ...` or call Vite directly.
  - Build: `node node_modules/vite/bin/vite.js build` (~15s; the Bunny font fetch dominates).
  - Dev: `npm.cmd run dev`.
- Tests: `php artisan test --compact`. One file: `php artisan test --compact tests/Feature/ProjectManagementTest.php`, narrow with `--filter=name`.
- Format PHP after edits: `vendor/bin/pint --dirty --format agent`.
- Routes: `php artisan route:list --except-vendor` (33 today: 11 public/auth + 22 admin).
- Serve: `php artisan serve` → `http://localhost:8000`. Keep `APP_URL` on the same host; media URLs are built from it, so don't mix `127.0.0.1` and `localhost`.
- `.npmrc` sets `ignore-scripts=true`; don't rely on package postinstall steps.
- Full first-time setup lives in `README.md` (migrate, `storage:link`, build, `portfolio:make-admin`).

## Content: database wins over config

- `config/portfolio.php` is **defaults + seed data**, not the live source of truth.
- Profile, contact details and socials live in the `settings` table through `App\Support\PortfolioSettings`. Once the dashboard has saved them, they override config keys **including empty strings** — editing `.env` or config alone will not change the site. Use `/admin/profile`.
- The active profile photo is the `profile_image_path` setting (file under `storage/app/public/profile/`). `config('portfolio.profile.photo')` is only the fallback. Ignore the unreferenced copies in `public/profile/`.
- Projects come from the `projects` table via `App\Portfolio\ProjectRepository` (published rows only, ordered). Edit them at `/admin/projects`; config projects are seed data for `ProjectsSeeder` and tests.
- Skills and technologies are config-only; there is no admin editor for them.
- The old standalone Portfolio CRM is gone, merged into this app. The public site makes **no HTTP calls** for content — do not reintroduce an API client.
- Admin accounts are CLI-only: `php artisan portfolio:make-admin email "Name"` (no public registration).

## Frontend structure

- CSS is one file per area imported by `resources/css/app.css`; the admin entry is `admin.css` (imports `tokens.css` + `base.css` + `ui.css` + `admin-*.css`).
- All colour, type, spacing, radius and easing values come from `resources/css/tokens.css` (`--ink`, `--paper`, `--acid`, `--muted`, `--font-display`, `--ease-out`, ...). Don't hardcode new hex values.
- Fonts are declared in `vite.config.js` with `bunny()` and rendered by `@fonts` in the layouts. Adding a font means editing both places; never add a Google Fonts `<link>`.
- Reuse components in `resources/views/components` (`button`, `icon`, `image`, `project-card`, `section-heading`, `skill-panel`, `tech-ticker`, `cta`, `nav`, `footer`, `page-hero`, `badge`, `preloader`, `reveal-text`, `skill-pill`). Layouts: `layouts/app`, `layouts/admin`, `layouts/guest`.
- The public header is intentionally brand-only (logo + name): no nav links, hamburger or CTA. Every page must stay reachable from home content (hero buttons, What I do links, project cards, CTA).
- Every view receives `$profile`, `$navigation` and `$technologies` from the `View::composer` in `app/Providers/AppServiceProvider.php`.
- JS: `resources/js/app.js` boots optional modules from `resources/js/modules/`; each returns a teardown and is wrapped in `safely()`, so a decorative failure must never break the page. Admin JS is separate (`resources/js/admin.js`, progressive enhancement only).
- Entrance motion is gated on `html.is-ready` (loader, or the 4s inline / 4s JS fallbacks). The preloader runs once per session via `sessionStorage['subhan:intro']`, counts to 100 over ~2s, then lifts its curtain.
- Hero background: `modules/ribbons.js` is a dependency-free WebGL2 port of ReactBits Ribbons — not React, not `ogl`. It self-disables on `prefers-reduced-motion`, missing WebGL2 or small viewports; keep its wrapper `aria-hidden` and `pointer-events: none`.
- Smooth scrolling is `modules/smooth-scroll.js` (Lenis). It is skipped for reduced motion and supports `intro:done` plus in-page anchors.
- `three` is in `package.json` but unused; `gsap`/ScrollTrigger power `parallax.js`. Verify before assuming a library is wired up.
- Animate `transform`/`opacity` only, always honour `prefers-reduced-motion`, and give images `width`/`height` or `aspect-ratio`.

## Tests and verification

- In-memory SQLite with `RefreshDatabase`. Public-page tests seed `ProjectsSeeder`; admin tests use factories (`User::factory()->admin()`).
- Copy is asserted literally (`Subhan`, `Full-Stack Developer`, `View projects`, project titles, `Demo placeholder`). Change copy and tests together.
- Upload tests use `Storage::fake('public')`; they never touch real media files.
- Current state verified: `php artisan test --compact` → **98 passed / 480 assertions**; `vite build` passes. Keep both green.
- `test-output.txt` is a stale failing run from an earlier design — ignore it. No test covers `/sitemap.xml`.

## Product/design guardrails

- The public UI is a bespoke dark "Midnight Atelier" design with a chartreuse accent. Treat it as intentional; don't regress it to a generic template or a component framework.
- Real content only: Subhan, his real skills, and the covers in `public/images/projects/` + `storage/app/public/projects/`. Never invent projects, stats or lorem ipsum.
- Missing media must fall back to the styled placeholders (`public/images/profile/profile-placeholder.svg`, `public/images/placeholder.svg`), never a broken image.
- Public routes, controllers, models, migrations, the validated contact form and all admin flows are load-bearing. UI work belongs in Blade/CSS/JS; touch PHP only when a view needs data.
- The contact form is rate-limited (`throttle:contact`: 3/min + 25/day) and always stores the submission, even when no notification email is configured.
- `DELIVERABLES.md` and `IMPLEMENTATION_PROGRESS.md` describe earlier sessions; when they disagree with the code, the code wins.
