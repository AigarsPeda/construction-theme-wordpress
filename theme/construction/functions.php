<?php
/**
 * Construction theme functions.
 *
 * @package Construction
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CONSTRUCTION_VERSION', '0.9.57' );

require get_template_directory() . '/inc/i18n.php';
require get_template_directory() . '/inc/settings.php';
require get_template_directory() . '/inc/images.php';
require get_template_directory() . '/inc/seo.php';
require get_template_directory() . '/inc/homepage-content.php';
require get_template_directory() . '/inc/projects-content.php';
require get_template_directory() . '/inc/projects-cpt.php';
require get_template_directory() . '/inc/blocks.php';
require get_template_directory() . '/inc/documents-icons.php';
require get_template_directory() . '/inc/documents-seo.php';
require get_template_directory() . '/inc/contacts-content.php';
require get_template_directory() . '/inc/audience-pages-content.php';
require get_template_directory() . '/inc/estimate-pages-content.php';
require get_template_directory() . '/inc/request-form.php';
require get_template_directory() . '/inc/privacy.php';

/**
 * Theme setup.
 */
function construction_setup(): void {
	load_theme_textdomain( 'construction', get_template_directory() . '/languages' );

	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/main.css' );
	add_theme_support( 'post-thumbnails' );

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 219,
			'width'       => 972,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// Display sizes (avoid shipping full-resolution photos in the layout).
	add_image_size( 'construction-hero', 1400, 1050, false );
	add_image_size( 'construction-card', 768, 576, false );

	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'construction' ),
		)
	);
}
add_action( 'after_setup_theme', 'construction_setup' );

/**
 * Faster font connection; load Google Fonts CSS without blocking first paint.
 */
function construction_resource_hints( array $urls, string $relation_type ): array {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array(
			'href' => 'https://fonts.googleapis.com',
		);
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'construction_resource_hints', 10, 2 );

/**
 * Print Google Fonts stylesheet as non-render-blocking.
 *
 * @param string $html   Link tag HTML.
 * @param string $handle Style handle.
 */
function construction_async_google_fonts( string $html, string $handle ): string {
	if ( 'construction-fonts' !== $handle ) {
		return $html;
	}

	$noscript = $html;
	$html     = str_replace( "media='all'", "media='print' onload=\"this.media='all'\"", $html );
	$html     = str_replace( 'media="all"', 'media="print" onload="this.media=\'all\'"', $html );

	return $html . '<noscript>' . $noscript . '</noscript>';
}
add_filter( 'style_loader_tag', 'construction_async_google_fonts', 10, 2 );

/**
 * Enqueue front-end assets.
 */
