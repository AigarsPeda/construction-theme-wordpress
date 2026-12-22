<?php
/** Check the public HTML emitted by WordPress, Polylang and Rank Math on Local. */
if ( 'local' !== wp_get_environment_type() || 'http://construction.local' !== get_option( 'home' ) ) {
	WP_CLI::error( 'Run only on construction.local.' );
}

$check = static function ( bool $ok, string $reason ) {
	if ( ! $ok ) {
		WP_CLI::error( $reason );
	}
};
$fetch = static function ( string $url ) use ( $check ): string {
	$check( str_starts_with( $url, 'http://construction.local/' ), "Unexpected URL $url" );
	$response = wp_remote_get( $url, array( 'redirection' => 0 ) );
	$check( 200 === wp_remote_retrieve_response_code( $response ), "Could not read $url" );
	return wp_remote_retrieve_body( $response );
};

$ids     = get_option( 'construction_documents_page_ids' );
$urls    = array_map( 'get_permalink', $ids );
$sitemap = $fetch( home_url( '/page-sitemap.xml' ) );
foreach ( array( 'lv', 'en', 'ru' ) as $lang ) {
	$url = $urls[ $lang ];
	$doc = new DOMDocument();
	$doc->loadHTML( '<meta charset="utf-8">' . $fetch( $url ), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	$xpath = new DOMXPath( $doc );
	$one   = static function ( string $query ) use ( $xpath, $lang, $check ): string {
		$nodes = $xpath->query( $query );
		$check( 1 === $nodes->length, "$lang expected one match for $query" );
		return trim( $nodes->item( 0 )->textContent );
	};

	$check( str_contains( $sitemap, "<loc>$url</loc>" ), "Missing $lang sitemap entry." );
	$check( $url === $one( '//link[@rel="canonical"]/@href' ), "Wrong $lang canonical." );
	$check( ! str_contains( $one( '//meta[@name="robots"]/@content' ), 'noindex' ), "Unexpected noindex for $lang." );
	foreach ( $urls + array( 'x-default' => $urls['lv'] ) as $code => $href ) {
		$check( $href === $one( "//link[@hreflang='$code']/@href" ), "Wrong $lang alternate for $code." );
	}

	$graph = json_decode( $one( '//script[@type="application/ld+json"]' ), true, 512, JSON_THROW_ON_ERROR )['@graph'];
	$types = array_column( $graph, null, '@type' );
	$page  = $types['WebPage'];
	$offer = $types['Service'];
	$check( $page['mainEntity']['@id'] === $offer['@id'] && $offer['url'] === $url, "Broken $lang service reference." );
	$check( $offer['name'] === $one( '//main//h1' ) && $page['name'] === $one( '//title' ), "Wrong $lang titles." );
	$check( $offer['description'] === $one( '//meta[@name="description"]/@content' ), "Wrong $lang description." );
	$trail = $page['breadcrumb']['itemListElement'];
	$check( array_column( $trail, 'item' ) === array( construction_front_url_for_lang( $lang ), $url ), "Wrong $lang navigation trail." );

	$sections = $offer['hasOfferCatalog']['itemListElement'];
	$check( 2 === count( $sections ), "Missing $lang sections." );
	$index = 0;
	foreach ( $sections as $offset => $section ) {
		$check( $section['name'] === $one( '(//main//h2)[' . ( $offset + 1 ) . ']' ), "Wrong $lang section title." );
		foreach ( $section['itemListElement'] as $entry ) {
			++$index;
			$item = $entry['itemOffered'];
			$check( $item['name'] === $one( "(//main//h3)[$index]" ), "Wrong $lang service $index." );
			$check( $item['description'] === $one( "(//main//h3)[$index]/following-sibling::p[1]" ), "Wrong $lang service description $index." );
		}
	}
	$check( 10 === $index, "Incomplete $lang service catalog." );

	$cover = '//main//img[contains(@class, "wp-block-cover__image-background")]';
	$alt   = $one( "$cover/@alt" );
	$check( $alt === $types['ImageObject']['caption'] && $alt === $one( '//meta[@property="og:image:alt"]/@content' ), "Wrong $lang image language." );
	$check( $one( "$cover/@srcset" ) === $one( '//link[@rel="preload" and @as="image"]/@imagesrcset' ), "Mismatched $lang cover preload." );
	$check( 2 === $xpath->query( '//*[@data-nosnippet]' )->length && ! $xpath->query( '//main//*[@data-nosnippet]' )->length, "Check $lang snippet exclusions." );
}
WP_CLI::success( 'LV, EN and RU snippets, schema, translated images, navigation, canonical URLs and sitemap verified.' );
