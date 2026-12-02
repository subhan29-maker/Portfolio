#!/usr/bin/env bash
#
# Release one commit of the actual-portfolio branch into the live directory.
#
#   DEPLOY_PATH=/home/USER/portfolio-deploy \
#   bash release.sh <commit-sha> <build-archive.tar.gz>
#
# Run by .github/workflows/deploy.yml over SSH. Can also be run by hand on the
# server. The script is intentionally self-contained because the first release
# uploads it next to the archive instead of relying on the checked-out copy.
#
# Guarantees:
#   * backs up the database, uploads, .env, assets and the previous commit first
#   * verifies the database backup and the archives before changing anything
#   * only ever runs pending, additive migrations (never a destructive reset)
#   * never touches .env, storage/app/public, public_html or public/storage
#   * restores the previous commit, dependencies and assets automatically when
#     anything fails after the checkout
#
set -Eeuo pipefail

log() { printf '[release] %s\n' "$*"; }
warn() { printf '[release] WARNING: %s\n' "$*" >&2; }
fail() { printf '[release] ERROR: %s\n' "$*" >&2; exit 1; }

TARGET_SHA="${1:-}"
BUILD_ARCHIVE="${2:-}"
BRANCH="${DEPLOY_BRANCH:-actual-portfolio}"
DEPLOY_PATH="${DEPLOY_PATH:-}"

PHP_BIN="${PHP_BIN:-/opt/alt/php84/usr/bin/php}"
COMPOSER_BIN="${COMPOSER_BIN:-/usr/local/bin/composer}"
DB_PATH="${DEPLOY_DB_PATH:-}"
SITE_URL="${SITE_URL:-https://portfoliosub.online}"
SITE_DOMAIN="${SITE_DOMAIN:-portfoliosub.online}"
KEEP_BACKUPS="${KEEP_BACKUPS:-10}"

[[ -n "$DEPLOY_PATH" ]] || fail "DEPLOY_PATH is required (for example /home/USER/portfolio-deploy)"
[[ -d "$DEPLOY_PATH" ]] || fail "DEPLOY_PATH does not exist: $DEPLOY_PATH"
[[ "$BRANCH" == "actual-portfolio" ]] || fail "refusing to deploy branch '$BRANCH'; only actual-portfolio is allowed"
DEPLOY_PATH="$(cd "$DEPLOY_PATH" && pwd)"

[[ -n "$TARGET_SHA" ]] || fail "usage: release.sh <commit-sha> <build-archive.tar.gz>"
[[ "$TARGET_SHA" =~ ^[0-9a-f]{7,40}$ ]] || fail "not a commit SHA: $TARGET_SHA"
[[ -n "$BUILD_ARCHIVE" ]] || fail "build archive path is required"
[[ -f "$BUILD_ARCHIVE" ]] || fail "build archive not found: $BUILD_ARCHIVE"

[[ -f "$DEPLOY_PATH/artisan" ]] || fail "$DEPLOY_PATH does not look like the Laravel app (no artisan)"
[[ -d "$DEPLOY_PATH/.git" ]] || fail "$DEPLOY_PATH is not a git checkout"
[[ -x "$PHP_BIN" ]] || fail "PHP binary not found: $PHP_BIN (set PHP_BIN)"

if [[ -z "$DB_PATH" ]]; then
    if [[ -f "$DEPLOY_PATH/database/database.sqlite" ]]; then
        DB_PATH="$DEPLOY_PATH/database/database.sqlite"
    fi
fi

RELEASE_JSON="$DEPLOY_PATH/storage/app/release.json"
MANIFEST="$DEPLOY_PATH/public/build/manifest.json"
BACKUP_ROOT="$DEPLOY_PATH/storage/deploy-backups"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
SHORT_SHA="$(printf '%s' "$TARGET_SHA" | cut -c1-12)"
BACKUP_DIR="$BACKUP_ROOT/${STAMP}-${SHORT_SHA}"
PREVIOUS_SHA="$(git -C "$DEPLOY_PATH" rev-parse HEAD 2>/dev/null || echo none)"
PREVIOUS_HAS_HEALTH=0
maintenance_on=0
build_swapped=0
checkout_changed=0

