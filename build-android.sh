#!/usr/bin/env bash
set -euo pipefail
project="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
root="${SURFACE_SOURCE_ROOT:-$(cd "$project/../.." && pwd)}"
composer --working-dir="$project" install --no-interaction --no-progress
export SURFACE_ANDROID_PROJECT="$project" SURFACE_ANDROID_APP_ID=dev.surfacephp.go
export SURFACE_ANDROID_LABEL="Surface Go"
export SURFACE_FULL_RUNTIME=1
export SURFACE_ANDROID_VERSION_NAME=0.1.1 SURFACE_ANDROID_VERSION_CODE=2
export SURFACE_ANDROID_OUTPUT="${SURFACE_ANDROID_OUTPUT:-$root/dist/surface-go.apk}"
exec bash "$root/platform/android/build-apk.sh" "$@"
