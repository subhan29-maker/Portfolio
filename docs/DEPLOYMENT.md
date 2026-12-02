# Deployment and publishing

Two independent channels keep the live site up to date.

| Change | How it reaches production | Time |
| --- | --- | --- |
| Content edited in `/admin/*` (profile, home, about, skills, floating objects, experience, projects, media, navigation, contact, footer, settings) | Saved straight into the production SQLite database. No commit, no deploy. | Instant |
| Code or design change (PHP, Blade, CSS, JS, Vite, dependencies) | Push to `actual-portfolio` → GitHub Actions tests + builds → SSH release on Hostinger → health check (rollback on failure) | One workflow run |

The public site never reads files that only exist in the repository: every
section is database-backed through `App\Support\PortfolioContent`. That is why
content saves do not need a deployment.

---

## 1. What the automation needs

### GitHub repository secrets

Add these in **GitHub → Settings → Secrets and variables → Actions → Secrets**.

| Secret | Value |
| --- | --- |
| `HOSTINGER_HOST` | `82.29.188.196` |
| `HOSTINGER_PORT` | `65002` |
| `HOSTINGER_USER` | `u275345403` |
| `HOSTINGER_SSH_KEY` | The **private** deploy key, OpenSSH format, including the `BEGIN`/`END` lines |

`HOSTINGER_SSH_KEY` must be a dedicated key. Never reuse a personal key and
never commit it. A keypair can be generated for this project with:

```bash
ssh-keygen -t ed25519 -C "github-actions-portfolio" -f deploy_key -N ""
```

Then paste the contents of `deploy_key` into the secret and add `deploy_key.pub`
to the server (hPanel → Advanced → SSH Access → SSH keys, or append it to
`~/.ssh/authorized_keys`). The private key stays on the machine that adds the
secret and in GitHub's encrypted store.

### Optional repository variables

**Settings → Secrets and variables → Actions → Variables**. Defaults already
match the live host, so these are only needed if something changes.

| Variable | Default |
| --- | --- |
| `DEPLOY_PATH` | `/home/u275345403/portfolio-deploy` |
| `REMOTE_PHP` | `/opt/alt/php84/usr/bin/php` |
| `REMOTE_COMPOSER` | `/usr/local/bin/composer` |

### Server prerequisites

Already true on the current Hostinger account; listed so a future host can be
checked quickly.

- `/home/u275345403/portfolio-deploy` is a **git checkout** of the repository
  (branch `actual-portfolio`).
- `public_html` is a symlink to `portfolio-deploy/public`.
- PHP 8.4 CLI at `/opt/alt/php84/usr/bin/php`, Composer at
  `/usr/local/bin/composer`, `git`, `tar`, `sqlite3` and `curl` available.
- `database/database.sqlite` exists and is writable.
- `storage/app/public` contains the uploaded media and `public/storage` links to
  it.
- The deploy key is in `~/.ssh/authorized_keys`.

Node.js is **not** required on the server: Vite assets are built on GitHub
Actions and copied up as an archive.

---

## 2. Releasing a code change

1. Work locally in `D:\Projects\portfolio` on `actual-portfolio`.
2. Change code, add tests, run `php artisan test --compact` and the Vite build.
3. Commit and push:

   ```bash
   git add -A
   git commit -m "Describe the change"
   git push origin actual-portfolio
   ```

4. `.github/workflows/deploy.yml` starts automatically:
   - **verify** — Composer install, `php artisan test --compact`, `npm ci`,
     `npm run build`, uploads `public/build`.
   - **deploy** — uploads the build archive plus `scripts/deploy/release.sh`
     and `scripts/deploy/rollback.sh` over SSH and runs the release.
5. The workflow then calls `https://portfoliosub.online/health` until it reports
   the new commit, and checks that `/`, `/login` and `/admin` answer. If any
   check fails it runs `rollback.sh` automatically.

The commit that goes live is always the exact pushed SHA. `/health` must report
that same SHA before the release counts as successful, so a stale checkout or a
missing release marker fails the deploy instead of passing silently.

A manual release uses **Actions → Deploy to production → Run workflow** with
the `actual-portfolio` branch selected. Any other branch only runs the tests.
GitHub only lists a manual workflow when that workflow file also exists on the
default branch (`main`); until then, recovery is done over SSH.

### What `release.sh` does, in order

1. Refuses to run without `DEPLOY_PATH`, a valid SHA, a build archive and a git
   checkout.
2. Creates `storage/deploy-backups/<UTC timestamp>-<sha>/` (mode `700`) containing:
   - `database.sqlite` (via `sqlite3 .backup`, WAL-safe, then verified with
     `PRAGMA integrity_check`; a missing or corrupt database aborts the release)
   - `storage-app-public.tar.gz` (every uploaded file, archive verified)
   - `public-build.tar.gz` (the previous compiled assets, archive verified)
   - `.env`, `working-tree.patch`, `untracked-files.txt`, `backup.env`
