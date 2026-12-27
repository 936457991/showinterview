<?php
// wp eval-file tools/litespeed-trial.php [check|guest-off|guest-optm-off|narrow-purge|restore]
if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

// Exercise the real plugin save path on an isolated copy, never on front-end requests.
if ( ! in_array( wp_get_environment_type(), array( 'local', 'staging' ), true )
	|| 'interviewshow' !== get_template() || is_multisite()
	|| ! class_exists( 'LiteSpeed\Conf' ) || false === has_action( 'litespeed_save_conf' ) ) {
	throw new RuntimeException( 'Requires an isolated Interview Show site with LiteSpeed Cache active.' );
}

$mode = $args[0] ?? 'check';
$trials = array(
	'guest-off'      => 'guest',
	'guest-optm-off' => 'guest_optm',
	'narrow-purge'   => 'purge-post_p',
);
$backup = 'interviewshow_litespeed_trial';
$saved = get_option( $backup, false );
$conf = LiteSpeed\Conf::cls();
$read = static function ( $key ) use ( $conf ) {
	$stored = get_option( LiteSpeed\Conf::name( $key ), null );
	if ( ! in_array( $stored, array( '1', '0', '', true, false, 1, 0 ), true )
		|| (bool) $stored !== (bool) $conf->conf( $key, true )
		|| (bool) $stored !== (bool) $conf->conf( $key ) ) {
		throw new RuntimeException( 'Missing or overridden option: ' . $key );
	}
	return (bool) $stored;
};

if ( 'check' === $mode ) {
	foreach ( array_merge( array( 'cache' ), array_values( $trials ) ) as $key ) {
		printf( "%s=%d\n", $key, $read( $key ) );
	}
	printf( "trial=%s\n", $saved ?: 'none' );
	return;
}

if ( 'restore' === $mode ) {
	if ( ! isset( $trials[ $saved ] ) ) {
		throw new RuntimeException( 'No trial to restore.' );
	}
	$key = $trials[ $saved ];
	$target = true; // Trials only start on an enabled setting.
} else {
	if ( ! isset( $trials[ $mode ] ) || false !== $saved || ! $read( 'cache' ) ) {
		throw new RuntimeException( 'Check the mode and page cache. Restore any previous trial first.' );
	}
	$key = $trials[ $mode ];
	if ( ! $read( $key ) || ( 'guest-optm-off' === $mode && ! $read( 'guest' ) ) ) {
		throw new RuntimeException( 'Already inactive: ' . $key );
	}
	if ( 'narrow-purge' === $mode ) {
		// Keep the front page, posts index, recent-post widgets and terms fresh.
		foreach ( array( 'all' => false, 'f' => true, 'h' => true, 'pwrp' => true, 't' => true ) as $rule => $expected ) {
			if ( $read( 'purge-post_' . $rule ) !== $expected ) {
				throw new RuntimeException( 'Review related purge rule: ' . $rule );
			}
		}
	}
	if ( ! add_option( $backup, $mode, '', false ) ) {
		throw new RuntimeException( 'Could not save the trial state.' );
	}
	$target = false;
}

if ( $read( $key ) !== $target ) {
	// The plugin also needs to regenerate its runtime files and rewrite rules.
	do_action( 'litespeed_save_conf', array( $key => $target ) );
}
if ( $read( $key ) !== $target ) {
	throw new RuntimeException( 'Save failed. Check the plugin and run restore.' );
}
if ( 'restore' === $mode && ! delete_option( $backup ) ) {
	throw new RuntimeException( 'Setting restored but trial state could not be cleared.' );
}
printf( "%s=%d. Run check again in a new process.\n", $key, $target );
