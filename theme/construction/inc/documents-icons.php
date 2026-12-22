<?php
/**
 * Service markers for the WordPress Icon block.
 *
 * @package Construction
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function construction_register_document_icons(): void {
	if ( ! function_exists( 'wp_register_icon_collection' ) || ! function_exists( 'wp_register_icon' ) ) {
		return;
	}

	wp_register_icon_collection( 'oaks-build', array( 'label' => 'OAKS Build' ) );
	wp_register_icon(
		'oaks-build/dot',
		array(
			'label'   => 'Punkts',
			'content' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4" fill="currentColor"/></svg>',
		)
	);
	$icons = array(
		'audit'        => array(
			'Dokumentu audits',
			'<path d="M16 28H5V3h14l5 5v5M18 3v6h6M10 13h7M10 18h3"/><circle cx="21" cy="21" r="6.5"/><path d="m26 26 4 4"/>',
		),
		'document'     => array(
			'Dokumentu sagatavošana',
			'<path d="M24 13V4H9v20h5M9 8H5v20h12M13 9h7M13 14h5M29 17l-3-3-11 11-1 4 4-1zM23 17l3 3"/>',
		),
		'permit'       => array(
			'Atļauja',
			'<path d="M15 27H5V4h20v10M10 10h10M10 15h6"/><circle cx="22" cy="22" r="7"/><path d="m19 22 2 2 4-4"/>',
		),
		'bis'          => array(
			'Būvniecības informācijas sistēma',
			'<rect x="3" y="5" width="26" height="18" rx="2"/><path d="M16 23v5m-6 0h12M8 16l8-6 8 6M11 14v5h10v-5"/>',
		),
		'changes'      => array(
			'Izmaiņu saskaņošana',
			'<path d="M5 13a11.5 11.5 0 0 1 21-4l1 3m0-7v7h-7M27 19A11.5 11.5 0 0 1 6 23l-1-3m0 7v-7h7m0-4 3 3 5-6"/>',
		),
		'history'      => array(
			'Vēsturiskie būvdarbi',
			'<path d="M3 15 15 4l12 11M7 12v15h7M12 27v-9h4"/><circle cx="23" cy="22" r="7"/><path d="M23 18v4l3 2"/>',
		),
		'inspections'  => array(
			'Pārbaužu saraksts',
			'<path d="M11 6H8a2 2 0 0 0-2 2v19a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-3"/><rect x="11" y="3" width="10" height="6" rx="2"/><path d="m10 15 2 2 4-4m2 3h4m-12 6 2 2 4-4m2 3h4"/>',
		),
		'certificate'  => array(
			'Atzinums',
			'<path d="M13 26H5V4h21v10M10 10h11M10 15h5"/><circle cx="22" cy="20" r="5.5"/><path d="m19 25-1 5 4-2 4 2-1-5m-5-5 1.5 1.5 3-3"/>',
		),
		'application'  => array(
			'Iesniegums',
			'<path d="M4 13h24v15H4zM8 13V4h16v9M4 14l12 8 12-8M12 9h8"/>',
		),
		'approval'     => array(
			'Ēkas pieņemšana',
			'<path d="M3 15 16 4l13 11M7 12v16h18V12M12 19l3 3 6-7"/>',
		),
	);

	// Inherit the individual block's text color and keep the strokes hollow on any background.
	foreach ( $icons as $slug => list( $label, $drawing ) ) {
		wp_register_icon(
			'oaks-build/' . $slug,
			array(
				'label'   => $label,
				'content' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" style="fill:none" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round">' . $drawing . '</svg>',
			)
		);
	}
}
add_action( 'init', 'construction_register_document_icons' );
