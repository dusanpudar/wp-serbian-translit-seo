=== SerbTranslit SEO ===
Contributors: dusanpudar
Tags: serbian, cyrillic, latin, transliteration, seo
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.1
License: MIT
License URI: https://opensource.org/licenses/MIT

Serbian Cyrillic to Latin script switcher and automatic ASCII SEO URL slug transliteration (đ -> dj) for WordPress.

== Description ==

SerbTranslit SEO provides two essential features for Serbian-language WordPress sites:

1. **Automatic ASCII SEO Slugs:** Converts Cyrillic and Latin Serbian diacritics (`đ -> dj`, `č/ć -> c`, `ž -> z`, `š -> s`) when creating or updating posts, pages, taxonomies, and media filenames.
2. **Frontend Cyrillic <-> Latin Switcher:** Lets visitors toggle site content between Latin and Cyrillic via the `[sr_script_toggle]` shortcode or an optional floating pill, while leaving HTML attributes, entities, `<code>`, `<pre>`, `<script>`, and `<style>` blocks untouched.

== Installation ==

1. Upload the `wp-serbian-translit-seo` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Configure defaults under **Settings -> Serbian Translit**.

== Frequently Asked Questions ==

= Does it break code blocks or URLs when switching scripts? =
No. The HTML-aware transliterator skips tags, attributes, HTML entities, and protected tags (`script`, `style`, `code`, `pre`, `textarea`, `noscript`, `svg`).

= Can I clean up slugs on existing posts? =
Yes. Go to **Settings -> Serbian Translit** and click **Regenerate All Slugs**.

== Screenshots ==

1. Five-tab Settings dashboard with live PHP transliteration preview, SEO URL rules, slug scanner, and bulk tools.

== Changelog ==

= 1.0.1 =
* Renamed plugin to SerbTranslit SEO and updated Tested up to WordPress 7.2.
* Added 5-tab Settings dashboard with live PHP AJAX preview, slug scanner, JSON export/import, and hardened upload validation.

= 1.0.0 =
* Initial release with SEO slug transliteration, frontend script toggle, shortcode, and WP Admin bulk slug tool.
