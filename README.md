# Kobi AI for WordPress

A WordPress plugin that shows readers the record behind what they are reading: a post's AI use, sources and date in a pill, or a [Kobi](https://kobi-github-app.vercel.app/) certificate for a GitHub repository. The Kobi service lives in [kobi-github-app](https://github.com/whoamimi/kobi-github-app).

[![Demo: install the plugin, turn on the reading pill, state a post's AI use, and see the pill on the published post](docs/demo.gif)](docs/demo.mp4)

[Watch the demo as a video](docs/demo.mp4), with pause and full screen.

What the plugin does, its settings and its shortcode are described in [readme.txt](readme.txt), the file WordPress.org reads.

## Install on your site

You need WordPress 6.3 or later, PHP 7.4 or later, and an administrator account.

1. [Download the plugin](https://github.com/whoamimi/kobi-wordpress-plugin/releases/latest/download/kobi-ai.zip). Keep the file zipped.
2. In your WordPress dashboard, go to **Plugins > Add New Plugin > Upload Plugin**, choose the file, then select **Install Now** and **Activate**.
3. Go to **Settings > Kobi AI**, set **Show on all blog posts** to above or below the post, and save. Each post now shows the reading pill.
   **Pill type** sets what it shows.
4. When you edit a post, state its AI use in the **Kobi AI** panel of the post settings.

### Pill types

| Type | Shows |
|---|---|
| Certification (default) | "Certified" or "Needs review", AI use, sources |
| Facts | AI use, sources, date |
| AI use, sources, or date only | That one fact |

A post's record is certified when its author has stated the AI use and it links to at least one source. This says nothing about whether the post is accurate.

To use a different type in one post, add the **Kobi Certificate** block, set **Display** to the reading pill, and choose a type.

### Repositories

To show a GitHub repository's badge or certificate, add the **Kobi Certificate** block to a post or page and enter a public repository, such as `owner/repo`.

To update, download and upload the plugin again, and choose to replace the current version.

If you installed it from GitHub's ZIP of the `main` branch, WordPress adds the new version as a second plugin. Delete the older one first. This also deletes its settings and each post's statement of AI use.

## Build a release

This makes the ZIP for WordPress.org, with the folder name `kobi-ai`:

```bash
git archive --prefix=kobi-ai/ -o kobi-ai.zip HEAD
```

There is no build step. `.gitattributes` keeps development files out of the ZIP.

## Code

| Path | Contents |
|---|---|
| `kobi-ai.php` | Plugin header and hooks |
| `includes/class-client.php` | Requests to Kobi, checks on what it returns, caching |
| `includes/class-post-facts.php` | The reading pill, and the author's statement of AI use |
| `includes/class-renderer.php` | Block and shortcode output |
| `includes/class-settings.php` | Settings > Kobi AI |
| `blocks/certificate/` | Block metadata, editor script, styles |
| `assets/post-panel.js` | AI use panel in the block editor |
| `uninstall.php` | Removes everything the plugin stored |
| `bin/` | Release scripts, used by GitHub Actions |
| `docs/` | Demo video |
| `.wordpress-org/` | Banner, icon and screenshots for the plugin directory |

## How results are cached

- An up-to-date result is served from a transient.
- An out-of-date result is still served, and WP-Cron fetches a new one.
- With no result, an author waits up to 20 seconds and a visitor up to 5. If Kobi has not finished by then, WP-Cron tries again.
- A failure is remembered for a minute. When Kobi reports a repository as not found, its cached result is deleted, because it may have become private.

## Test

```bash
composer install
composer lint
```

The tests run inside WordPress and need a copy of it and an empty database, whose tables they delete:

```bash
git clone --depth 1 https://github.com/WordPress/WordPress /tmp/wordpress
```

```bash
WP_DIR=/tmp/wordpress WP_DB_HOST=127.0.0.1 WP_DB_NAME=wordpress_test WP_DB_USER=root WP_DB_PASSWORD=root composer test
```

They never contact Kobi. GitHub Actions runs both, along with [Plugin Check](https://wordpress.org/plugins/plugin-check/).

## Release

1. Set the version in `kobi-ai.php` (twice), `blocks/certificate/block.json`, `blocks/certificate/index.asset.php` and `Stable tag` in `readme.txt`.
2. Add a changelog entry to `readme.txt`. A test checks that the versions agree and have an entry.
3. Merge into `main`.

The [Release workflow](.github/workflows/release.yml) then runs the tests, creates a [GitHub release](https://github.com/whoamimi/kobi-wordpress-plugin/releases) with the changelog entry and `kobi-ai.zip`, and publishes the version on WordPress.org. Merges that keep the version publish nothing, except changed images in `.wordpress-org`.

### Connect WordPress.org

WordPress.org has approved the plugin. Do this once to connect it. Until then, the workflow only publishes on GitHub.

1. Under **Settings > Secrets and variables > Actions**, add the repository secrets `SVN_USERNAME` (your WordPress.org username, in the same upper and lower case) and `SVN_PASSWORD` (the SVN password from your WordPress.org profile, under [**Account & Security**](https://profiles.wordpress.org/me/profile/edit/group/3/?screen=svn-password)).
2. Under **Actions > Release**, select **Run workflow** on `main` to publish the current version. The plugin then appears at [wordpress.org/plugins/kobi-ai](https://wordpress.org/plugins/kobi-ai/).
