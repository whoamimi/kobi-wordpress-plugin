#!/usr/bin/env bash
# Publishes a git tag, and the current images, to the WordPress.org plugin directory. Usage: bin/publish-wordpress-org.sh 1.2.0
# Needs SVN_USERNAME and SVN_PASSWORD. SVN_URL can point to another repository, for trying this out.
set -euo pipefail

version=$1
url=${SVN_URL:-https://plugins.svn.wordpress.org/kobi-ai}
cd "$(dirname "$0")/.."

svn_dir=$(mktemp -d)
svn checkout -q --non-interactive --depth immediates "$url" "$svn_dir"
mkdir -p "$svn_dir/assets"
svn add -q --force --depth empty "$svn_dir/assets"
svn update -q --non-interactive --set-depth infinity "$svn_dir/trunk" "$svn_dir/assets"
svn update -q --non-interactive --set-depth immediates "$svn_dir/tags"

# Replace the files, so that files removed here are also removed there. The images belong to the directory page and not
# to a version, so they come from the current commit and are updated even when the version is already out.
find "$svn_dir/assets" -mindepth 1 -delete
git archive HEAD:.wordpress-org | tar -x -C "$svn_dir/assets"
message="Update the directory images"
if [ -d "$svn_dir/tags/$version" ]; then
	echo "Version $version is already on WordPress.org."
else
	message="Release $version"
	find "$svn_dir/trunk" -mindepth 1 -delete
	git archive "$version" | tar -x -C "$svn_dir/trunk"
fi

cd "$svn_dir"
svn status trunk assets | sed -n 's/^! *//p' | while read -r file; do svn delete -q "$file@"; done
svn add -q --force trunk assets
# Without these, browsers download the images instead of showing them.
find assets -name '*.png' -exec svn propset -q svn:mime-type image/png {} +
find assets -name '*.svg' -exec svn propset -q svn:mime-type image/svg+xml {} +
if [ ! -d "tags/$version" ]; then
	svn copy -q trunk "tags/$version"
fi

if [ -z "$(svn status)" ]; then
	echo "Nothing to publish."
	exit
fi
svn status

printf '%s' "$SVN_PASSWORD" | svn commit -m "$message" --non-interactive --no-auth-cache --username "$SVN_USERNAME" --password-from-stdin
