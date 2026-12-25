<?php
/**
 * Plugin Name: Interview Show public pages
 * Description: Front-end language, site identity and retired entry points.
 */

namespace CSVOPrep\Site;

defined( 'ABSPATH' ) || exit;

const SHOW_BRAND = 'Interview Show';
const SHOW_ROUTES = array(
	'contact_us' => 'contactus',
	'price'      => 'services',
);

/** Leave other installations using the shared MU plugins alone. */
function is_interview_show() {
	return 'interviewshow' === get_template();
}

function show_destination( $path ) {
	$slug = untrailingslashit( $path );
	return isset( SHOW_ROUTES[ $slug ] ) ? home_url( '/' . SHOW_ROUTES[ $slug ] . '/' ) : '';
}

/** Match only old site paths, including the malformed absolute link in the service page. */
function show_link( $href ) {
	if ( ! is_string( $href ) || '' === $href ) {
		return $href;
	}
	$home = wp_parse_url( home_url( '/' ) );
	$url  = wp_parse_url( preg_replace( '~^https?:/([^/])~i', 'https://$1', $href ) );
	if ( ! is_array( $url ) || ! isset( $url['path'] ) ||
		( isset( $url['scheme'] ) && ! in_array( $url['scheme'], array( 'http', 'https' ), true ) ) ||
		( isset( $url['host'] ) && 0 !== strcasecmp( $url['host'], $home['host'] ) ) ||
		! str_starts_with( $url['path'], $home['path'] ) ) {
		return $href;
	}
	$target = show_destination( substr( $url['path'], strlen( $home['path'] ) ) );
	if ( ! $target ) {
		return $href;
	}
	return $target . ( isset( $url['query'] ) ? '?' . $url['query'] : '' )
		. ( isset( $url['fragment'] ) ? '#' . $url['fragment'] : '' );
}

function show_service_links( $html ) {
	$tags = new \WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'A' ) ) {
		$href = $tags->get_attribute( 'href' );
		$link = show_link( $href );
		if ( $href !== $link ) {
			$tags->set_attribute( 'href', $link );
		}
	}
	return $tags->get_updated_html();
}

// Before core loads translations. Do not change the site option or users' preferences.
add_action( 'setup_theme', static function () {
	if ( ! defined( 'WP_USE_THEMES' ) || ! WP_USE_THEMES || is_admin() || wp_doing_ajax() || wp_doing_cron()
		|| defined( 'WP_CLI' ) || defined( 'XMLRPC_REQUEST' ) || isset( $_GET['rest_route'] )
		|| wp_is_json_request() || ! is_interview_show() ) {
		return;
	}
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	if ( preg_match( '~/(?:wp-json|wp-admin|wp-login\.php)(?:/|$)~', (string) $path ) ) {
		return;
	}
	// Let Polylang select explicitly translated pages when a language is configured.
	add_filter( 'locale', static function ( $locale ) {
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( isset( $GLOBALS['wp_locale_switcher'] ) && is_locale_switched() ) ) {
			return $locale;
		}
		$selected = function_exists( 'pll_current_language' ) ? pll_current_language( 'locale' ) : false;
		return $selected ?: 'zh_CN';
	}, 20 );
} );

add_action( 'wp', static function () {
	if ( is_admin() || is_feed() || is_embed() || wp_is_json_request() || ! is_interview_show() ) {
		return;
	}

	add_action( 'template_redirect', static function () {
		if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
			return;
		}
		$request = wp_unslash( $_SERVER['REQUEST_URI'] ?? '' );
		if ( ! str_starts_with( $request, '/' ) || str_starts_with( $request, '//' ) ) {
			return;
		}
		$url = show_link( $request );
		if ( $url && $request !== $url && wp_safe_redirect( $url, 301, SHOW_BRAND ) ) {
			exit;
		}
	}, 1 );

	add_filter( 'nav_menu_link_attributes', static function ( $attributes ) {
		if ( isset( $attributes['href'] ) ) {
			$attributes['href'] = show_link( $attributes['href'] );
		}
		return $attributes;
	} );
	if ( is_page( 'services' ) ) {
		add_filter( 'the_content', __NAMESPACE__ . '\\show_service_links', 99 );
	}

	if ( is_paged() && 'zh_CN' === get_locale() ) {
		// Translate the plugin's default pagination suffix, not any article text.
		$page_label = static function ( $value ) {
			return preg_replace( '/\bPage ([0-9]+)$/', '第 $1 页', $value );
		};
		add_filter( 'aioseo_title', $page_label, 50 );
		add_filter( 'aioseo_description', $page_label, 50 );
	}

	// WordPress's simplified Chinese pack translates html_lang_attribute to zh-Hans.
	if ( 'zh_CN' === get_locale() ) {
		add_filter( 'language_attributes', static function ( $attributes ) {
			return preg_replace( '/\blang="[^"]*"/', 'lang="zh-CN"', $attributes );
		}, 50 );
	}
	add_filter( 'option_blogname', static fn() => SHOW_BRAND );
	add_filter( 'aioseo_facebook_tags', static function ( $tags ) {
		$tags['og:site_name'] = SHOW_BRAND;
		$tags['og:locale']    = get_locale();
		return $tags;
	}, 50 );

	// AIOSEO Lite omits category social tags. Reuse its canonical, including pagination.
	if ( is_category() ) {
		add_action( 'wp_head', static function () {
			if ( ! did_filter( 'aioseo_meta_views' ) || did_filter( 'aioseo_facebook_tags' ) || ! function_exists( 'aioseo' ) ) {
				return;
			}
			$url = aioseo()->helpers->canonicalUrl();
			if ( ! $url ) {
				return;
			}
			$tags = array(
				'og:type'      => 'website',
				'og:site_name' => SHOW_BRAND,
				'og:locale'    => get_locale(),
				'og:title'     => wp_get_document_title(),
				'og:url'       => $url,
			);
			foreach ( $tags as $name => $value ) {
				printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $name ), esc_attr( $value ) );
			}
		}, 6 );
	}
} );