3. Enables maintenance mode (`artisan down`).
4. Fetches `origin/actual-portfolio`, requires the commit to be an ancestor of
   that branch, then force-checks out the exact commit.
5. `composer install --no-dev --optimize-autoloader`, run with
   `--working-dir="$DEPLOY_PATH"` so the SSH working directory is irrelevant.
6. `php artisan migrate --force` — pending migrations only. No `fresh`,
   `refresh`, `reset` or `db:wipe` anywhere in the pipeline.
7. Extracts the verified build archive over `public/build` (only after
   `manifest.json` is present, so a broken archive cannot blank the assets).
8. Fixes permissions on `storage`/`bootstrap/cache`, creates `public/storage`
   only if it is missing, and **never** rewrites `public_html`, `.env`, the
   database or uploaded media.
9. Clears caches, caches config/views, writes `storage/app/release.json`
   (read by `/health`), runs `route:list --path=health` as a boot check, then
   `artisan up`.
10. Prints `BACKUP_DIR=`, `PREVIOUS_SHA=` and `PREVIOUS_HAS_HEALTH=` so the
    workflow can verify a rollback landed on the previous commit.

On any error after the checkout the trap restores the previous commit, its
Composer dependencies, the release marker and the previous `public/build`, then
leaves maintenance mode. The workflow still runs `rollback.sh` as a second line
of defence.

### Keeping the backups bounded

Each release keeps the newest 10 backup directories and prunes older ones. Run
`du -sh ~/portfolio-deploy/storage/deploy-backups/*` occasionally and copy
anything important off the server.

---

## 3. Rolling back

Automatic: the deploy job does this when the release or the health check fails.

Manual: **Actions → Roll back production → Run workflow**, paste the
`storage/deploy-backups/...` path printed in the failed run's log.

The rollback restores the previous commit, its Composer dependencies and its
built assets, and confirms the checkout landed on that commit before going
live. It does **not** restore the database by default, because content saved in
the dashboard after the deploy is real work. Tick `with_database` only if the
release corrupted data (the backup is integrity-checked first).

Uploaded media is never rolled back: `storage/app/public` is add-only and a
rollback must not delete files uploaded after the release.

If the rollback itself fails, maintenance mode stays on so the broken release
is not served. Fix the cause, then run `php artisan up` on the server.

Or run it by hand:

```bash
cd ~/portfolio-deploy
DEPLOY_PATH="$PWD" bash ~/deploy-incoming/rollback.sh \
  "$PWD/storage/deploy-backups/20261201T101500Z-1bca58d"
```

---

## 4. Content changes are not deployments

Editing `/admin/profile`, `/admin/technologies`, `/admin/projects`, `/admin/media`
and every other admin screen writes to the production database immediately.
Committing or deploying is not required and must not be used for content.

What is *not* instant: templates, CSS, JS, routes, PHP logic and new database
columns. Those need a release.

---

## 5. Production safeguards

- `APP_KEY`, `.env` and `database/database.sqlite` are never committed
  (`.gitignore`) and never replaced by the release script.
- Uploads live in `storage/app/public`; the release only adds new files.
- Media referenced by projects, technologies or settings cannot be deleted from
  `/admin/media`.
- The admin dashboard has no shell execution, no file editor and no deployment
  button: code can only ship through GitHub.
- Migrations must be additive. The release script contains no destructive
  command and `DeploymentSafetyTest` fails if one is introduced.
- `https://portfoliosub.online/health` returns the live commit; the workflow
  requires it to equal the pushed SHA, and a rollback to report the previous
  commit.
- Both workflows pin the production ED25519 host key
  (`SHA256:BHyqgRwQvf5VM2KnVhhvRJDL1u++vrBjLUHdAU59Rig`, overridable with the
  `SSH_HOST_KEY_FINGERPRINT` repository variable) and use
  `StrictHostKeyChecking=yes`; a changed host key fails the job instead of
  being trusted.

---

## 6. Troubleshooting

| Symptom | Cause | Fix |
| --- | --- | --- |
| Deploy job warns "Deployment secrets are missing" | Secrets not configured | Add the four secrets above |
| `Permission denied (publickey)` | Deploy key not authorised on the server | Add `deploy_key.pub` in hPanel → SSH Access |
| `not a git checkout` | `DEPLOY_PATH` points at the wrong directory | Fix the `DEPLOY_PATH` variable |
| Health check times out but the site loads | `storage/app` not writable, or config cache stale | SSH in, `ls -l storage/app`, `php artisan optimize:clear` |
| Rollback needs the database | Release corrupted data | Re-run rollback with `with_database` |
| Assets look old after a release | CDN/browser cache | Hard refresh; the manifest is versioned per deploy |
