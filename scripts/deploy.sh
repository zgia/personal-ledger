#!/usr/bin/env bash
set -Eeuo pipefail

# Usage:
#   ./scripts/deploy.sh v1.0.0
#   REPO=zgia/personal-ledger APP_DIR=/var/www/personal-ledger ./scripts/deploy.sh v1.0.0
#
# The server only needs git, gh and composer. Node.js and pnpm are not required:
# this script checks out the requested source tag and downloads the matching
# `public/build` archive published by GitHub Actions.

TAG="${1:-}"
if [[ -z "$TAG" ]]; then
  echo "Usage: $0 <tag> (for example: $0 v1.0.0)" >&2
  exit 1
fi

if [[ "${LEDGER_DEPLOY_REEXEC:-0}" != "1" ]]; then
  ORIGINAL_SCRIPT="${BASH_SOURCE[0]}"
  APP_DIR="${APP_DIR:-$(cd "$(dirname "$ORIGINAL_SCRIPT")/.." && pwd)}"
  export APP_DIR

  RE_EXEC_SCRIPT="$(mktemp "${TMPDIR:-/tmp}/personal-ledger-deploy.XXXXXX.sh")"
  cp "$ORIGINAL_SCRIPT" "$RE_EXEC_SCRIPT"
  chmod +x "$RE_EXEC_SCRIPT"

  status=0
  LEDGER_DEPLOY_REEXEC=1 bash "$RE_EXEC_SCRIPT" "$@" || status=$?
  rm -f "$RE_EXEC_SCRIPT"
  exit "$status"
fi

APP_DIR="${APP_DIR:?APP_DIR must be set}"
REPO="${REPO:-zgia/personal-ledger}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
GH_BIN="${GH_BIN:-gh}"
TMP_DIR=""

cleanup() {
  if [[ -n "$TMP_DIR" && -d "$TMP_DIR" ]]; then
    rm -rf "$TMP_DIR"
  fi
}
trap cleanup EXIT

log() {
  printf '\n[deploy] %s\n' "$1"
}

fail() {
  printf '\n[deploy] ERROR: %s\n' "$1" >&2
  exit 1
}

require_command() {
  command -v "$1" >/dev/null 2>&1 || fail "Required command not found: $1"
}

require_command git
require_command "$GH_BIN"
require_command "$PHP_BIN"
require_command "$COMPOSER_BIN"
require_command tar

cd "$APP_DIR"
[[ -f artisan ]] || fail "Laravel application not found in: $APP_DIR"

log "Checking repository and release for $TAG"
REMOTE_URL="$(git remote get-url origin 2>/dev/null || true)"
if [[ -z "$REMOTE_URL" ]]; then
  fail "Git remote 'origin' is not configured in $APP_DIR"
fi

"$GH_BIN" auth status >/dev/null 2>&1 || fail "gh is not authenticated; run 'gh auth login' on the server first"
"$GH_BIN" release view "$TAG" -R "$REPO" >/dev/null 2>&1 || fail "Release $TAG was not found (or GitHub Actions has not finished publishing it yet)"

ARCHIVE="public-build-${TAG}.tar.gz"

log "Fetching tags and checking out $TAG"
git fetch --tags --prune origin

if git rev-parse -q --verify "refs/tags/$TAG" >/dev/null; then
  git checkout --detach "$TAG"
else
  fail "Tag $TAG was not found after git fetch"
fi

log "Downloading frontend build asset $ARCHIVE"
TMP_DIR="$(mktemp -d)"
"$GH_BIN" release download "$TAG" -R "$REPO" -p "$ARCHIVE" -D "$TMP_DIR" || fail "Could not download release asset $ARCHIVE"
[[ -f "$TMP_DIR/$ARCHIVE" ]] || fail "Release asset is missing: $ARCHIVE"

log "Validating built frontend assets"
mkdir -p "$TMP_DIR/extract"
tar -xzf "$TMP_DIR/$ARCHIVE" -C "$TMP_DIR/extract"
[[ -f "$TMP_DIR/extract/public/build/manifest.json" ]] || fail "Archive does not contain public/build/manifest.json"

log "Installing built frontend assets"
BACKUP_DIR=""
if [[ -d public/build ]]; then
  BACKUP_DIR="public/build.previous.$$"
  rm -rf "$BACKUP_DIR"
  mv public/build "$BACKUP_DIR"
fi

if ! mv "$TMP_DIR/extract/public/build" public/build; then
  [[ -n "$BACKUP_DIR" ]] && mv "$BACKUP_DIR" public/build
  fail "Could not install public/build"
fi
[[ -n "$BACKUP_DIR" ]] && rm -rf "$BACKUP_DIR"
rm -f public/hot

log "Installing production PHP dependencies"
"$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

log "Running database migrations"
"$PHP_BIN" artisan migrate --force

log "Refreshing Laravel production caches"
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

log "Release $TAG deployed successfully"
printf 'App: %s\nFrontend: public/build\nPHP: %s\n' "$APP_DIR" "$("$PHP_BIN" -r 'echo PHP_VERSION;')"
