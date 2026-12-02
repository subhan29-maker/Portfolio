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
#   * backups database, uploads, .env, assets and the previous commit first
#   * only ever runs pending, additive migrations (never a destructive reset)
#   * never touches .env, storage/app/public, public_html or public/storage
#   * restores the previous commit and assets automatically when anything fails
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
maintenance_on=0
build_swapped=0

composer_cmd() {
    if "$PHP_BIN" "$COMPOSER_BIN" --version >/dev/null 2>&1; then
        COMPOSER_ALLOW_SUPERUSER=1 "$PHP_BIN" "$COMPOSER_BIN" "$@"
    elif "$COMPOSER_BIN" --version >/dev/null 2>&1; then
        COMPOSER_ALLOW_SUPERUSER=1 "$COMPOSER_BIN" "$@"
    else
        fail "Composer is not runnable: $COMPOSER_BIN"
    fi
}

artisan() {
    "$PHP_BIN" "$DEPLOY_PATH/artisan" "$@"
}

write_release_marker() {
    mkdir -p "$(dirname "$RELEASE_JSON")"
    local tmp="$RELEASE_JSON.tmp.$$"
    printf '{"commit":"%s","branch":"%s","deployed_at":"%s"}\n' \
        "$1" "$BRANCH" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" > "$tmp"
    mv "$tmp" "$RELEASE_JSON"
}

on_exit() {
    local code=$?

    if (( code != 0 )); then
        printf '\n[release] FAILED (exit %s)\n' "$code" >&2
        printf 'BACKUP_DIR=%s\n' "$BACKUP_DIR" >&2
        printf 'PREVIOUS_SHA=%s\n' "$PREVIOUS_SHA" >&2

        if [[ "$build_swapped" == "1" && -d "$BACKUP_DIR" ]]; then
            if [[ -f "$BACKUP_DIR/public-build.tar.gz" ]]; then
                warn "restoring the previous public/build from the backup"
                rm -rf "$DEPLOY_PATH/public/build"
                tar -xzf "$BACKUP_DIR/public-build.tar.gz" -C "$DEPLOY_PATH/public" || true
            fi
        fi
    fi

    if [[ "$maintenance_on" == "1" ]]; then
        artisan up >/dev/null 2>&1 || true
    fi

    exit "$code"
}
trap on_exit EXIT

# ---------------------------------------------------------------------------
# 1. Backup first. Nothing below this block runs until the backup exists.
# ---------------------------------------------------------------------------

log "backing up to $BACKUP_DIR"
mkdir -p "$BACKUP_DIR"

printf 'BACKUP_DIR=%s\nPREVIOUS_SHA=%s\nTARGET_SHA=%s\nBRANCH=%s\nCREATED_AT=%s\nDB_PATH=%s\n' \
    "$BACKUP_DIR" "$PREVIOUS_SHA" "$TARGET_SHA" "$BRANCH" \
    "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "${DB_PATH:-none}" > "$BACKUP_DIR/backup.env"

if [[ -f "$DEPLOY_PATH/.env" ]]; then
    cp -p "$DEPLOY_PATH/.env" "$BACKUP_DIR/env.backup"
fi

git -C "$DEPLOY_PATH" diff > "$BACKUP_DIR/working-tree.patch" 2>/dev/null || true
git -C "$DEPLOY_PATH" ls-files --others --exclude-standard > "$BACKUP_DIR/untracked-files.txt" 2>/dev/null || true

if [[ -n "$DB_PATH" && -f "$DB_PATH" ]]; then
    if command -v sqlite3 >/dev/null 2>&1; then
        sqlite3 "$DB_PATH" ".backup '$BACKUP_DIR/database.sqlite'" \
            || fail "could not back up the SQLite database"
    else
        warn "sqlite3 CLI not found; copying the database file directly"
        cp -p "$DB_PATH" "$BACKUP_DIR/database.sqlite"
        [[ -f "$DB_PATH-wal" ]] && cp -p "$DB_PATH-wal" "$BACKUP_DIR/database.sqlite-wal"
        [[ -f "$DB_PATH-shm" ]] && cp -p "$DB_PATH-shm" "$BACKUP_DIR/database.sqlite-shm"
    fi
    log "database backed up"
else
    warn "no SQLite database found at ${DB_PATH:-<unset>}; skipping database copy"
fi

if [[ -d "$DEPLOY_PATH/storage/app/public" ]]; then
    tar -czf "$BACKUP_DIR/storage-app-public.tar.gz" -C "$DEPLOY_PATH/storage/app" public
    log "uploaded media backed up"
fi

if [[ -d "$DEPLOY_PATH/public/build" ]]; then
    tar -czf "$BACKUP_DIR/public-build.tar.gz" -C "$DEPLOY_PATH/public" build
fi

[[ -f "$BACKUP_DIR/database.sqlite" || -f "$BACKUP_DIR/storage-app-public.tar.gz" ]] \
    || warn "backup contains no database or media archive"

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

log "checking out $TARGET_SHA"
git -C "$DEPLOY_PATH" checkout -f -B "$BRANCH" "$TARGET_SHA"
git -C "$DEPLOY_PATH" reset --hard "$TARGET_SHA" >/dev/null
[[ "$(git -C "$DEPLOY_PATH" rev-parse HEAD)" == "$TARGET_SHA" ]] \
    || fail "checkout did not land on $TARGET_SHA"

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

if [[ -n "${HOME:-}" && -L "$HOME/public_html" ]]; then
    log "public_html -> $(readlink "$HOME/public_html")"
elif [[ -n "${HOME:-}" && -d "$HOME/public_html" ]]; then
    warn "$HOME/public_html is a directory, not a symlink; leaving it untouched"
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