function construction_enqueue_assets(): void {
	wp_enqueue_style(
		'construction-fonts',
		'https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&family=Source+Sans+3:ital,wght@0,400;0,500;0,600;1,400&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'construction-main',
		get_template_directory_uri() . '/assets/css/main.css',
		array(),
		CONSTRUCTION_VERSION
	);

	$slug        = is_singular( 'page' ) ? (string) get_post_field( 'post_name', get_queried_object_id() ) : '';
	$is_projects = in_array( $slug, array( 'projekti', 'projects', 'proekty' ), true );

	if ( $is_projects ) {
		wp_enqueue_style(
			'glightbox',
			'https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/css/glightbox.min.css',
			array(),
			'3.3.0'
		);
		wp_enqueue_script(
			'glightbox',
			'https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/js/glightbox.min.js',
			array(),
			'3.3.0',
			true
		);
	}

	wp_enqueue_script(
		'gsap',
		'https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js',
		array(),
		'3.12.7',
		true
	);

	$main_deps = array( 'gsap' );
	if ( $is_projects ) {
		$main_deps[] = 'glightbox';
	}

	wp_enqueue_script(
		'construction-main',
		get_template_directory_uri() . '/assets/js/main.js',
		$main_deps,
		CONSTRUCTION_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'construction_enqueue_assets' );

/**
 * Do not fall back to a page list (e.g. “Sākums”) when Primary menus are empty.
 * Home is reached via logo + site title instead.
 */
function construction_navigation_empty_fallback( $fallback ) {
	return null;
}
add_filter( 'block_core_navigation_render_fallback', 'construction_navigation_empty_fallback' );

/**
 * Register pattern category.
 */
function construction_register_pattern_categories(): void {
	register_block_pattern_category(
		'construction',
		array(
			'label' => __( 'Construction', 'construction' ),
		)
	);
}
add_action( 'init', 'construction_register_pattern_categories' );

/**
 * Seed LV/EN/RU homepages if missing (never overwrites existing DB content).
 *
 * Safe:  /wp-admin/?construction_rebuild_homes=1
 * Reset: /wp-admin/?construction_rebuild_homes=1&force=1  (destructive — theme seed replaces pages)
 */
function construction_admin_rebuild_homes(): void {
	$by_admin = is_admin()
		&& current_user_can( 'manage_options' )
		&& isset( $_GET['construction_rebuild_homes'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$key       = (string) get_option( 'construction_rebuild_key', '' );
	$by_key    = $key !== ''
		&& isset( $_GET['construction_rebuild_homes_key'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		&& hash_equals( $key, (string) wp_unslash( $_GET['construction_rebuild_homes_key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! $by_admin && ! $by_key ) {
		return;
	}

	$force  = isset( $_GET['force'] ) && (string) wp_unslash( $_GET['force'] ) === '1'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$result = construction_rebuild_polylang_homes( $force );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}

	delete_option( 'construction_rebuild_key' );
	flush_rewrite_rules( false );
	delete_option( 'construction_flush_rewrites' );

	if ( $by_admin ) {
		wp_safe_redirect( admin_url( 'edit.php?post_type=page&construction_homes_ready=1' ) );
		exit;
	}

	wp_safe_redirect( home_url( '/?construction_homes_ready=1' ) );
	exit;
}
add_action( 'admin_init', 'construction_admin_rebuild_homes' );
add_action( 'init', 'construction_admin_rebuild_homes', 5 );

/**
 * Seed LV/EN/RU Projects pages if missing (never overwrites existing DB content).
 *
 * Safe:  /wp-admin/?construction_rebuild_projects=1
 * Reset: /wp-admin/?construction_rebuild_projects=1&force=1
 */
function construction_admin_rebuild_projects(): void {
	$by_admin = is_admin()
		&& current_user_can( 'manage_options' )
		&& isset( $_GET['construction_rebuild_projects'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$key    = (string) get_option( 'construction_rebuild_projects_key', '' );
	$by_key = $key !== ''
		&& isset( $_GET['construction_rebuild_projects_key'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		&& hash_equals( $key, (string) wp_unslash( $_GET['construction_rebuild_projects_key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! $by_admin && ! $by_key ) {
		return;
	}

	$force  = isset( $_GET['force'] ) && (string) wp_unslash( $_GET['force'] ) === '1'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$result = construction_rebuild_polylang_projects( $force );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}

	delete_option( 'construction_rebuild_projects_key' );
	flush_rewrite_rules( false );
	delete_option( 'construction_flush_rewrites' );

	if ( $by_admin ) {
		wp_safe_redirect( admin_url( 'edit.php?post_type=page&construction_projects_ready=1' ) );
		exit;
	}

	wp_safe_redirect( home_url( '/?construction_projects_ready=1' ) );
	exit;
}
add_action( 'admin_init', 'construction_admin_rebuild_projects' );
add_action( 'init', 'construction_admin_rebuild_projects', 5 );

/**
 * Seed LV/EN/RU Contacts pages if missing.
 *
 * Safe:  /wp-admin/?construction_rebuild_contacts=1
 * Reset: /wp-admin/?construction_rebuild_contacts=1&force=1
 */
function construction_admin_rebuild_contacts(): void {
	$by_admin = is_admin()
		&& current_user_can( 'manage_options' )
		&& isset( $_GET['construction_rebuild_contacts'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$key    = (string) get_option( 'construction_rebuild_contacts_key', '' );
	$by_key = $key !== ''
		&& isset( $_GET['construction_rebuild_contacts_key'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		&& hash_equals( $key, (string) wp_unslash( $_GET['construction_rebuild_contacts_key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! $by_admin && ! $by_key ) {
		return;
	}

	$force  = isset( $_GET['force'] ) && (string) wp_unslash( $_GET['force'] ) === '1'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$result = construction_rebuild_polylang_contacts( $force );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}

	delete_option( 'construction_rebuild_contacts_key' );
	flush_rewrite_rules( false );
	delete_option( 'construction_flush_rewrites' );

	if ( $by_admin ) {
		wp_safe_redirect( admin_url( 'edit.php?post_type=page&construction_contacts_ready=1' ) );
		exit;
	}

	wp_safe_redirect( home_url( '/?construction_contacts_ready=1' ) );
	exit;
}
add_action( 'admin_init', 'construction_admin_rebuild_contacts' );
add_action( 'init', 'construction_admin_rebuild_contacts', 5 );

/**
 * Seed the two LV/EN/RU audience page groups if they are missing.
 *
 * Safe:  /wp-admin/?construction_rebuild_audience_pages=1
 * Reset: /wp-admin/?construction_rebuild_audience_pages=1&force=1
 */
function construction_admin_rebuild_audience_pages(): void {
	$by_admin = is_admin()
		&& current_user_can( 'manage_options' )
		&& isset( $_GET['construction_rebuild_audience_pages'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$key    = (string) get_option( 'construction_rebuild_audience_pages_key', '' );
	$by_key = $key !== ''
		&& isset( $_GET['construction_rebuild_audience_pages_key'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		&& hash_equals( $key, (string) wp_unslash( $_GET['construction_rebuild_audience_pages_key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! $by_admin && ! $by_key ) {
		return;
	}

	$force  = isset( $_GET['force'] ) && (string) wp_unslash( $_GET['force'] ) === '1'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$result = construction_rebuild_polylang_audience_pages( $force );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}

	delete_option( 'construction_rebuild_audience_pages_key' );
	flush_rewrite_rules( false );
	delete_option( 'construction_flush_rewrites' );

	if ( $by_admin ) {
		wp_safe_redirect( admin_url( 'edit.php?post_type=page&construction_audience_pages_ready=1' ) );
		exit;
	}

	wp_safe_redirect( home_url( '/?construction_audience_pages_ready=1' ) );
	exit;
}
add_action( 'admin_init', 'construction_admin_rebuild_audience_pages' );
add_action( 'init', 'construction_admin_rebuild_audience_pages', 5 );

/**
 * Seed the LV/EN/RU cost-estimating (Tāmēšana) pages if they are missing.
 *
 * Safe:  /wp-admin/?construction_rebuild_estimate_pages=1
 * Reset: /wp-admin/?construction_rebuild_estimate_pages=1&force=1
 */
function construction_admin_rebuild_estimate_pages(): void {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) || ! isset( $_GET['construction_rebuild_estimate_pages'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$force  = isset( $_GET['force'] ) && (string) wp_unslash( $_GET['force'] ) === '1'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$result = construction_rebuild_polylang_estimate_pages( $force );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}

	flush_rewrite_rules( false );
	delete_option( 'construction_flush_rewrites' );

	wp_safe_redirect( admin_url( 'edit.php?post_type=page&construction_estimate_pages_ready=1' ) );
	exit;
}
add_action( 'admin_init', 'construction_admin_rebuild_estimate_pages' );

/**
 * Import images into Media Library only.
 *
 * Admin: /wp-admin/?construction_import_media=1
 */
function construction_admin_import_media(): void {
	if ( ! is_admin() || ! current_user_can( 'manage_options' ) || ! isset( $_GET['construction_import_media'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$result = construction_import_media_library();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ) );
	}

	wp_safe_redirect( admin_url( 'upload.php?construction_media_ready=1' ) );
	exit;
}
add_action( 'admin_init', 'construction_admin_import_media' );

function construction_admin_rebuild_menus(): void {
	$by_admin = is_admin()
		&& current_user_can( 'manage_options' )
		&& isset( $_GET['construction_rebuild_menus'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$key    = (string) get_option( 'construction_rebuild_menus_key', '' );
	$by_key = $key !== ''
		&& isset( $_GET['construction_rebuild_menus_key'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		&& hash_equals( $key, (string) wp_unslash( $_GET['construction_rebuild_menus_key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! $by_admin && ! $by_key ) {
		return;
	}

	construction_rebuild_language_menus();
	delete_option( 'construction_rebuild_menus_key' );

	if ( $by_admin ) {
		wp_safe_redirect( admin_url( 'nav-menus.php?construction_menus_ready=1' ) );
		exit;
	}

	wp_safe_redirect( home_url( '/?construction_menus_ready=1' ) );
	exit;
}
add_action( 'admin_init', 'construction_admin_rebuild_menus' );
add_action( 'init', 'construction_admin_rebuild_menus', 6 );

/**
 * Notice after successful rebuild.
 */
function construction_homes_ready_notice(): void {
	if (
		! isset( $_GET['construction_homes_ready'] )
		&& ! isset( $_GET['construction_menus_ready'] )
		&& ! isset( $_GET['construction_projects_ready'] )
		&& ! isset( $_GET['construction_audience_pages_ready'] )
		&& ! isset( $_GET['construction_estimate_pages_ready'] )
		&& ! isset( $_GET['construction_media_ready'] )
	) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	echo '<div class="notice notice-success is-dismissible"><p>';
	if ( isset( $_GET['construction_media_ready'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo esc_html__( 'Images imported into the Media Library (wp-content/uploads).', 'construction' );
	} elseif ( isset( $_GET['construction_projects_ready'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo esc_html__( 'Projects pages ready: Projekti (LV), Projects (EN), Проекты (RU).', 'construction' );
	} elseif ( isset( $_GET['construction_audience_pages_ready'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo esc_html__( 'Audience pages ready in Latvian, English, and Russian.', 'construction' );
	} elseif ( isset( $_GET['construction_estimate_pages_ready'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo esc_html__( 'Cost-estimating pages ready: Tāmēšana (LV), Cost estimating (EN), Составление смет (RU).', 'construction' );
	} elseif ( isset( $_GET['construction_menus_ready'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo esc_html__( 'Menus ready: Primary LV / EN / RU. Edit them under Appearance → Menus.', 'construction' );
	} else {
		echo esc_html__( 'Homepages rebuilt: Sākums (LV), Home (EN), Главная (RU). Open each page — text matches that language. Use LV/EN/RU on the site to switch.', 'construction' );
	}
	echo '</p></div>';
}
add_action( 'admin_notices', 'construction_homes_ready_notice' );

/**
 * Mark html lang attribute for current language.
 *
 * @param string $output language_attributes output.
 */
function construction_language_attributes( string $output ): string {
	$lang = construction_current_lang();
	$map  = array(
		'lv' => 'lv',
		'en' => 'en',
		'ru' => 'ru',
	);

	if ( preg_match( '/lang="[^"]*"/', $output ) ) {
		return (string) preg_replace( '/lang="[^"]*"/', 'lang="' . esc_attr( $map[ $lang ] ) . '"', $output );
	}

	return $output . ' lang="' . esc_attr( $map[ $lang ] ) . '"';
}
add_filter( 'language_attributes', 'construction_language_attributes' );

/**
 * One-time permalink flush.
 */
function construction_maybe_flush_rewrites(): void {
	if ( ! get_option( 'construction_flush_rewrites' ) ) {
		return;
	}

	flush_rewrite_rules( false );
	delete_option( 'construction_flush_rewrites' );
}
add_action( 'init', 'construction_maybe_flush_rewrites', 99 );
