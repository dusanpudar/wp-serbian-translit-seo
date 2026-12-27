=== CyrilLat SEO ===
Contributors: dusanpudar
Tags: serbian, cyrillic, latin, transliteration, seo
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Serbian Cyrillic to Latin script switcher and automatic ASCII SEO URL slug transliteration (đ -> dj) for WordPress.

== Description ==

CyrilLat SEO provides two essential features for Serbian-language WordPress sites:

1. **Automatic ASCII SEO Slugs:** Converts Cyrillic and Latin Serbian diacritics (`đ -> dj`, `č/ć -> c`, `ž -> z`, `š -> s`) when creating or updating posts, pages, taxonomies, and media filenames.
2. **Frontend Cyrillic <-> Latin Switcher:** Lets visitors toggle site content between Latin and Cyrillic via the `[cyrlat_script_toggle]` shortcode or an optional floating pill, while leaving HTML attributes, entities, `<code>`, `<pre>`, `<script>`, and `<style>` blocks untouched.

== Installation ==

1. Upload the `cyrillat-seo` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Configure defaults under **Settings -> CyrilLat SEO**.

== Frequently Asked Questions ==

= Does it break code blocks or URLs when switching scripts? =
No. The HTML-aware transliterator skips tags, attributes, HTML entities, and protected tags (`script`, `style`, `code`, `pre`, `textarea`, `noscript`, `svg`).

= Can I clean up slugs on existing posts? =
Yes. Go to **Settings -> CyrilLat SEO** and click **Regenerate All Slugs**.

== Screenshots ==

1. Transliteration & Live PHP Preview tab with instant Cyrillic <-> Latin and ASCII SEO slug testing.
2. SEO & URLs settings with Serbian digraph rules (đ -> dj / đ -> d) and one-click Bulk Slug Regenerator.
3. Frontend Cyrillic <-> Latin script switcher ([cyrlat_script_toggle] shortcode and floating Lat / Ћир pill).

== Changelog ==

= 1.0.3 =
* Replaced global `sanitize_title` filter with targeted `wp_insert_post_data` and `pre_term_slug` hooks.
* Renamed frontend localized JS object to `cyrlatToggleConfig`.

= 1.0.2 =
* Renamed plugin to CyrilLat SEO and updated Tested up to WordPress 7.2.
* Added 5-tab Settings dashboard with live PHP AJAX preview, slug scanner, JSON export/import, and hardened upload validation.

= 1.0.0 =
* Initial release with SEO slug transliteration, frontend script toggle, shortcode, and WP Admin bulk slug tool.
