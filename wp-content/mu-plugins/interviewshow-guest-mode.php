<?php
/**
 * Plugin Name: Interview Show — one-time LiteSpeed guest-mode migration
 * Description: Disable guest navigation once, leaving the normal cache and future administrator choices intact.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_loaded', static function () {
    $marker = 'interviewshow_guest_off_v1';
    if ( get_option( $marker ) || wp_doing_cron() || wp_installing() || is_multisite()
        || 'production' !== wp_get_environment_type() || 'interviewshow' !== get_template()
        || ! in_array( wp_parse_url( get_option( 'home' ), PHP_URL_HOST ), [ 'interviewshow.com', 'www.interviewshow.com' ], true )
        || ! class_exists( 'LiteSpeed\Conf' ) || false === has_action( 'litespeed_save_conf' )
        || false === has_action( 'litespeed_purge_all' ) ) {
        return;
    }

    $config = LiteSpeed\Conf::cls();
    $guest  = $config->conf( 'guest', true );
    if ( null === $guest || (bool) $guest !== (bool) $config->conf( 'guest' )
        || ! add_option( $marker, 'running', '', true ) ) {
        return;
    }

    try {
        // Use LiteSpeed's settings API to regenerate guest files and rewrite rules.
        if ( $guest ) {
            do_action( 'litespeed_save_conf', [ 'guest' => false ] );
        }
        if ( $config->conf( 'guest' ) || $config->conf( 'guest', true )
            || get_option( LiteSpeed\Conf::name( 'guest' ) ) ) {
            throw new RuntimeException( 'Guest Mode is still active.' );
        }
        // Existing HTML can still contain the guest.vary.php reload script.
        do_action( 'litespeed_purge_all' );
        update_option( $marker, 'done' );
    } catch ( Throwable $error ) {
        // Never loop on a configuration error on a public site.
        update_option( $marker, 'failed' );
        error_log( 'Interview Show: check LiteSpeed Guest Mode and refresh the page cache.' );
    }
}, 100 );
