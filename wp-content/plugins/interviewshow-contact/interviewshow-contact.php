<?php
/**
 * Plugin Name: Interview Show · 联系页试点
 * Description: 仅在 /contactus/ 启用浅色导航和联系页排版。停用即回退。
 * Version: 1.0.0
 * Requires PHP: 8.0
 */

namespace InterviewShow\Contact;

defined( 'ABSPATH' ) || exit;

function purge_contact() {
	do_action( 'litespeed_purge_url', home_url( '/contactus/' ) );
}

register_activation_hook( __FILE__, __NAMESPACE__ . '\\purge_contact' );
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\purge_contact' );

function load_contact() {
	// The redesigned theme owns this page. Keep the pilot for earlier releases.
	if ( wp_style_is( 'interviewshow-contact', 'enqueued' ) ) {
		return;
	}
	if ( 'interviewshow' !== get_template() || ! is_page() || is_front_page() || is_preview()
		|| is_feed() || is_embed() || is_admin() || wp_is_json_request() || is_customize_preview()
		|| ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
		return;
	}

	// Permalink Manager maps a Chinese post_name to the English public URL.
	$id = get_queried_object_id();
	if ( ! $id || post_password_required( $id )
		|| untrailingslashit( get_permalink( $id ) ) !== untrailingslashit( home_url( '/contactus/' ) ) ) {
		return;
	}

	// InstantClick replaces only the body. Keep the original theme if it is enabled.
	if ( function_exists( 'pk_is_pjax' ) && pk_is_pjax() ) {
		return;
	}

	$css = __DIR__ . '/contact.css';
	if ( ! is_readable( $css ) || ! filesize( $css ) ) {
		return;
	}
	wp_enqueue_style( 'interviewshow-contact', plugins_url( 'contact.css', __FILE__ ), array(), (string) filemtime( $css ) );
	$js = __DIR__ . '/contact.js';
	if ( is_readable( $js ) ) {
		wp_enqueue_script( 'interviewshow-contact', plugins_url( 'contact.js', __FILE__ ), array(), (string) filemtime( $js ), true );
	}
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\load_contact', 100 );
