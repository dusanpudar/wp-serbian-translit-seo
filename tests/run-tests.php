<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}
require_once __DIR__ . '/../includes/class-transliterator.php';

use CyrilLatSeo\Transliterator;

$passed = 0;
$failed = 0;

function assert_same( mixed $expected, mixed $actual, string $label ): void {
	global $passed, $failed;
	if ( $expected === $actual ) {
		++$passed;
		echo "✔ {$label}\n";
	} else {
		++$failed;
		fwrite( STDERR, "✘ {$label}\n  Expected: " . var_export( $expected, true ) . "\n  Actual:   " . var_export( $actual, true ) . "\n" );
	}
}

assert_same( 'Đorđe i Ljubica u Čačku', Transliterator::cyrillic_to_latin( 'Ђорђе и Љубица у Чачку' ), 'cyrillic_to_latin basic' );
assert_same( 'LJUBAV I NJIVA I DŽAK', Transliterator::cyrillic_to_latin( 'ЉУБАВ И ЊИВА И ЏАК' ), 'cyrillic_to_latin all-caps digraphs' );
assert_same( 'Ђорђе и Љубица у Чачку', Transliterator::latin_to_cyrillic( 'Đorđe i Ljubica u Čačku' ), 'latin_to_cyrillic basic' );
assert_same( 'ЉУБАВ И ЊИВА И ЏАК', Transliterator::latin_to_cyrillic( 'LJUBAV I NJIVA I DŽAK' ), 'latin_to_cyrillic all-caps digraphs' );
assert_same( 'djordje-i-cacak-2026', Transliterator::to_seo_slug( 'Ђорђе и Чачак 2026!' ), 'to_seo_slug with dj' );
assert_same( 'dorde-i-cacak', Transliterator::to_seo_slug( 'Đorđe i Čačak', false ), 'to_seo_slug with d' );
assert_same( 'djordje_i_cacak', Transliterator::to_seo_slug( 'Đorđe i Čačak', true, '_' ), 'to_seo_slug with underscore separator' );
assert_same(
	'<p class="lead">Ђорђе &amp; Марко</p><code>console.log("Đorđe")</code>',
	Transliterator::transliterate_html( '<p class="lead">Đorđe &amp; Marko</p><code>console.log("Đorđe")</code>', 'cir' ),
	'transliterate_html preserves attributes, entities, and <code>'
);
assert_same(
	'<script>if (a < b) { const x = "Ђорђе"; }</script><p data-expr="a > b">Beograd &nbsp; Niš</p>',
	Transliterator::transliterate_html( '<script>if (a < b) { const x = "Ђорђе"; }</script><p data-expr="a > b">Београд &nbsp; Ниш</p>', 'lat' ),
	'transliterate_html keeps skip-tag depth intact across `<` comparisons and quoted `>` attributes'
);
assert_same(
	'<!-- Београд --><p>Cena < 100 i Beograd</p>',
	Transliterator::transliterate_html( '<!-- Београд --><p>Цена < 100 и Београд</p>', 'lat' ),
	'transliterate_html preserves HTML comments and transliterates text containing `<` comparison'
);
assert_same(
	'<p>Beograd ' . "\xFF" . '</p>',
	Transliterator::transliterate_html( '<p>Београд ' . "\xFF" . '</p>', 'lat' ),
	'transliterate_html preserves tags and valid text on malformed UTF-8'
);
assert_same( 'cyr', Transliterator::detect_script( 'Београд' ), 'detect_script cyr' );
assert_same( 'lat', Transliterator::detect_script( 'Beograd' ), 'detect_script lat' );
assert_same( 'mixed', Transliterator::detect_script( 'Београд / Belgrade' ), 'detect_script mixed' );

echo "\nResults: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
