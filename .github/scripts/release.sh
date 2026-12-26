#!/usr/bin/env bash
set -euo pipefail

version=$(grep -m1 -oP '^## \[?\K[0-9]+\.[0-9]+\.[0-9]+' CHANGELOG.md || true)

if [ -z "$version" ] || [ -n "$(git tag --list "v$version" "$version")" ]; then
    echo "The changelog has no version that is not released yet."
    exit 0
fi

notes=$(mktemp)
awk -v version="$version" '
    /^## / { inside = index($0, "## [" version "]") == 1 || index($0, "## " version " ") == 1; next }
    /^\[[^]]+\]: / { inside = 0 }
    inside
' CHANGELOG.md > "$notes"

gh release create "v$version" --target "$(git rev-parse HEAD)" --title "v$version" --notes-file "$notes"
