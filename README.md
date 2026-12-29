# WP Electronic Press Kit

WordPress plugin for musicians and bands to keep bios, photos, media, press, shows, tech details, and booking contact in one press kit.

## Requirements

| Item | Value |
| --- | --- |
| Plugin version | 1.2.0 |
| WordPress | 6.0 or later; tested up to 7.2 |
| PHP | 7.4 or later |
| License | GPL-2.0-or-later |

## Features

- Three bios: elevator pitch, medium, and full. The short and medium fields have character counters.
- Genres and lineup, used by the REST summary and optional structured data.
- Photo gallery from the media library, with optional credits and a ZIP press photo pack (`CREDITS.txt` included). The pack needs the PHP Zip extension.
- Audio and video links. The first link in each list is embedded when the host is YouTube, Vimeo, Spotify, SoundCloud, Bandcamp, or Apple Music.
- Press clippings with optional pull quotes.
- Upcoming shows and notable past shows.
- Social metrics.
- Stage plot image, tech rider file, channel-ordered input list, and tech notes.
- Booking contact name, role, email, and phone.
- Social profile links.
- Copy buttons for each bio.
- Print view and a compact one-sheet meant for the browser print dialog or Save as PDF.
- Admin outreach log for venues contacted. Entries can also be added through the authenticated outreach REST route.

## Installation

1. Copy this repository into a folder under `/wp-content/plugins/`, for example `wp-epk`. The main file is `wp-epk.php`.
2. Activate **WP Electronic Press Kit** on the Plugins screen.
3. Open **Press Kits → Add New** and fill in the kit.
4. Optional: create a page and embed the kit with the `[epk]` shortcode or the **Press Kit** block.

## Usage

Each kit is an `epk_artist` post. Published kits are available at `/epk/post-name/` by default, and the archive is `/epk/`. The rewrite slug can be changed with the `wp_epk_rewrite_slug` filter.

### Shortcode

```
[epk]
[epk id="123"]
[epk slug="my-band"]
[epk sections="bio,photos,contact"]
```

- `[epk]` uses the current post when that post is a press kit.
- `id` renders the kit with that post ID.
- `slug` renders the kit with that post slug.
- `sections` limits the output. The default is `all`.

Section keys: `bio`, `photos`, `audio`, `video`, `press`, `shows`, `metrics`, `tech`, `contact`, `social`.

The `shows` section prints upcoming shows and notable past shows.

### Block

In the block editor, add the **Press Kit** block, choose a kit, and optionally set the same comma-separated section list.

### REST summary

`GET /wp-json/wp-epk/v1/artist/{id}/summary` returns a JSON summary of a kit the current user is allowed to view. Outreach routes under `/wp-json/wp-epk/v1/artist/{id}/outreach` require permission to edit that kit.

## Display and theming

- Single kit pages use the theme template `single-epk_artist.php` when the theme provides one.
- Otherwise the plugin falls back to `templates/single-epk.php`. To customize that fallback, copy it to the theme as `single-epk_artist.php`. Copying it as `single-epk.php` does not override the plugin template.
- On a single kit page, the plugin appends the kit sections after the post content.
- The shortcode and block can place a kit on any page or post.

Draft, pending, private, future, and password-protected kits are shown only to users who can read them, unless a private share link is enabled and used. The public REST summary follows the same visibility rule.

## Optional settings

**Press Kits → Settings** has two options. Both are off by default.

- **Structured data and sharing tags.** Adds schema.org `MusicGroup` JSON-LD plus Open Graph and Twitter tags on public kit pages. The tags use information already shown on the kit.
- **Private share links.** Lets an unpublished kit be opened with a token URL. Anyone with the link can view that kit until the token is rotated or the setting is turned off. Share-link views are marked `noindex`.

## FAQ

**Can one site have more than one artist?**  
Yes. Each press kit is its own post.

**How do I keep a kit unpublished or private?**  
Use Draft, Pending, Private, or a password in the publish box. Visitors who cannot read the kit will not see it through the single page, shortcode, block, or public REST summary.

**Does the photo pack work without Zip?**  
No. Photo pack downloads need the PHP Zip extension.

## PHP

This plugin requires PHP 7.4 or later, matching WordPress. Run a PHP build that currently receives security fixes from PHP.net or from your Linux distribution. Some distributions backport security patches onto older PHP streams and keep the original version number, so check the package version from your vendor rather than treating an older `php -v` string as unpatched. Updating this plugin does not patch PHP itself.

## Tools

`tools/venue_scorer/` is an optional Python script. It reads a published kit from the REST summary, scores venues, and can post outreach entries back to WordPress when given an application password. It is not required to use the plugin. See `tools/venue_scorer/README.md`.

## Changelog

### 1.2.0

- Add a print / save-as-PDF one-sheet view.
- Add photo credits and a downloadable press photo pack.
- Show upcoming shows alongside notable past shows.
- Add copy buttons for the three bios.
- Optional schema.org MusicGroup data and social sharing tags, off by default.
- Optional private share links for unpublished kits, off by default.

### 1.1.0

- Tested with WordPress 7.2 and PHP 7.4 through 8.6.
- Tightened access checks so unpublished, private, and password-protected kits are not exposed through the shortcode, block, or public REST summary.
- Restricted automatic embeds to supported music and video hosts.
- Validated media-library attachments when saving and rendering kits.
- Completed uninstall cleanup for remaining plugin meta keys.
- Removed tracked `.DS_Store` files.

### 1.0.0

- Initial release.
