# Kobi AI for WordPress

A WordPress plugin that shows [Kobi](https://kobi-github-app.vercel.app/) contribution badges and certificates for GitHub repositories. The service itself lives in [kobi-github-app](https://github.com/whoamimi/kobi-github-app).

What it does, its settings and its shortcode are described in [readme.txt](readme.txt), the file WordPress.org reads.

## Install on your site

You need WordPress 6.3 or later, PHP 7.4 or later, and an administrator account.

1. [Download the plugin](https://github.com/whoamimi/kobi-wordpress-plugin/archive/refs/heads/main.zip). Keep the file zipped.
2. In your WordPress dashboard, go to **Plugins > Add New Plugin > Upload Plugin**, choose the file, then select **Install Now** and **Activate**.
3. Edit a post or page, add the **Kobi Certificate** block, and enter a public GitHub repository, such as `owner/repo`.

To show Kobi on every blog post without adding the block, enter a default repository in **Settings > Kobi AI** and set **Show on all blog posts** to above or below the post.

To update, download and upload the plugin again, and choose to replace the current version.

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
| `includes/class-renderer.php` | Block and shortcode output |
| `includes/class-settings.php` | Settings > Kobi AI |
| `blocks/certificate/` | Block metadata, editor script, styles |
| `uninstall.php` | Removes settings and cached results |
| `.wordpress-org/` | Icon and screenshots for the plugin directory |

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

1. Set the version in `kobi-ai.php` (twice), `blocks/certificate/block.json`, `blocks/certificate/index.asset.php` and `Stable tag` in `readme.txt`, and add a changelog entry. A test checks that they agree.
2. Build the ZIP and submit it at [wordpress.org/plugins/developers/add](https://wordpress.org/plugins/developers/add/).
