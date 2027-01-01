=== Kobi AI ===
Contributors: whoamimi
Tags: badge, ai, transparency, github, certification
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Small certification pills for your posts: AI use, sources and certification, or the Kobi results of a GitHub repository.

== Description ==

Kobi adds small badges to your posts and pages. Each one shows readers part of the record behind what they are reading.

**Small, and sized to fit.** A badge is about 38 pixels high in normal text. It takes its font from the text around it, and its text is half that size, so it is larger in a heading. It works on its own, in a sentence, in a list, in a table or in a narrow column.

= Badges about a post =

* **Certification, AI use and sources** (default): the record is "Certified" when the author has stated how AI was used and the post links to at least one source. Otherwise it "Needs review".
* **AI use, sources and date**
* **AI use only**, **sources only** or **date only**

AI use is what the author states in the editor: none, assisted or written by AI. If the author has not said, so does the badge. Sources are the different pages on other sites that the post links to, without paid links.

Certification is about the record, not the content. Kobi does not guess whether AI wrote a post, check its sources, or judge whether it is accurate. Everything in these badges comes from your own site.

= Badges about a GitHub repository =

These show the results of the [Kobi service](https://kobi-github-app.vercel.app/), which reads a repository's history and shows what people wrote, what AI wrote, and how well the record backs that up. The codes are those of the [Kobi badge lookup](https://kobi-github-app.vercel.app/badges), which explains each badge.

* **Full record** (KR-FR): status, traceability score and declared human share
* **Traceability score** (KR-TS)
* **Declared human share** (KR-HS)
* **Contribution attribution** (KB-CA)
* **Provenance preservation** (KB-PP)
* **Citation integrity** (KB-CI)
* **Agent authorisation** (KB-AA)
* **Disclosure accuracy** (KB-DA)
* **Research reproducibility** (KB-RR)
* **Tamper awareness** (KB-TA)
* **Epistemic uncertainty** (KB-EU)

The last eight are benchmarks. Kobi computes most of them from cases that the repository supplies, so the badge says "self-reported". Without cases it says "Not evaluated".

There is also a larger **certificate card**, with the human and AI split and commit counts.

= Features =

* **Block and shortcode:** use the Kobi Certificate block in posts, pages, widgets and templates, or `[kobi_certificate]` anywhere shortcodes work.
* **Every blog post, if you choose:** one setting shows a badge about the post, or your default repository, above or below all posts. It is off until you turn it on.
* **Real text:** badges stay sharp at any zoom, and screen readers, search engines and translation tools can read them.
* **Fast pages:** results are cached, and out-of-date results are refreshed in the background.
* **Private for visitors:** your server fetches the results, so visitors' browsers do not contact Kobi.

You do not need an account or an API key for public repositories. Private repositories need the [Kobi GitHub App](https://github.com/apps/databy-kobi) and `"publicBadge": true` in the repository's `.kobi/config.json`.

The score rates how traceable a history is, not how human it is. Kobi reads declared evidence, so AI use that nobody recorded appears as human. The human share is a range when some commits cannot be attributed.

= Shortcode =

`[kobi_certificate repository="owner/repo" display="card" link="yes"]`

* `repository`: a name such as `owner/repo`, or a github.com address. Defaults to the repository in Settings > Kobi AI.
* `display`: `badge` (default), `card`, or `post` for a badge about the post (the reading pill), which uses only the `pill` option.
* `pill`: `certified` (default), `facts`, `ai`, `sources` or `date`.
* `badge`: `full` (default), `score`, `human`, `attribution`, `provenance`, `citations`, `authorisation`, `disclosure`, `reproducibility`, `tamper` or `uncertainty`.
* `theme`: `light` (default) or `dark`.
* `link`: `yes` to link to the full certificate on the Kobi website. Defaults to `no`.

A shortcode can go inside a sentence or a heading: `Our tool [kobi_certificate repository="owner/repo" badge="score"] is open source.`

== External services ==

The repository badge and certificate card depend on Kobi, a service that audits GitHub repositories. The reading pill does not use it, and sends nothing anywhere.

Your server contacts `https://kobi-github-app.vercel.app` when a block, shortcode or the settings screen shows a repository that has no cached result, and again when a cached result is out of date. It sends the name of the GitHub repository and the plugin version. As with any web request, Kobi also receives your server's IP address. It receives nothing about your visitors. If you turn on the certificate link, visitors who follow it go to the Kobi website.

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

= How do I change the size of a badge? =

It follows the text around it. To set it yourself, select the block and choose a size under Typography. The text of a badge is half the size you choose, and stays between 8 and 13 pixels.

= How do I show several badges side by side? =

Put the blocks in a Row block, or put several shortcodes in one paragraph.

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

1. Badges in a post: under the title, in a heading, in a sentence and in a list. Each takes its size from the text around it.
2. Every kind of badge. The values are the examples from the Kobi badge lookup.
3. Choosing a badge in the editor.
4. The same post on a phone.
5. Settings > Kobi AI.
6. The larger certificate card.

== Changelog ==

= 1.4.0 =
* Every badge has a new design: a small name above each value, a dashed edge, and the Kobi flower in the middle of the round end. It is the design of Kobi's VitePress plugin and GitHub badges.
* Badges are now about 38 pixels high in normal text, instead of 20.
* The status is shown in words, and the flower wears a cap when a result is missing or needs review. The yellow and blue badges are gone.
* The dark theme works on every repository badge.
* A repository with a good record is now called "Traceable" instead of "Certified". Badges about a post still say "Certified".
* The human share is labelled as declared, and is a range when some commits cannot be attributed.
* Benchmark badges show the number of cases.

= 1.3.0 =
* Badges are now as small as the badges in a GitHub README, and take their font and size from the text around them.
* Badges are text instead of images, so they stay sharp and can be read by screen readers and translated.
* Shortcode badges can go inside a sentence, a heading, a list or a table.
* The block has a font size setting.
* One request to Kobi now covers every badge of a repository.

= 1.2.0 =
* Added the reading pill, which certifies a post's record and shows its AI use and sources. Four other kinds show other facts.
* Added a field for authors to state how AI was used in a post.
* The reading pill is now the first choice for showing Kobi on all blog posts. Choices you have already saved do not change.

= 1.1.0 =
* Added a setting that shows the default repository on all blog posts. It is off by default.

= 1.0.0 =
* First release.
