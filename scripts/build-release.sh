#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(git rev-parse --show-toplevel 2>/dev/null)" || {
    echo "Run this script from inside the Sirajganj-IT Git repository." >&2
    exit 1
}
VERSION="${1:-$(git -C "$ROOT" describe --tags --always)}"
OUTPUT_DIR="${2:-$ROOT/dist}"
COMMIT="$(git -C "$ROOT" rev-parse HEAD)"
BUILT_AT="$(date -u +'%Y-%m-%dT%H:%M:%SZ')"

if [[ ! "$VERSION" =~ ^[A-Za-z0-9._-]{1,80}$ ]]; then
    echo "Release version may contain only letters, numbers, dot, underscore and hyphen." >&2
    exit 1
fi

if [[ -n "$(git -C "$ROOT" status --porcelain)" ]]; then
    echo "Refusing to package a dirty working tree. Commit or stash changes first." >&2
    exit 1
fi

for command in composer php zip sha256sum; do
    if ! command -v "$command" >/dev/null 2>&1; then
        echo "Required build command is missing: $command" >&2
        exit 1
    fi
done

if [[ ! -f "$ROOT/composer.lock" ]]; then
    echo "composer.lock is required for a reproducible release." >&2
    exit 1
fi

mkdir -p "$OUTPUT_DIR"
OUTPUT_DIR="$(cd "$OUTPUT_DIR" && pwd)"
ARCHIVE_NAME="sirajganj-it-$VERSION.zip"
ARCHIVE_PATH="$OUTPUT_DIR/$ARCHIVE_NAME"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

git -C "$ROOT" archive --format=tar "$COMMIT" | tar -xf - -C "$STAGE"

(
    cd "$STAGE"

    # Environment files, customer uploads and runtime caches must never ship in a release.
    find . -maxdepth 1 -type f -name '.env*' ! -name '.env.example' -delete
    rm -rf .git .github tests node_modules
    if [[ -d storage/app/private ]]; then
        find storage/app/private -mindepth 1 -delete
    fi
    for directory in storage/logs storage/framework/cache storage/framework/sessions storage/framework/views; do
        if [[ -d "$directory" ]]; then
            find "$directory" -mindepth 1 -delete
        fi
    done
    mkdir -p storage/app/private storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache
    find bootstrap/cache -maxdepth 1 -type f -name '*.php' -delete

    composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
    php artisan package:discover --ansi

    LOCK_SHA="$(sha256sum composer.lock | awk '{print $1}')"
    cat > RELEASE-MANIFEST.json <<EOF
{
  "product": "Sirajganj-IT",
  "version": "$VERSION",
  "commit": "$COMMIT",
  "built_at": "$BUILT_AT",
  "composer_lock_sha256": "$LOCK_SHA",
  "environment_file_included": false,
  "customer_private_files_included": false
}
EOF
)

rm -f "$ARCHIVE_PATH" "$ARCHIVE_PATH.sha256"
(
    cd "$STAGE"
    zip -qr "$ARCHIVE_PATH" .
)
sha256sum "$ARCHIVE_PATH" > "$ARCHIVE_PATH.sha256"

echo "Release archive: $ARCHIVE_PATH"
echo "Checksum: $ARCHIVE_PATH.sha256"
