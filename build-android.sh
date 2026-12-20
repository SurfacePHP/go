#!/usr/bin/env bash
set -euo pipefail
project="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
root="${SURFACE_SOURCE_ROOT:-$(cd "$project/../.." && pwd)}"
composer --working-dir="$project" install --no-interaction --no-progress
# Composer's mirrored path packages can change without a version/lock change.
# Refresh existing copies before compiling PHP and Java into the same APK.
composer --working-dir="$project" reinstall 'surfacephp/*' --no-interaction --no-progress
export SURFACE_ANDROID_PROJECT="$project" SURFACE_ANDROID_APP_ID=dev.surfacephp.go
export SURFACE_ANDROID_LABEL="Surface Go"
export SURFACE_ANDROID_GO=1
export SURFACE_FULL_RUNTIME=1
source "$project/version.sh"
export SURFACE_ANDROID_VERSION_NAME="$version" SURFACE_ANDROID_VERSION_CODE="$code"
export SURFACE_ANDROID_OUTPUT="${SURFACE_ANDROID_OUTPUT:-$root/dist/surface-go.apk}"
exec bash "$root/platform/android/build-apk.sh" "$@"