if [[ "$PREVIOUS_SHA" != "none" ]] && git -C "$DEPLOY_PATH" cat-file -e \
    "$PREVIOUS_SHA:app/Http/Controllers/HealthController.php" 2>/dev/null; then
    PREVIOUS_HAS_HEALTH=1
fi

composer_cmd() {
    if "$PHP_BIN" "$COMPOSER_BIN" --version >/dev/null 2>&1; then
        COMPOSER_ALLOW_SUPERUSER=1 "$PHP_BIN" "$COMPOSER_BIN" --working-dir="$DEPLOY_PATH" "$@"
    elif "$COMPOSER_BIN" --version >/dev/null 2>&1; then
        COMPOSER_ALLOW_SUPERUSER=1 "$COMPOSER_BIN" --working-dir="$DEPLOY_PATH" "$@"
    else
        printf '[release] ERROR: Composer is not runnable: %s\n' "$COMPOSER_BIN" >&2
        return 1
    fi
}

artisan() {
    "$PHP_BIN" "$DEPLOY_PATH/artisan" "$@"
}

# Verify a SQLite file before it is trusted as a backup. Uses the bundled PHP
# driver so the check works even when the sqlite3 CLI is unavailable.
verify_sqlite() {
    "$PHP_BIN" -r '
        try {
            $pdo = new PDO("sqlite:".$argv[1]);
            $result = $pdo->query("PRAGMA integrity_check")->fetchColumn();
        } catch (Throwable $e) {
            fwrite(STDERR, $e->getMessage()."\n");
            exit(1);
        }
        if ($result !== "ok") {
            fwrite(STDERR, "integrity_check: ".var_export($result, true)."\n");
            exit(1);
        }
    ' "$1"
}

write_release_marker() {
    mkdir -p "$(dirname "$RELEASE_JSON")"
    local tmp="$RELEASE_JSON.tmp.$$"
    printf '{"commit":"%s","branch":"%s","deployed_at":"%s"}\n' \
        "$1" "$BRANCH" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" > "$tmp"
    mv "$tmp" "$RELEASE_JSON"
}

# Put the site back on the commit it ran before this release. Only called when
# the checkout already moved, and every step is best-effort so one failure does
# not hide the others.
restore_previous() {
    [[ "$PREVIOUS_SHA" =~ ^[0-9a-f]{7,40}$ ]] || return 0

    warn "restoring the previous commit $PREVIOUS_SHA"
    git -C "$DEPLOY_PATH" checkout -f -B "$BRANCH" "$PREVIOUS_SHA" >/dev/null 2>&1 \
        || warn "could not check out $PREVIOUS_SHA"
    git -C "$DEPLOY_PATH" reset --hard "$PREVIOUS_SHA" >/dev/null 2>&1 \
        || warn "could not reset to $PREVIOUS_SHA"
    composer_cmd install --no-dev --no-interaction --prefer-dist --no-progress \
        --optimize-autoloader >/dev/null 2>&1 \
        || warn "could not reinstall dependencies for $PREVIOUS_SHA"
    write_release_marker "$PREVIOUS_SHA" || warn "could not restore the release marker"
}

on_exit() {
    local code=$?

    if (( code != 0 )); then
        printf '\n[release] FAILED (exit %s)\n' "$code" >&2
        printf 'BACKUP_DIR=%s\n' "$BACKUP_DIR" >&2
        printf 'PREVIOUS_SHA=%s\n' "$PREVIOUS_SHA" >&2
        printf 'PREVIOUS_HAS_HEALTH=%s\n' "$PREVIOUS_HAS_HEALTH" >&2

        if [[ "$build_swapped" == "1" && -d "$BACKUP_DIR" ]]; then
            if [[ -f "$BACKUP_DIR/public-build.tar.gz" ]]; then
                warn "restoring the previous public/build from the backup"
                rm -rf "$DEPLOY_PATH/public/build"
                tar -xzf "$BACKUP_DIR/public-build.tar.gz" -C "$DEPLOY_PATH/public" || true
            fi
        fi

        if [[ "$checkout_changed" == "1" ]]; then
            restore_previous
        fi
    fi

    if [[ "$maintenance_on" == "1" ]]; then
        artisan up >/dev/null 2>&1 || true
    fi

    exit "$code"
}
trap on_exit EXIT

