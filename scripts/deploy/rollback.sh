#!/usr/bin/env bash
#
# Roll the live site back to the state captured by release.sh.
#
#   DEPLOY_PATH=/home/USER/portfolio-deploy bash rollback.sh <backup-dir> [--with-database]
#
# Restores the previous commit, its Composer dependencies and its built Vite
# assets. The SQLite database is *not* restored by default: content saved in
# the dashboard after the deploy is real work and must not be thrown away.
# Pass --with-database only if the release corrupted data.
#
# Uploaded media is never rolled back: storage/app/public is add-only and a
# rollback must not delete files uploaded after the release.
#
set -Eeuo pipefail

log() { printf '[rollback] %s\n' "$*"; }
warn() { printf '[rollback] WARNING: %s\n' "$*" >&2; }
fail() { printf '[rollback] ERROR: %s\n' "$*" >&2; exit 1; }

BACKUP_DIR="${1:-}"
WITH_DATABASE=0

for arg in "$@"; do
    case "$arg" in
        --with-database) WITH_DATABASE=1 ;;
    esac
done

BRANCH="${DEPLOY_BRANCH:-actual-portfolio}"
DEPLOY_PATH="${DEPLOY_PATH:-}"
PHP_BIN="${PHP_BIN:-/opt/alt/php84/usr/bin/php}"
COMPOSER_BIN="${COMPOSER_BIN:-/usr/local/bin/composer}"

[[ -n "$DEPLOY_PATH" ]] || fail "DEPLOY_PATH is required"
[[ -d "$DEPLOY_PATH" ]] || fail "DEPLOY_PATH does not exist: $DEPLOY_PATH"
[[ "$BRANCH" == "actual-portfolio" ]] || fail "refusing to work on branch '$BRANCH'; only actual-portfolio is allowed"
DEPLOY_PATH="$(cd "$DEPLOY_PATH" && pwd)"

[[ -n "$BACKUP_DIR" ]] || fail "usage: rollback.sh <backup-dir> [--with-database]"
[[ -d "$BACKUP_DIR" ]] || fail "backup directory not found: $BACKUP_DIR"
BACKUP_DIR="$(cd "$BACKUP_DIR" && pwd)"
[[ -f "$BACKUP_DIR/backup.env" ]] || fail "$BACKUP_DIR/backup.env is missing; not a release backup"

# shellcheck disable=SC1091
source "$BACKUP_DIR/backup.env"

[[ -n "${PREVIOUS_SHA:-}" && "$PREVIOUS_SHA" != "none" ]] \
    || fail "backup has no previous commit to restore"
[[ "$PREVIOUS_SHA" =~ ^[0-9a-f]{7,40}$ ]] || fail "backup has an invalid previous commit: $PREVIOUS_SHA"

[[ -x "$PHP_BIN" ]] || fail "PHP binary not found: $PHP_BIN"

maintenance_on=0
on_exit() {
    local code=$?
    if (( code != 0 )); then
        printf '\n[rollback] FAILED (exit %s)\n' "$code" >&2
        if [[ "$maintenance_on" == "1" ]]; then
            warn "the rollback did not finish; maintenance mode stays ON so the broken release is not served"
            warn "fix the problem, then run: $PHP_BIN $DEPLOY_PATH/artisan up"
        fi
    fi
    exit "$code"
}
trap on_exit EXIT

composer_cmd() {
    if "$PHP_BIN" "$COMPOSER_BIN" --version >/dev/null 2>&1; then
        COMPOSER_ALLOW_SUPERUSER=1 "$PHP_BIN" "$COMPOSER_BIN" --working-dir="$DEPLOY_PATH" "$@"
    elif "$COMPOSER_BIN" --version >/dev/null 2>&1; then
        COMPOSER_ALLOW_SUPERUSER=1 "$COMPOSER_BIN" --working-dir="$DEPLOY_PATH" "$@"
    else
        fail "Composer is not runnable: $COMPOSER_BIN"
    fi
}

# Verify a SQLite file before it replaces the live database.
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

log "restoring $BRANCH @ $PREVIOUS_SHA"
"$PHP_BIN" "$DEPLOY_PATH/artisan" down --retry=30 >/dev/null 2>&1 && maintenance_on=1 || warn "could not enable maintenance mode"

git -C "$DEPLOY_PATH" cat-file -e "${PREVIOUS_SHA}^{commit}" \
    || fail "previous commit $PREVIOUS_SHA is not present in the checkout; fetch it manually"
git -C "$DEPLOY_PATH" checkout -f -B "$BRANCH" "$PREVIOUS_SHA"
git -C "$DEPLOY_PATH" reset --hard "$PREVIOUS_SHA" >/dev/null
[[ "$(git -C "$DEPLOY_PATH" rev-parse HEAD)" == "$PREVIOUS_SHA" ]] \
    || fail "checkout did not land on $PREVIOUS_SHA"

if [[ -f "$BACKUP_DIR/public-build.tar.gz" ]]; then
    log "restoring public/build"
    tar -tzf "$BACKUP_DIR/public-build.tar.gz" >/dev/null \
        || fail "the saved public/build archive is unreadable"
    rm -rf "$DEPLOY_PATH/public/build"
    tar -xzf "$BACKUP_DIR/public-build.tar.gz" -C "$DEPLOY_PATH/public"
    [[ -f "$DEPLOY_PATH/public/build/manifest.json" ]] \
        || fail "the restored public/build has no manifest.json"
else
    warn "backup has no public/build archive; run the Vite build on the server if needed"
fi

if [[ "$WITH_DATABASE" == "1" ]]; then
    if [[ -f "$BACKUP_DIR/database.sqlite" && "${DB_PATH:-none}" != "none" ]]; then
        log "restoring the SQLite database from backup (explicitly requested)"
        verify_sqlite "$BACKUP_DIR/database.sqlite" \
            || fail "the backed-up database failed PRAGMA integrity_check; leaving the live database untouched"
        cp -p "$BACKUP_DIR/database.sqlite" "$DB_PATH"
        rm -f "$DB_PATH-wal" "$DB_PATH-shm"
        [[ -f "$BACKUP_DIR/database.sqlite-wal" ]] && cp -p "$BACKUP_DIR/database.sqlite-wal" "$DB_PATH-wal"
        [[ -f "$BACKUP_DIR/database.sqlite-shm" ]] && cp -p "$BACKUP_DIR/database.sqlite-shm" "$DB_PATH-shm"
    else
        warn "no database copy in this backup; leaving the live database as it is"
    fi
else
    log "leaving the live SQLite database untouched"
fi

log "installing Composer dependencies for the restored commit"
composer_cmd install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader

log "rebuilding caches"
"$PHP_BIN" "$DEPLOY_PATH/artisan" optimize:clear >/dev/null
"$PHP_BIN" "$DEPLOY_PATH/artisan" config:cache >/dev/null

mkdir -p "$DEPLOY_PATH/storage/app"
printf '{"commit":"%s","branch":"%s","deployed_at":"%s"}\n' \
    "$PREVIOUS_SHA" "$BRANCH" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" \
    > "$DEPLOY_PATH/storage/app/release.json"

"$PHP_BIN" "$DEPLOY_PATH/artisan" up >/dev/null 2>&1 || warn "artisan up failed; check storage/framework/down"
maintenance_on=0

log "rolled back to $PREVIOUS_SHA"
