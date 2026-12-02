# How to publish changes

## Content (instant, no deployment)

Sign in at <https://portfoliosub.online/admin> and edit anything:

- Profile, home/hero, about, contact, footer, settings
- Skills, skill categories, floating technology objects
- Experience, projects, project covers and galleries
- Navigation, media library

Press **Save**. The public site reads the same database, so the change is live
on the next page load. Nothing is pushed to GitHub and nothing is deployed.

Floating objects: `/admin/technologies` → create as many as you want, upload an
icon or logo, set size, X/Y position, animation, delay, order and visibility.
Only enabled objects marked *floating* appear in the hero; if none are marked,
the original three decorative chips stay.

## Code and design (automated release)

Ask me for the change in plain language, for example:

> Make the hero headline larger and add a fade to the project cards.

I will:

1. Edit the project locally in `D:\Projects\portfolio`.
2. Run the test suite and the production build.
3. Commit the change to `actual-portfolio`.
4. Push it to GitHub once you approve.

Pushing starts the automated workflow, which deploys to Hostinger, checks the
live commit and rolls back automatically if anything fails. You do not need to
run SSH, `git pull`, Composer, `npm build` or copy files.

### What you need to confirm before the first automated release

1. The deploy SSH key is added to Hostinger (hPanel → Advanced → SSH Access).
2. The four `HOSTINGER_*` secrets exist in GitHub → Settings → Secrets and
   variables → Actions.
3. You tell me to push.

Until those exist, the deploy workflow runs the tests and build, then stops with
a warning instead of touching production. Details and exact values are in
[DEPLOYMENT.md](docs/DEPLOYMENT.md).

## If a release goes wrong

The workflow rolls back by itself. To do it manually: GitHub → **Actions** →
**Roll back production** → **Run workflow**, then paste the backup path printed
in the failed deploy log.

## Stuck?

- Content not showing: hard-refresh; check `/admin` saved the record and that it
  is enabled/published.
- Deploy failed: open the failed workflow run; the rollback step and the backup
  path are in the log.
- Health: <https://portfoliosub.online/health> shows the live commit and whether
  the database is reachable.
