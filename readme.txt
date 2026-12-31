=== Kobi AI ===
Contributors: whoamimi
Tags: ai, transparency, sources, badge, github
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show readers how reliable the record behind a post is: AI use, sources and dates in a pill, or a Kobi certificate for a GitHub repository.

== Description ==

Kobi shows readers the record behind what they are reading.

**The reading pill** sits on a post and describes that post. Choose what it shows:

* **Certification, AI use and sources** (default): the content record is "Certified" when the author has stated how AI was used and the post links to at least one source. Otherwise it "Needs review".
* **AI use, sources and date**
* **AI use only**, **sources only** or **date only**

AI use is what the author states in the editor: none, assisted or written by AI. If the author has not said, so does the pill. Sources are the different pages on other sites that the post links to, without paid links.

Certification is about the record, not the content. Kobi does not guess whether AI wrote a post, check its sources, or judge whether it is accurate. Everything in the pill comes from your own site.

**Repository badges and certificates** come from the [Kobi service](https://kobi-github-app.vercel.app/), which reads a GitHub repository's history and shows what people wrote, what AI wrote, and how well the record backs that up.

* **Badge:** the same badge that Kobi supplies for READMEs, with the score, the human share, or one of eight research integrity benchmarks.
* **Certificate card:** score, status, human and AI split, and commit counts as text that screen readers and search engines can read.
* **Block and shortcode:** use the Kobi Certificate block in posts, pages, widgets and templates, or `[kobi_certificate]` anywhere shortcodes work.
* **Every blog post, if you choose:** one setting shows the reading pill, or your default repository, above or below all posts. It is off until you turn it on.
* **Fast pages:** results are cached, and out-of-date results are refreshed in the background.
* **Private for visitors:** your server fetches the results, so visitors' browsers do not contact Kobi.

You do not need an account or an API key for public repositories. Private repositories need the [Kobi GitHub App](https://github.com/apps/databy-kobi) and `"publicBadge": true` in the repository's `.kobi/config.json`.

The score rates how traceable a history is, not how human it is. Kobi reads declared evidence, so AI use that nobody recorded appears as human.

= Shortcode =

`[kobi_certificate repository="owner/repo" display="card" link="yes"]`

* `repository`: a name such as `owner/repo`, or a github.com address. Defaults to the repository in Settings > Kobi AI.
* `display`: `badge` (default), `card`, or `post` for the reading pill. The reading pill uses only the `pill` option.
* `pill`: `certified` (default), `facts`, `ai`, `sources` or `date`, for the reading pill.
* `badge`: `full` (default), `score`, `human`, `attribution`, `provenance`, `citations`, `authorisation`, `disclosure`, `reproducibility`, `tamper` or `uncertainty`.
* `theme`: `light` (default) or `dark`, for certified repositories and evaluated benchmarks.
* `link`: `yes` to link to the full certificate on the Kobi website. Defaults to `no`.

== External services ==

The repository badge and certificate card depend on Kobi, a service that audits GitHub repositories. The reading pill does not use it, and sends nothing anywhere.

Your server contacts `https://kobi-github-app.vercel.app` when a block, shortcode or the settings screen shows a repository that has no cached result, and again when a cached result is out of date. It sends the name of the GitHub repository, the badge options and the plugin version. As with any web request, Kobi also receives your server's IP address. It receives nothing about your visitors. If you turn on the certificate link, visitors who follow it go to the Kobi website.

Kobi reads the repository from GitHub to answer.

* [Kobi website](https://kobi-github-app.vercel.app/)
* [Kobi privacy policy](https://kobi-github-app.vercel.app/privacy)
* [Kobi support](https://kobi-github-app.vercel.app/support)

== Installation ==

1. In your dashboard, go to Plugins > Add New Plugin, find Kobi AI or upload its ZIP file, then activate it.
2. To show the reading pill on every post, go to Settings > Kobi AI and set "Show on all blog posts" to above or below the post.
3. When you edit a post, state its AI use in the Kobi AI panel of the post settings.
4. To show a repository, add the Kobi Certificate block to a post or page, and enter the repository.

== Frequently Asked Questions ==

= Why does nothing appear on my site? =

Visitors see nothing when Kobi has no result. Sign in and view the page, or open it in the editor, to see the reason. A first audit of a large repository can take a minute.

= Can Kobi appear on every blog post? =

Yes. Go to Settings > Kobi AI and set "Show on all blog posts" to above or below the post. Choose the reading pill, or enter a default repository to show its badge or card. It appears on single posts, not on pages or lists of posts, and never twice in the same form.

= Does "Certified" mean that a post is accurate? =

No. It means that the author has stated how AI was used and has linked at least one source. The pill shows both next to the result, so readers can judge for themselves.

= How often do results change? =

Once an hour by default. Change this, or clear cached results, in Settings > Kobi AI. If you use a page cache, it must expire too.

= Can I use my own copy of Kobi? =

Yes. Return its address from the `kobi_ai_service_url` filter:

`add_filter( 'kobi_ai_service_url', function () { return 'https://kobi.example.com'; } );`

= What does the plugin store? =

Its settings, each post's statement of AI use, and cached results as transients. Deleting the plugin removes them all.

== Screenshots ==

1. The reading pill on a post.
2. The Kobi Certificate block in the editor.
3. Settings > Kobi AI.
4. A repository badge and certificate card on a page.

== Changelog ==

= 1.2.0 =
* Added the reading pill, which certifies a post's record and shows its AI use and sources. Four other kinds show other facts.
* Added a field for authors to state how AI was used in a post.
* The reading pill is now the first choice for showing Kobi on all blog posts. Choices you have already saved do not change.

= 1.1.0 =
* Added a setting that shows the default repository on all blog posts. It is off by default.

= 1.0.0 =
* First release.
