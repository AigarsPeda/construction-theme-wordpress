<?php
/**
 * Keep environment-specific settings when a database is copied between Local
 * and production: mail delivery (FluentSMTP or WP Mail SMTP) and Google Site Kit
 * credentials. Production must keep its Gmail connection; Local must never
 * receive it.
 *
 *   wp --skip-plugins --skip-themes eval-file environment-settings.php save <file.json>
 *   wp --skip-plugins --skip-themes eval-file environment-settings.php restore <file.json>
 *
 * `save` runs on the database that is about to be replaced. `restore` runs on
 * it after the import: matching rows that arrived with the import are deleted,
 * then the saved rows are written back unchanged (raw serialized values).
 * The "export" action streams a droplet dump without these credentials or mail logs.
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

global $wpdb;

$option_prefixes = array( 'wp_mail_smtp', 'wpmailsmtp', 'googlesitekit', 'fluentmail-', '_fluentmail_', '_fluent_smtp_', '_fluentsmtp_', '_fsmtp_' );
$meta_contains   = array( 'googlesitekit', 'mail_smtp', 'fluentmail', 'fluentsmtp', 'fluent_smtp' );
$mail_plugins    = array( 'fluent-smtp/fluent-smtp.php', 'wp-mail-smtp/wp_mail_smtp.php' );
$mail_hooks      = array_flip( array( 'fluentmail_do_daily_scheduled_tasks', 'fluentsmtp_renew_gmail_token', 'fluentsmtp_renew_outlook_token' ) );

$action = (string) ( $args[0] ?? '' );
$file   = (string) ( $args[1] ?? '' );
if ( 'export' !== $action && ( ! in_array( $action, array( 'save', 'restore' ), true ) || $file === '' ) ) {
	WP_CLI::error( 'Usage: environment-settings.php export | save|restore <file.json>' );
}

$option_where = implode(
	' OR ',
	array_map(
		static function ( string $prefix ) use ( $wpdb ): string {
			return $wpdb->prepare( 'option_name LIKE %s', $wpdb->esc_like( $prefix ) . '%' );
		},
		$option_prefixes
	)
);
$meta_where   = implode(
	' OR ',
	array_map(
		static function ( string $needle ) use ( $wpdb ): string {
			return $wpdb->prepare( 'meta_key LIKE %s', '%' . $wpdb->esc_like( $needle ) . '%' );
		},
		$meta_contains
	)
);

if ( 'export' === $action ) {
	// Filter on the source server, before any SQL reaches the local machine.
	$exclude = array( $wpdb->options, $wpdb->usermeta );
	foreach ( array( 'wpmailsmtp_', 'fsmpt_' ) as $prefix ) {
		$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . $prefix ) . '%' ) );
		if ( $wpdb->last_error ) {
			WP_CLI::error( 'Cannot identify mail log tables.' );
		}
		$exclude = array_merge( $exclude, $tables );
	}
	$dump = static function ( array $flags ) {
		$flags['add-drop-table'] = true;
		$flags['quiet']          = true;
		$result = WP_CLI::launch_self( 'db export', array( '-' ), $flags, true, true );
		if ( ! str_contains( $result->stdout, 'CREATE TABLE' ) ) {
			WP_CLI::error( 'Incomplete database export.' );
		}
		fwrite( STDOUT, $result->stdout );
	};
	$dump( array( 'exclude_tables' => implode( ',', $exclude ) ) );
	foreach ( array( $wpdb->options => $option_where, $wpdb->usermeta => $meta_where ) as $table => $where ) {
		$condition = $wpdb->remove_placeholder_escape( $where );
		$dump( array( 'tables' => $table, 'where' => "NOT ($condition)" ) );
	}
	return;
}

if ( 'save' === $action ) {
	// Several refreshes can be scheduled. The earliest may run before the token needs renewal.
	$events = array();
	foreach ( _get_cron_array() as $timestamp => $hooks ) {
		$mail = array_intersect_key( $hooks, $mail_hooks );
		if ( $mail ) {
			$events[ $timestamp ] = $mail;
		}
	}
	$data = array(
		'mailers'  => array_values( array_intersect( get_option( 'active_plugins', array() ), $mail_plugins ) ),
		'events'   => $events,
		'options'  => $wpdb->get_results( "SELECT option_name, option_value, autoload FROM {$wpdb->options} WHERE {$option_where}", ARRAY_A ),
		'usermeta' => $wpdb->get_results( "SELECT u.user_login, m.meta_key, m.meta_value FROM {$wpdb->usermeta} m JOIN {$wpdb->users} u ON u.ID = m.user_id WHERE {$meta_where}", ARRAY_A ),
	);
	if ( false === file_put_contents( $file, wp_json_encode( $data ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		WP_CLI::error( "Could not write $file" );
	}
	WP_CLI::success( sprintf( 'Saved %d environment options and %d user settings.', count( $data['options'] ), count( $data['usermeta'] ) ) );
	return;
}

$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
if ( ! is_array( $data ) || ! isset( $data['options'], $data['usermeta'], $data['mailers'], $data['events'] ) ) {
	WP_CLI::error( "Unreadable environment file: $file" );
}

// Drop what came with the imported database, then put this environment's rows back.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE {$option_where}" );
foreach ( $data['options'] as $row ) {
	if ( false === $wpdb->insert( $wpdb->options, $row ) ) {
		WP_CLI::error( 'Could not restore an environment option.' );
	}
}

$wpdb->query( "DELETE m FROM {$wpdb->usermeta} m WHERE {$meta_where}" );
$restored = 0;
foreach ( $data['usermeta'] as $row ) {
	$user = get_user_by( 'login', $row['user_login'] );
	if ( ! $user ) {
		WP_CLI::warning( "User {$row['user_login']} no longer exists; skipped {$row['meta_key']}." );
		continue;
	}
	$wpdb->insert(
		$wpdb->usermeta,
		array(
			'user_id'    => $user->ID,
			'meta_key'   => $row['meta_key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value' => $row['meta_value'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	++$restored;
}

wp_cache_flush();
// The imported plugin list and cron queue belong to the source site.
$other_plugins = array_diff( get_option( 'active_plugins', array() ), $mail_plugins );
update_option( 'active_plugins', array_merge( $data['mailers'], $other_plugins ) );
// Restore only the destination's mail events, preserving other jobs at the same time.
$imported = _get_cron_array();
$cron     = array();
foreach ( $imported as $timestamp => $hooks ) {
	$other = array_diff_key( $hooks, $mail_hooks );
	if ( $other ) {
		$cron[ $timestamp ] = $other;
	}
}
foreach ( $data['events'] as $timestamp => $hooks ) {
	$cron[ $timestamp ] = ( $cron[ $timestamp ] ?? array() ) + array_intersect_key( $hooks, $mail_hooks );
}
ksort( $cron, SORT_NUMERIC );
if ( $cron !== $imported && ! _set_cron_array( $cron ) ) {
	WP_CLI::error( 'Could not restore the mail schedule.' );
}
WP_CLI::success( sprintf( 'Restored %d environment options and %d user settings.', count( $data['options'] ), $restored ) );
