<?php
/** Plugin Name: Interview Show – Splunk English copy correction */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_loaded', static function () {
    $job = 'interviewshow_splunk_copy_1435';
    if ( get_option( $job ) || get_option( 'home' ) !== 'https://interviewshow.com' ) return;
    if ( ! wp_next_scheduled( $job ) ) wp_schedule_single_event( time(), $job );
} );

add_action( 'interviewshow_splunk_copy_1435', static function () {
    $job = 'interviewshow_splunk_copy_1435';
    if ( ! wp_doing_cron() || get_option( 'home' ) !== 'https://interviewshow.com' || get_option( $job ) ) return;
    if ( ! function_exists( 'pll_get_post' ) || (int) pll_get_post( 1169, 'en' ) !== 1435 ) return;
    $post = get_post( 1435 );
    if ( ! $post || $post->post_status !== 'publish' || $post->post_modified_gmt !== '2026-12-27 18:11:42' ) return;
    $fixed = preg_replace( '~(<code>([^<>]+)</code>)\\2~', '$1', $post->post_content, -1, $matches );
    if ( 16 !== $matches || ! add_option( $job, 'working', '', false ) ) return;
    $result = wp_update_post( wp_slash( array( 'ID' => 1435, 'post_content' => $fixed ) ), true );
    if ( ! is_wp_error( $result ) && get_post_field( 'post_content', 1435, 'raw' ) === $fixed ) {
        update_option( $job, 'done', false );
        do_action( 'litespeed_purge_post', 1435 );
    } else {
        update_option( $job, 'check', false );
    }
} );
