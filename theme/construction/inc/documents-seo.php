<?php
/**
 * Search metadata derived from the documentation page's rendered blocks.
 *
 * @package Construction
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Keep the same translations in scope after any permalink edits. */
function construction_is_documents_page(): bool {
	return is_page() && in_array(
		get_queried_object_id(),
		array_map( 'intval', (array) get_option( 'construction_documents_page_ids', array() ) ),
		true
	);
}

/**
 * Mirror the service groups in their current language and order. The block
 * template renders before wp_head, so hidden or removed blocks are absent.
 */
function construction_documents_catalog( DOMXPath $xpath ): array {
	$sections = array();
	foreach ( $xpath->query( '//*[contains(concat(" ", normalize-space(@class), " "), " construction-audience-page__section-inner ")]' ) as $section ) {
		$title  = trim( $xpath->evaluate( 'string(./h2[1])', $section ) );
		$offers = array();
		$items  = $xpath->query( './/*[contains(concat(" ", normalize-space(@class), " "), " construction-documents-page__service ")]', $section );
		foreach ( $items as $item ) {
			$name = trim( $xpath->evaluate( 'string(.//h3[1])', $item ) );
			if ( '' === $name ) {
				continue;
			}
			$offers[] = array(
				'@type'       => 'Offer',
				'itemOffered' => array_filter(
					array(
						'@type'       => 'Service',
						'name'        => $name,
						'description' => trim( $xpath->evaluate( 'string(.//p[1])', $item ) ),
					)
				),
			);
		}
		if ( '' !== $title && $offers ) {
			$sections[] = array(
				'@type'           => 'OfferCatalog',
				'name'            => $title,
				'itemListElement' => $offers,
			);
		}
	}
	return $sections;
}

/** Reuse the exact responsive sources and localized alt text of the Cover block. */
function construction_documents_cover_metadata( DOMElement $cover ): void {
	$src    = $cover->getAttribute( 'src' );
	$srcset = $cover->getAttribute( 'srcset' );
	$sizes  = $cover->getAttribute( 'sizes' );
	$alt    = trim( $cover->getAttribute( 'alt' ) );
	if ( $srcset && $sizes && 'high' === $cover->getAttribute( 'fetchpriority' ) ) {
		add_filter( 'wp_preload_resources', static function ( array $resources ) use ( $srcset, $sizes ): array {
			$resources[] = array(
				'as'            => 'image',
				'imagesrcset'   => $srcset,
				'imagesizes'    => $sizes,
				'fetchpriority' => 'high',
			);
			return $resources;
		} );
	}

	if ( ! $alt || ! $src ) {
		return;
	}

	// A separate social image chosen in Rank Math must keep its own description.
	add_filter( 'rank_math/opengraph/facebook/image_array', static function ( $image ) use ( $src, $srcset, $alt ) {
		$url = is_array( $image ) ? ( $image['url'] ?? '' ) : '';
		if ( $url && ( $src === $url || str_contains( $srcset, $url . ' ' ) ) ) {
			$image['alt'] = $alt;
		}
		return $image;
	} );
	add_filter( 'rank_math/json_ld', static function ( array $data ) use ( $src, $alt ): array {
		foreach ( $data as $key => $entity ) {
			if ( 'ImageObject' === ( $entity['@type'] ?? '' ) && $src === ( $entity['url'] ?? '' ) ) {
				$data[ $key ]['caption'] = $alt;
			}
		}
		return $data;
	}, 100 );
}

/** Enrich the existing Rank Math graph without rewriting any page HTML. */
function construction_documents_seo( string $html ): string {
	if ( ! str_contains( $html, 'construction-documents-page' ) || ! construction_is_documents_page() || ! class_exists( 'DOMDocument' ) ) {
		return $html;
	}

	$doc = new DOMDocument();
	if ( ! $doc->loadHTML( '<meta charset="utf-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING ) ) {
		return $html;
	}
	$xpath = new DOMXPath( $doc );
	$cover = $xpath->query( '//img[contains(@class, "wp-block-cover__image-background")]' )->item( 0 );
	if ( $cover ) {
		construction_documents_cover_metadata( $cover );
	}

	$title    = trim( $xpath->evaluate( 'string(//h1[1])' ) );
	$sections = construction_documents_catalog( $xpath );
	add_filter( 'rank_math/json_ld', static function ( array $data ) use ( $title, $sections ): array {
		if ( ! isset( $data['construction_service'] ) || '' === $title ) {
			return $data;
		}
		$service                = &$data['construction_service'];
		$service['name']        = $title;
		$service['serviceType'] = $title;
		$service['description'] = wp_specialchars_decode( \RankMath\Paper\Paper::get()->get_description(), ENT_QUOTES );
		if ( $sections ) {
			$service['hasOfferCatalog'] = array(
				'@type'           => 'OfferCatalog',
				'name'            => $title,
				'itemListElement' => $sections,
			);
		}

		foreach ( $data as $key => $entity ) {
			if ( 'WebPage' !== ( $entity['@type'] ?? '' ) ) {
				continue;
			}
			if ( ! empty( $entity['primaryImageOfPage'] ) ) {
				$service['image'] = $entity['primaryImageOfPage'];
			}
			$data[ $key ]['breadcrumb'] ??= array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array(
					array(
						'@type'    => 'ListItem',
						'position' => 1,
						'name'     => construction_seo_brand(),
						'item'     => construction_home_url(),
					),
					array(
						'@type'    => 'ListItem',
						'position' => 2,
						'name'     => $title,
						'item'     => $service['url'],
					),
				),
			);
		}
		return $data;
	}, 100 );
	return $html;
}
add_filter( 'render_block_core/post-content', 'construction_documents_seo', 20 );
