#!/usr/bin/env bash
set -euo pipefail
project="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
root="${SURFACE_SOURCE_ROOT:-$(cd "$project/../.." && pwd)}"
target="${1:-aarch64-apple-ios-sim}"
composer --working-dir="$project" install --no-interaction --no-progress
composer --working-dir="$project" reinstall 'surfacephp/*' --no-interaction --no-progress
export SURFACE_APPLE_APP_ID=dev.surfacephp.go
export SURFACE_APPLE_LABEL="Surface Go" SURFACE_APPLE_GO=1 SURFACE_FULL_RUNTIME=1
source "$project/version.sh"
export SURFACE_GO_VERSION="${version%%-*}" SURFACE_GO_BUILD="$code"
export APPLE_APP_OUTPUT="${APPLE_APP_OUTPUT:-$root/dist/apple/go/$target}"
exec bash "$root/platform/apple/build-app.sh" "$target" "$project"