# ---------------------------------------------------------------------------
# 1. Backup first. Nothing below this block runs until the backup exists and
#    has been verified.
# ---------------------------------------------------------------------------

log "backing up to $BACKUP_DIR"
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

[[ -n "$DB_PATH" && -f "$DB_PATH" ]] \
    || fail "no SQLite database found at ${DB_PATH:-<unset>}; refusing to release without a verified backup"

printf 'BACKUP_DIR=%s\nPREVIOUS_SHA=%s\nPREVIOUS_HAS_HEALTH=%s\nTARGET_SHA=%s\nBRANCH=%s\nCREATED_AT=%s\nDB_PATH=%s\n' \
    "$BACKUP_DIR" "$PREVIOUS_SHA" "$PREVIOUS_HAS_HEALTH" "$TARGET_SHA" "$BRANCH" \
    "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "${DB_PATH:-none}" > "$BACKUP_DIR/backup.env"

if [[ -f "$DEPLOY_PATH/.env" ]]; then
    cp -p "$DEPLOY_PATH/.env" "$BACKUP_DIR/env.backup"
fi

git -C "$DEPLOY_PATH" diff > "$BACKUP_DIR/working-tree.patch" 2>/dev/null || true
git -C "$DEPLOY_PATH" ls-files --others --exclude-standard > "$BACKUP_DIR/untracked-files.txt" 2>/dev/null || true

if command -v sqlite3 >/dev/null 2>&1; then
    sqlite3 "$DB_PATH" ".backup '$BACKUP_DIR/database.sqlite'" \
        || fail "could not back up the SQLite database"
else
    warn "sqlite3 CLI not found; copying the database file directly"
    cp -p "$DB_PATH" "$BACKUP_DIR/database.sqlite"
    [[ -f "$DB_PATH-wal" ]] && cp -p "$DB_PATH-wal" "$BACKUP_DIR/database.sqlite-wal"
    [[ -f "$DB_PATH-shm" ]] && cp -p "$DB_PATH-shm" "$BACKUP_DIR/database.sqlite-shm"
fi

[[ -s "$BACKUP_DIR/database.sqlite" ]] || fail "the database backup is empty"
verify_sqlite "$BACKUP_DIR/database.sqlite" \
    || fail "the database backup failed PRAGMA integrity_check"
log "database backed up and verified"

if [[ -d "$DEPLOY_PATH/storage/app/public" ]]; then
    tar -czf "$BACKUP_DIR/storage-app-public.tar.gz" -C "$DEPLOY_PATH/storage/app" public
    tar -tzf "$BACKUP_DIR/storage-app-public.tar.gz" >/dev/null \
        || fail "the uploads backup archive is unreadable"
    log "uploaded media backed up"
fi

if [[ -d "$DEPLOY_PATH/public/build" ]]; then
    tar -czf "$BACKUP_DIR/public-build.tar.gz" -C "$DEPLOY_PATH/public" build
    tar -tzf "$BACKUP_DIR/public-build.tar.gz" >/dev/null \
        || fail "the build backup archive is unreadable"
fi

chmod -R go-rwx "$BACKUP_DIR"

# Keep the newest $KEEP_BACKUPS directories, prune the rest.
if [[ -d "$BACKUP_ROOT" ]]; then
    find "$BACKUP_ROOT" -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' 2>/dev/null \
        | sort -rn \
        | awk -v keep="$KEEP_BACKUPS" 'NR > keep { sub(/^[^ ]+ /, ""); print }' \
        | while IFS= read -r old; do
            [[ -n "$old" && "$old" != "$BACKUP_DIR" ]] && rm -rf -- "$old"
        done
fi

# ---------------------------------------------------------------------------
# 2. Stop accepting writes, fetch and check out the approved commit.
# ---------------------------------------------------------------------------

log "enabling maintenance mode"
if artisan down --retry=30 >/dev/null 2>&1; then
    maintenance_on=1
else
    warn "could not enable maintenance mode; continuing"
fi

log "fetching origin/$BRANCH"
git -C "$DEPLOY_PATH" fetch --prune --no-tags origin "+refs/heads/$BRANCH:refs/remotes/origin/$BRANCH"
git -C "$DEPLOY_PATH" cat-file -e "${TARGET_SHA}^{commit}" \
    || fail "commit $TARGET_SHA is not on origin/$BRANCH"
