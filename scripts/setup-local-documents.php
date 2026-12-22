<?php
/**
 * Seed the documentation service in Local. WordPress owns all subsequent edits.
 * Run with wp eval-file scripts/setup-local-documents.php.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}
if ( 'local' !== wp_get_environment_type() || 'http://construction.local' !== get_option( 'home' ) ) {
	WP_CLI::error( 'Run only on construction.local.' );
}
if ( ! function_exists( 'pll_save_post_translations' ) ) {
	WP_CLI::error( 'Activate Polylang before creating the pages.' );
}
if ( ! function_exists( 'wp_get_icon' ) || ! wp_get_icon( 'oaks-build/dot' ) || ! str_contains( wp_get_icon( 'oaks-build/audit' ), 'stroke="currentColor"' ) ) {
	WP_CLI::error( 'The editable OAKS Build icons require the Construction theme and WordPress 7.2 or newer.' );
}

function construction_documents_grid( array $services, array $icons, bool $split ): string {
	$layout = $split ? '{"type":"grid","columnCount":1}' : '{"type":"grid","columnCount":2,"minimumColumnWidth":"20rem"}';
	$gap    = $split ? '0.5rem' : 'var(--bn-icon-gap)';
	$items  = '';
	foreach ( $services as $index => list( $heading, $description ) ) {
		$name  = serialize_block_attributes( array( 'name' => $heading ) );
		$title = esc_html( $heading );
		$text  = esc_html( $description );
		$icon  = $split
			? '{"icon":"oaks-build/dot","textColor":"timber","style":{"dimensions":{"width":"22px"}}}'
			: '{"icon":"oaks-build/' . $icons[ $index ] . '","style":{"color":{"text":"#88623b"},"dimensions":{"width":"40px"}}}';
		$items .= <<<HTML
				<!-- wp:group {"metadata":{$name},"className":"construction-documents-page__service","style":{"spacing":{"blockGap":"{$gap}"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} -->
				<div class="wp-block-group construction-documents-page__service">
					<!-- wp:icon {$icon} /-->
					<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
					<div class="wp-block-group">
						<!-- wp:heading {"level":3} -->
						<h3 class="wp-block-heading">{$title}</h3>
						<!-- /wp:heading -->
						<!-- wp:paragraph -->
						<p>{$text}</p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
				</div>
				<!-- /wp:group -->

HTML;
	}

	return <<<HTML
			<!-- wp:group {"className":"construction-documents-page__services","style":{"spacing":{"blockGap":"var(--bn-documents-gap)"}},"layout":{$layout}} -->
			<div class="wp-block-group construction-documents-page__services">
{$items}			</div>
			<!-- /wp:group -->
HTML;
}

function construction_documents_content( array $copy, string $lang ): string {
	$title = esc_html( $copy['title'] );
	$lead  = esc_html( $copy['lead'] );
	$label = esc_html( $copy['cta'] );
	$url   = esc_url( construction_contacts_url_for_lang( $lang ) );
	$cta   = <<<HTML
	<!-- wp:buttons {"className":"construction-audience-page__actions","layout":{"type":"flex","justifyContent":"center"}} -->
	<div class="wp-block-buttons construction-audience-page__actions"><!-- wp:button {"className":"construction-request--documents"} -->
	<div class="wp-block-button construction-request--documents"><a class="wp-block-button__link wp-element-button" href="{$url}">{$label}</a></div>
	<!-- /wp:button --></div>
	<!-- /wp:buttons -->
HTML;
	$hero  = construction_service_hero_markup(
		<<<HTML
		<!-- wp:heading {"level":1,"className":"construction-estimate-page__title"} -->
		<h1 class="wp-block-heading construction-estimate-page__title">{$title}</h1>
		<!-- /wp:heading -->
		<!-- wp:paragraph {"className":"construction-estimate-page__lead"} -->
		<p class="construction-estimate-page__lead">{$lead}</p>
		<!-- /wp:paragraph -->
{$cta}
HTML,
		$copy['hero_alt'],
		'documents_hero'
	);

	$icons = array(
		array( 'audit', 'document', 'permit', 'bis', 'changes', 'history' ),
		array( 'inspections', 'certificate', 'application', 'approval' ),
	);
	$split = 'lv' === $lang;
	$body  = '';
	foreach ( $copy['sections'] as $index => $section ) {
		$heading = esc_html( $section['title'] );
		$grid    = construction_documents_grid( $section['steps'], $icons[ $index ], $split );
		$action  = array_key_last( $copy['sections'] ) === $index ? $cta : '';
		if ( $split ) {
			$classes = 'construction-audience-page__section-inner construction-documents-page__split';
			if ( 1 === $index ) {
				$classes .= ' construction-documents-page__split--reverse';
			}
			$body .= <<<HTML
	<!-- wp:group {"align":"full","className":"{$classes}","backgroundColor":"ink","textColor":"base","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull {$classes} has-base-color has-ink-background-color has-text-color has-background">
		<!-- wp:heading {"className":"construction-audience-page__section-title"} -->
		<h2 class="wp-block-heading construction-audience-page__section-title">{$heading}</h2>
		<!-- /wp:heading -->
		<!-- wp:group {"className":"construction-documents-page__panel","backgroundColor":"mist","textColor":"ink","layout":{"type":"default"}} -->
		<div class="wp-block-group construction-documents-page__panel has-ink-color has-mist-background-color has-text-color has-background">
{$grid}
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
{$action}

HTML;
			continue;
		}
		$color = 0 === $index ? 'base' : 'mist';
		$body   .= <<<HTML
	<!-- wp:group {"align":"full","className":"construction-audience-page__process","backgroundColor":"{$color}","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull construction-audience-page__process has-{$color}-background-color has-background">
		<!-- wp:group {"className":"construction-audience-page__section-inner","layout":{"type":"default"}} -->
		<div class="wp-block-group construction-audience-page__section-inner">
			<!-- wp:heading {"className":"construction-audience-page__section-title"} -->
			<h2 class="wp-block-heading construction-audience-page__section-title">{$heading}</h2>
			<!-- /wp:heading -->
{$grid}
{$action}
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

HTML;
	}

	return <<<HTML
<!-- wp:group {"align":"full","className":"construction-documents-page","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull construction-documents-page">
{$hero}
{$body}</div>
<!-- /wp:group -->
HTML;
}

$source = $args[0] ?? dirname( realpath( get_template_directory() ), 2 ) . '/content/construction-documents.json';
$pages  = json_decode( file_get_contents( $source ), true, 512, JSON_THROW_ON_ERROR );
$ids    = (array) get_option( 'construction_documents_page_ids', array() );
foreach ( $pages as $lang => $copy ) {
	$id = (int) ( $ids[ $lang ] ?? 0 );
	if ( $id ) {
		if ( 'page' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || $lang !== pll_get_post_language( $id ) ) {
			WP_CLI::error( "Check the existing $lang page before proceeding." );
		}
	} elseif ( get_page_by_path( $copy['slug'] ) ) {
		WP_CLI::error( "Page already exists at {$copy['slug']}. No content was overwritten." );
	}
}

$media = construction_import_remote_media( array( 'documents_hero' ), array( 'documents_hero' => $pages['lv']['hero_alt'] ) );
if ( is_wp_error( $media ) ) {
	WP_CLI::error( $media->get_error_message() );
}
foreach ( $pages as $lang => $copy ) {
	if ( ! empty( $ids[ $lang ] ) ) {
		continue;
	}
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $copy['slug'],
				'post_title'   => $copy['title'],
				'post_excerpt' => $copy['lead'],
				'post_content' => construction_documents_content( $copy, $lang ),
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	pll_set_post_language( $id, $lang );
	construction_service_seed_seo( $id, $copy['seo'] );
	set_post_thumbnail( $id, $media['documents_hero'] );
	$ids[ $lang ] = $id;
	update_option( 'construction_documents_page_ids', $ids );
}
pll_save_post_translations( $ids );
construction_service_add_menu_items( $ids, $pages );
WP_CLI::success( 'Local documentation pages ready ' . wp_json_encode( $ids ) );
