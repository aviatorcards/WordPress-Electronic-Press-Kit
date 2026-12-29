=== WP Electronic Press Kit ===
Contributors: tristan
Tags: epk, music, press kit, musician, band
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Press kit plugin for musicians and bands: bios, photos, media, press, shows, tech rider, and contact.

== Description ==

WP Electronic Press Kit stores the material a venue, promoter, or journalist usually asks for, then shows it on a kit page, with the `[epk]` shortcode, or with the Press Kit block.

* Three bios: elevator pitch, medium, and full. The short and medium fields have character counters.
* Genres and lineup, used by the REST summary and optional structured data.
* Photo gallery from the media library, with optional credits and a ZIP press photo pack. The pack needs the PHP Zip extension.
* Audio and video links. The first link in each list is embedded when the host is YouTube, Vimeo, Spotify, SoundCloud, Bandcamp, or Apple Music.
* Press clippings with optional pull quotes.
* Upcoming shows and notable past shows.
* Social metrics.
* Stage plot image, tech rider file, channel-ordered input list, and tech notes.
* Booking contact name, role, email, and phone.
* Social profile links.
* Copy buttons for each bio.
* Print view and a compact one-sheet for the browser print dialog or Save as PDF.
* Admin outreach log for venues contacted.

= Display Options =

Press kits use the `epk_artist` post type. Published kits are available at `/epk/post-name/` by default, and the archive is `/epk/`. Themes can override the single template with `single-epk_artist.php`. If the theme does not provide that file, the plugin uses `templates/single-epk.php`.

Kits can also be embedded with the `[epk]` shortcode or the Press Kit block.

= Shortcode =

`[epk]` — uses the current post if it is a press kit.
`[epk id="123"]` — render a specific kit.
`[epk slug="my-band"]` — render by slug.
`[epk sections="bio,photos,contact"]` — limit to specific sections.

Available section keys: `bio`, `photos`, `audio`, `video`, `press`, `shows`, `metrics`, `tech`, `contact`, `social`.

The `shows` section prints upcoming shows and notable past shows.

Draft, pending, private, future, and password-protected kits are shown only to users who can read them, unless a private share link is enabled and used. The public REST summary follows the same rule.

= Optional settings =

Press Kits → Settings has two options. Both are off by default.

* Schema.org MusicGroup data and social sharing tags on public kit pages.
* Private share links for unpublished kits. Anyone with the link can view that kit until the token is rotated or the setting is turned off.

= PHP =

This plugin requires PHP 7.4 or later, matching WordPress. Run a PHP build that currently receives security fixes from PHP.net or from your Linux distribution. Some distributions backport security patches onto older PHP streams and keep the original version number, so check the package version from your vendor rather than treating an older `php -v` string as unpatched. Updating this plugin does not patch PHP itself.

= Tools =

`tools/venue_scorer/` is an optional Python script. It reads a published kit from the REST summary, scores venues, and can post outreach entries back to WordPress. It is not required to use the plugin.

== Installation ==

1. Copy the plugin files into a folder under `/wp-content/plugins/`, for example `wp-epk`. The main file is `wp-epk.php`.
2. Activate the plugin through the Plugins menu in WordPress.
3. Go to Press Kits → Add New and fill in the kit.
4. Optionally create a page with the `[epk id="..."]` shortcode or the Press Kit block.

== Frequently Asked Questions ==

= Can I host more than one artist? =

Yes. Each press kit is its own post.

= Can I keep a press kit private? =

Use Draft, Pending, Private, or a password in the publish box. You can also change the rewrite slug with the `wp_epk_rewrite_slug` filter. Visitors who cannot read the kit will not see it through the shortcode, block, or public REST summary.

= How do I theme this? =

Add `single-epk_artist.php` to your theme. To start from the plugin fallback, copy `templates/single-epk.php` and rename the copy to `single-epk_artist.php`. A theme file named `single-epk.php` does not override the plugin template.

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
