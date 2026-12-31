=== Kobi AI ===
Contributors: whoamimi
Tags: github, badge, ai, provenance, transparency
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show how much of a GitHub repository people wrote and how much AI wrote, with a Kobi contribution badge or certificate.

== Description ==

[Kobi](https://kobi-github-app.vercel.app/) reads a GitHub repository's history and shows what people wrote, what AI wrote, and how well the record backs that up. This plugin puts the result on your WordPress site.

* **Badge:** the same badge that Kobi supplies for READMEs, with the score, the human share, or one of eight research integrity benchmarks.
* **Certificate card:** score, status, human and AI split, and commit counts as text that screen readers and search engines can read.
* **Block and shortcode:** use the Kobi Certificate block in posts, pages, widgets and templates, or `[kobi_certificate]` anywhere shortcodes work.
* **Every blog post, if you choose:** one setting shows your default repository above or below all posts. It is off until you turn it on.
* **Fast pages:** results are cached, and out-of-date results are refreshed in the background.
* **Private for visitors:** your server fetches the results, so visitors' browsers do not contact Kobi.

You do not need an account or an API key for public repositories. Private repositories need the [Kobi GitHub App](https://github.com/apps/databy-kobi) and `"publicBadge": true` in the repository's `.kobi/config.json`.

The score rates how traceable a history is, not how human it is. Kobi reads declared evidence, so AI use that nobody recorded appears as human.

= Shortcode =

`[kobi_certificate repository="owner/repo" display="card" link="yes"]`

* `repository`: a name such as `owner/repo`, or a github.com address. Defaults to the repository in Settings > Kobi AI.
* `display`: `badge` (default) or `card`.
* `badge`: `full` (default), `score`, `human`, `attribution`, `provenance`, `citations`, `authorisation`, `disclosure`, `reproducibility`, `tamper` or `uncertainty`.
* `theme`: `light` (default) or `dark`, for certified repositories and evaluated benchmarks.
* `link`: `yes` to link to the full certificate on the Kobi website. Defaults to `no`.

== External services ==

This plugin depends on Kobi, a service that audits GitHub repositories. It cannot show anything without it.

Your server contacts `https://kobi-github-app.vercel.app` when a block, shortcode or the settings screen shows a repository that has no cached result, and again when a cached result is out of date. It sends the name of the GitHub repository, the badge options and the plugin version. As with any web request, Kobi also receives your server's IP address. It receives nothing about your visitors. If you turn on the certificate link, visitors who follow it go to the Kobi website.

Kobi reads the repository from GitHub to answer.

* [Kobi website](https://kobi-github-app.vercel.app/)
* [Kobi privacy policy](https://kobi-github-app.vercel.app/privacy)
* [Kobi support](https://kobi-github-app.vercel.app/support)

== Installation ==

1. In your dashboard, go to Plugins > Add New Plugin, find Kobi AI or upload its ZIP file, then activate it.
2. Optional: go to Settings > Kobi AI and enter a default repository.
3. Add the Kobi Certificate block to a post or page, and enter a repository.

== Frequently Asked Questions ==

= Why does nothing appear on my site? =

Visitors see nothing when Kobi has no result. Sign in and view the page, or open it in the editor, to see the reason. A first audit of a large repository can take a minute.

= Can Kobi appear on every blog post? =

Yes. Go to Settings > Kobi AI, enter a default repository, and set "Show on all blog posts" to above or below the post. It appears on single posts, not on pages or lists of posts, and skips posts that already contain a Kobi block or shortcode.

= How often do results change? =

Once an hour by default. Change this, or clear cached results, in Settings > Kobi AI. If you use a page cache, it must expire too.

= Can I use my own copy of Kobi? =

Yes. Return its address from the `kobi_ai_service_url` filter:

`add_filter( 'kobi_ai_service_url', function () { return 'https://kobi.example.com'; } );`

= What does the plugin store? =

Its settings, and cached results as transients. Deleting the plugin removes both.

== Screenshots ==

1. A badge and a certificate card on a page.
2. The Kobi Certificate block in the editor.
3. Settings > Kobi AI.

== Changelog ==

= 1.1.0 =
* Added a setting that shows the default repository on all blog posts. It is off by default.

= 1.0.0 =
* First release.
