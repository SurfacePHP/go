#!/usr/bin/env bash
# Sourced by both mobile builds after Composer has prepared vendor/.
version="$(php "$root/scripts/build.php")"
if [[ ! $version =~ ^([0-9]+)\.([0-9]{1,2})\.([0-9]{1,2})(-beta\.[0-9]+)?$ ]]; then
    echo "Unsupported SurfacePHP release version: $version" >&2
    exit 1
fi
code=$((10#${BASH_REMATCH[1]} * 10000 + 10#${BASH_REMATCH[2]} * 100 + 10#${BASH_REMATCH[3]}))
printf '%s\n' "$version" > "$project/vendor/surface-version.txt"
