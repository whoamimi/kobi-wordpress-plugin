#!/usr/bin/env bash
# Publishes a git tag to the WordPress.org plugin directory. Usage: bin/publish-wordpress-org.sh 1.2.0
# Needs SVN_USERNAME and SVN_PASSWORD. SVN_URL can point to another repository, for trying this out.
set -euo pipefail

version=$1
url=${SVN_URL:-https://plugins.svn.wordpress.org/kobi-ai}
cd "$(dirname "$0")/.."

if svn ls --non-interactive "$url/tags" | grep -qxF "$version/"; then
	echo "Version $version is already on WordPress.org."
	exit
fi

svn_dir=$(mktemp -d)
svn checkout -q --non-interactive --depth immediates "$url" "$svn_dir"
mkdir -p "$svn_dir/assets"
svn add -q --force --depth empty "$svn_dir/assets"
svn update -q --non-interactive --set-depth infinity "$svn_dir/trunk" "$svn_dir/assets"

# Replace the files, so that files removed from the plugin are also removed there.
find "$svn_dir/trunk" "$svn_dir/assets" -mindepth 1 -delete
git archive "$version" | tar -x -C "$svn_dir/trunk"
# .gitattributes keeps this folder out of archives of the whole repository, but not out of one of the folder itself.
git archive "$version:.wordpress-org" | tar -x -C "$svn_dir/assets"

cd "$svn_dir"
svn status trunk assets | sed -n 's/^! *//p' | while read -r file; do svn delete -q "$file@"; done
svn add -q --force trunk assets
# Without these, browsers download the images instead of showing them.
find assets -name '*.png' -exec svn propset -q svn:mime-type image/png {} +
find assets -name '*.svg' -exec svn propset -q svn:mime-type image/svg+xml {} +
svn copy -q trunk "tags/$version"
svn status

printf '%s' "$SVN_PASSWORD" | svn commit -m "Release $version" --non-interactive --no-auth-cache --username "$SVN_USERNAME" --password-from-stdin