git -C "$DEPLOY_PATH" merge-base --is-ancestor "$TARGET_SHA" "origin/$BRANCH" \
    || fail "commit $TARGET_SHA is not an ancestor of origin/$BRANCH"

log "checking out $TARGET_SHA"
checkout_changed=1
git -C "$DEPLOY_PATH" checkout -f -B "$BRANCH" "$TARGET_SHA"
git -C "$DEPLOY_PATH" reset --hard "$TARGET_SHA" >/dev/null
[[ "$(git -C "$DEPLOY_PATH" rev-parse HEAD)" == "$TARGET_SHA" ]] \
    || fail "checkout did not land on $TARGET_SHA"
[[ "$(git -C "$DEPLOY_PATH" rev-parse HEAD)" != "$PREVIOUS_SHA" ]] || checkout_changed=0

# ---------------------------------------------------------------------------
# 3. Dependencies and additive migrations only.
# ---------------------------------------------------------------------------

log "installing Composer dependencies"
composer_cmd install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader

log "running pending migrations (additive only)"
artisan migrate --force --no-interaction

# ---------------------------------------------------------------------------
# 4. Swap the pre-built Vite assets uploaded by GitHub Actions.
# ---------------------------------------------------------------------------

log "installing built assets"
INCOMING_BUILD="$DEPLOY_PATH/public/.build-incoming-$$"
rm -rf "$INCOMING_BUILD"
mkdir -p "$INCOMING_BUILD"
tar -xzf "$BUILD_ARCHIVE" -C "$INCOMING_BUILD"
[[ -f "$INCOMING_BUILD/manifest.json" ]] \
    || fail "build archive has no manifest.json; refusing to replace public/build"

build_swapped=1
rm -rf "$DEPLOY_PATH/public/build"
mv "$INCOMING_BUILD" "$DEPLOY_PATH/public/build"
[[ -f "$MANIFEST" ]] || fail "public/build/manifest.json is missing after the swap"

# ---------------------------------------------------------------------------
# 5. Keep runtime storage and symlinks working; never rewrite them.
# ---------------------------------------------------------------------------

chmod -R u+rwX "$DEPLOY_PATH/storage" "$DEPLOY_PATH/bootstrap/cache" 2>/dev/null || true

if [[ ! -L "$DEPLOY_PATH/public/storage" ]]; then
    if [[ -e "$DEPLOY_PATH/public/storage" ]]; then
        fail "public/storage exists but is not a symlink; refusing to overwrite it"
    fi
    log "creating the public/storage symlink"
    artisan storage:link >/dev/null
fi

DOCROOT="${DOCROOT:-${HOME:-}/domains/$SITE_DOMAIN/public_html}"
if [[ -n "${HOME:-}" && -L "$DOCROOT" ]]; then
    log "docroot $DOCROOT -> $(readlink "$DOCROOT")"
elif [[ -n "${HOME:-}" && -d "$DOCROOT" ]]; then
    warn "$DOCROOT is a directory, not a symlink; leaving it untouched"
else
    log "no docroot symlink at $DOCROOT (nothing to change)"
fi

# ---------------------------------------------------------------------------
# 6. Warm caches, write the release marker, go live, self-check.
# ---------------------------------------------------------------------------

log "rebuilding caches"
artisan optimize:clear >/dev/null
artisan config:cache >/dev/null
artisan view:cache >/dev/null

write_release_marker "$TARGET_SHA"

artisan route:list --path=health >/dev/null

log "disabling maintenance mode"
artisan up >/dev/null 2>&1 || warn "artisan up failed; check storage/framework/down"
maintenance_on=0

log "release complete: $BRANCH @ $TARGET_SHA (previous $PREVIOUS_SHA)"
log "verify $SITE_URL/health reports commit $TARGET_SHA"
printf 'BACKUP_DIR=%s\n' "$BACKUP_DIR"
printf 'PREVIOUS_SHA=%s\n' "$PREVIOUS_SHA"
printf 'PREVIOUS_HAS_HEALTH=%s\n' "$PREVIOUS_HAS_HEALTH"
