=== WP Electronic Press Kit ===
Contributors: tristan
Tags: epk, music, press kit, musician, band, booking
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A complete Electronic Press Kit plugin for musicians and bands. Manage bios, photos, audio/video, press, tech rider, and contact info from a single screen.

== Description ==

WP Electronic Press Kit gives you a single place to manage every component a venue or promoter needs to say "yes" in under 30 seconds:

* **Three bio lengths** — elevator pitch, medium, and full — with character counters.
* **Photo gallery** — drag photos from the WordPress media library; landscape and portrait shots side-by-side. Optional credits and a downloadable press photo pack.
* **Audio & video links** — Spotify, Bandcamp, SoundCloud, YouTube, Vimeo. The first link auto-embeds when it comes from a supported host.
* **Press clippings** — pull-quotes plus links to reviews, interviews, and features.
* **Upcoming and past shows** — confirmed dates alongside notable past shows.
* **Copy buttons** — grab the elevator pitch, medium bio, or full bio in one click.
* **Print / save one-sheet** — a compact layout meant for print or the browser's Save as PDF action.
* **Social metrics** — show off the impressive numbers, hide the rest.
* **Tech rider & stage plot** — upload a stage plot image, attach a tech rider PDF, and build a channel-ordered input list.
* **Contact card** — booking agent, role, email, phone.
* **Social media links** — predefined platforms for consistent display.

= Display Options =

Press kits show up as their own custom post type (`/epk/your-band/`), embeddable via the `[epk]` shortcode, or via the **Press Kit** Gutenberg block. Themes can override the single template by providing `single-epk_artist.php`.

= Shortcode =

`[epk]` — uses the current post if it is an EPK.
`[epk id="123"]` — render a specific kit.
`[epk slug="my-band"]` — render by slug.
`[epk sections="bio,photos,contact"]` — limit to specific sections.

Available section keys: `bio`, `photos`, `audio`, `video`, `press`, `shows`, `metrics`, `tech`, `contact`, `social`.

Draft, pending, private, and password-protected kits are shown only to users who can read them. The public REST summary follows the same rule.

Optional extras, both off by default:

* **schema.org MusicGroup data and social sharing tags** on public kit pages.
* **Private share links** for unpublished kits. Anyone with the link can view that kit until the token is rotated or the setting is turned off.

= PHP =

This plugin requires PHP 7.4 or later, matching WordPress. Run a PHP build that currently receives security fixes from PHP.net or from your Linux distribution. Some distributions backport security patches onto older PHP streams and keep the original version number, so check the package version from your vendor rather than treating an older `php -v` string as unpatched. Updating this plugin does not patch PHP itself.

== Installation ==

1. Upload the `wp-epk` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Press Kits → Add New** and start filling out your sections.
4. Optionally create a "Press" page with the `[epk id="..."]` shortcode for a friendlier URL.

== Frequently Asked Questions ==

= Can I host more than one artist? =

Yes — each press kit is its own post.

= Can I keep a press kit private? =

Set the post status to **Private** or **Password Protected** in the publish box, or change the rewrite slug via the `wp_epk_rewrite_slug` filter. Unpublished, private, and password-protected kits are not rendered by the shortcode or public REST summary for visitors who cannot read them.

= How do I theme this? =

Two ways: drop a `single-epk_artist.php` into your theme, or copy `templates/single-epk.php` from this plugin into your theme.

== Changelog ==

= 1.2.0 =
* Add a print / save-as-PDF one-sheet view.
* Add photo credits and a downloadable press photo pack.
* Show upcoming shows alongside notable past shows.
* Add copy buttons for the three bios.
* Optional schema.org MusicGroup data and social sharing tags, off by default.
* Optional private share links for unpublished kits, off by default.

= 1.1.0 =
* Tested with WordPress 7.2 and PHP 7.4 through 8.6.
* Tightened access checks so unpublished, private, and password-protected kits are not exposed through the shortcode, block, or public REST summary.
* Restricted automatic embeds to supported music and video hosts.
* Validated media-library attachments when saving and rendering kits.
* Completed uninstall cleanup for remaining plugin meta keys.
* Removed tracked `.DS_Store` files.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.2.0 =
Adds promoter and journalist tools. Existing kits keep working. Optional public extras stay off until you enable them.

= 1.1.0 =
Compatibility and security update for current WordPress. Existing kits keep the same post type, meta keys, and shortcode attributes.
