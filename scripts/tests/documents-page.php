<?php
/** Read-only checks for the three editable documentation pages on Local. */
if ( get_option( 'home' ) !== 'http://construction.local' ) {
	WP_CLI::error( 'Run only on construction.local.' );
}

$ids       = (array) get_option( 'construction_documents_page_ids', array() );
$homes     = construction_get_audience_page_ids()['homebuilders'];
$estimates = construction_get_estimate_page_ids();
$check     = static function ( bool $ok, string $reason ) {
	if ( ! $ok ) {
		WP_CLI::error( $reason );
	}
};
$flatten   = static function ( array $blocks ) use ( &$flatten ): array {
	$result = array();
	foreach ( $blocks as $block ) {
		if ( $block['blockName'] ) {
			$result[] = $block;
			$result   = array_merge( $result, $flatten( $block['innerBlocks'] ) );
		}
	}
	return $result;
};

foreach ( array( 'lv', 'en', 'ru' ) as $lang ) {
	$id = (int) ( $ids[ $lang ] ?? 0 );
	$check( $id && 'publish' === get_post_status( $id ) && pll_get_post_language( $id ) === $lang, "Missing published $lang page." );
	$check( pll_get_post_translations( $id ) == $ids, "Incomplete $lang translation links." );
	$blocks  = $flatten( parse_blocks( get_post_field( 'post_content', $id ) ) );
	$counts  = array_count_values( array_column( $blocks, 'blockName' ) );
	$allowed = array( 'core/group', 'core/cover', 'core/heading', 'core/paragraph', 'core/icon', 'core/buttons', 'core/button' );
	$check( ! array_diff( array_keys( $counts ), $allowed ), "$lang must use only editable core blocks." );
	$check( 1 === ( $counts['core/cover'] ?? 0 ) && 2 === ( $counts['core/button'] ?? 0 ), "Check $lang cover and actions." );
	$levels = array();
	$grids  = array();
	$icons  = array();
	$splits = array();
	foreach ( $blocks as $block ) {
		$attrs   = $block['attrs'];
		$classes = explode( ' ', $attrs['className'] ?? '' );
		if ( in_array( 'construction-documents-page__split', $classes, true ) ) {
			$splits[] = in_array( 'construction-documents-page__split--reverse', $classes, true );
			$check( 'ink' === ( $attrs['backgroundColor'] ?? '' ) && 'mist' === ( $block['innerBlocks'][1]['attrs']['backgroundColor'] ?? '' ), "Check $lang section colors." );
		}
		if ( 'core/cover' === $block['blockName'] ) {
			$photo = (int) ( $attrs['id'] ?? 0 );
			$check( $photo && is_file( get_attached_file( $photo ) ) && ! empty( $attrs['alt'] ), "Missing $lang cover photo or description." );
		} elseif ( 'core/heading' === $block['blockName'] ) {
			$levels[] = $attrs['level'] ?? 2;
		} elseif ( 'construction-documents-page__services' === ( $attrs['className'] ?? '' ) ) {
			$columns = 'lv' === $lang ? 1 : 2;
			$check( 'grid' === ( $attrs['layout']['type'] ?? '' ) && $columns === ( $attrs['layout']['columnCount'] ?? 0 ) && ( 1 === $columns || ! empty( $attrs['layout']['minimumColumnWidth'] ) ), "Check $lang responsive grid." );
			$grids[] = count( $block['innerBlocks'] );
			foreach ( $block['innerBlocks'] as $service ) {
				$parts = $service['innerBlocks'];
				$check( array( 'core/icon', 'core/group' ) === array_column( $parts, 'blockName' ), "Missing $lang service icon or copy." );
				$check( array( 'core/heading', 'core/paragraph' ) === array_column( $parts[1]['innerBlocks'], 'blockName' ), "Check $lang service heading and text." );
				$check( str_contains( render_block( $parts[0] ), '<svg' ), "Unregistered $lang icon." );
				$icons[] = $parts[0]['attrs']['icon'];
			}
		} elseif ( 'core/button' === $block['blockName'] ) {
			$check( str_contains( $attrs['className'] ?? '', 'construction-request--documents' ), "Missing $lang request type." );
			$check( str_contains( $block['innerHTML'], construction_contacts_url_for_lang( $lang ) ), "Wrong $lang contact fallback." );
		}
	}
	$check( ( 'lv' === $lang ? array( false, true ) : array() ) === $splits, "Check $lang split layout and heading order." );
	if ( 'lv' === $lang ) {
		$children = array_column( $blocks[0]['innerBlocks'], 'blockName' );
		$check( array( 'core/cover', 'core/group', 'core/group', 'core/buttons' ) === $children, 'Place the Latvian contact button below both sections.' );
	}
	$check( array( 6, 4 ) === $grids && array( 1 => 1, 2 => 2, 3 => 10 ) === array_count_values( $levels ), "Check $lang sections and services." );
	$check( 10 === ( $counts['core/icon'] ?? 0 ), "Expected 10 editable $lang markers." );
	if ( 'lv' === $lang ) {
		$check( array_fill( 0, 10, 'oaks-build/dot' ) === $icons, 'Expected one dot per Latvian service.' );
	} else {
		$check( 10 === count( array_unique( $icons ) ), "Expected 10 distinct $lang icons." );
	}
	$check( '' !== construction_request_text( $lang, 'placeholder_documents' ), "Missing $lang message hint." );
	$menu = wp_get_nav_menu_items( 'Primary ' . strtoupper( $lang ) );
	$links = array_map( 'intval', wp_list_pluck( $menu, 'object_id' ) );
	$positions = array_keys( $links, $id, true );
	$check( count( $positions ) === 1 && array_slice( $links, $positions[0] - 1, 3 ) === array( $homes[ $lang ], $id, $estimates[ $lang ] ), "Wrong $lang menu order." );
}
WP_CLI::success( 'Documentation pages, editable grids and icons, navigation, translations, images and request buttons verified.' );
