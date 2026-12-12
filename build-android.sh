#!/usr/bin/env bash
set -euo pipefail
project="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
root="${SURFACE_SOURCE_ROOT:-$(cd "$project/../.." && pwd)}"
composer --working-dir="$project" install --no-interaction --no-progress
cache="$root/.surface/surface-go"
mkdir -p "$cache"
jar="$cache/zxing-core-3.5.3.jar"
if [[ ! -f "$jar" ]]; then
    curl --fail --location --retry 2 \
        https://repo.maven.apache.org/maven2/com/google/zxing/core/3.5.3/core-3.5.3.jar \
        -o "$jar.download"
    mv "$jar.download" "$jar"
fi
printf '%s  %s\n' 8d8064c1636fdaef7189dd9055c7d59950a8940a12f2293956446ec3c109fd82 "$jar" | sha256sum -c
export SURFACE_GO_SCANNER=1 SURFACE_GO_ZXING_JAR="$jar"
export SURFACE_ANDROID_PROJECT="$project" SURFACE_ANDROID_APP_ID=dev.surfacephp.go
export SURFACE_ANDROID_LABEL="Surface Go"
export SURFACE_ANDROID_VERSION_NAME=0.1.1 SURFACE_ANDROID_VERSION_CODE=2
export SURFACE_ANDROID_OUTPUT="${SURFACE_ANDROID_OUTPUT:-$root/dist/surface-go.apk}"
exec bash "$root/platform/android/build-apk.sh" "$@"
