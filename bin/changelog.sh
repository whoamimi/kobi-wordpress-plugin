#!/usr/bin/env bash
# Prints the changelog entry of one version from readme.txt. Usage: bin/changelog.sh 1.2.0
set -euo pipefail

entry=$(awk -v heading="= $1 =" '
	/^== / { changelog = ($0 == "== Changelog =="); entry = 0; next }
	changelog && /^= / { entry = ($0 == heading); next }
	entry && NF
' "$(dirname "$0")/../readme.txt")

if [ -z "$entry" ]; then
	echo "readme.txt has no changelog entry for $1." >&2
	exit 1
fi
printf '%s\n' "$entry"
