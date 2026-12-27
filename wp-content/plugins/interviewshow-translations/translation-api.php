<?php
namespace InterviewShow\TranslationAPI;

use InterviewShow\Translations as T;
use RuntimeException;

defined( 'ABSPATH' ) || exit;

// The deployment package contains only a digest. Never authenticate a WP user.
function permitted( $request ) {
	$path = __DIR__ . '/key-digest.php';
	$key = $request->get_header( 'x-interviewshow-translation-key' );
	if ( ! is_ssl() || ! $request->is_json_content_type() ||
		untrailingslashit( get_option( 'home' ) ) !== 'https://interviewshow.com' ||
		! is_string( $key ) || ! preg_match( '/^[a-f0-9]{64}$/D', $key ) || ! is_readable( $path ) ) {
		return false;
	}
	$digest = require $path;
	return is_string( $digest ) && hash_equals( $digest, hash( 'sha256', $key ) );
}

const TARGETS = array( 'en', 'zh_tw' );

function missing( $id, $langs ) {
	return array_values( array_filter( TARGETS, static function ( $locale ) use ( $id, $langs ) {
		return ! pll_get_post( $id, $langs[ $locale ] );
	} ) );
}

function source( $id, $langs ) {
	$post = get_post( $id );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ||
		'' !== $post->post_password || pll_get_post_language( $id ) !== $langs['zh_cn'] ) {
		throw new RuntimeException( 'Source unavailable.' );
	}
	return $post;
}

function queue( $langs ) {
	$result = array();
	$ids = get_posts( array(
		'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
		'lang' => $langs['zh_cn'], 'fields' => 'ids', 'posts_per_page' => -1,
		'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'suppress_filters' => false,
	) );
	foreach ( $ids as $id ) {
		if ( pll_get_post_language( $id ) === $langs['zh_cn'] && missing( $id, $langs ) ) {
			$result[] = (int) $id;
		}
	}
	return array( 'pending' => $result );
}

function article( $post, $langs, $input ) {
	$id = $post->ID;
	$need = missing( $id, $langs );
	if ( ! $need ) {
		return array( 'id' => $id, 'missing' => array(), 'published' => array() );
	}
	$context = T\live_context( $post );
	$seo = $context['description'];
	if ( ! is_string( $seo ) ) {
		throw new RuntimeException( 'SEO description unavailable.' );
	}
	$version = T\seo_fingerprint( T\fingerprint( $post ), $seo );
	$segments = T\segments( $post );
	if ( ! $segments ) {
		throw new RuntimeException( 'No translatable text.' );
	}
	$text = array_column( $segments, 'text' );
	$text = array_combine( array_keys( $segments ), $text );
	if ( '' !== $seo ) {
		$text['SEO'] = $seo;
	}
	if ( 'source' === $input['action'] ) {
		return array(
			'id' => $id, 'version' => $version, 'url' => $context['url'], 'missing' => $need,
			'text' => $text, 'reference' => T\context_rows( $post, $context, $seo ),
		);
	}
	$translations = $input['translations'] ?? null;
	if ( ( $input['version'] ?? null ) !== $version || ! is_array( $translations ) ||
		array_diff( $need, array_keys( $translations ) ) || array_diff( array_keys( $translations ), $need ) ) {
		throw new RuntimeException( 'Source or language list changed. Fetch again.' );
	}
	// Validate every requested language before the first insert. No user-supplied HTML or post fields.
	$ready = array();
	foreach ( $need as $locale ) {
		$values = $translations[ $locale ];
		if ( ! is_array( $values ) || count( $values ) !== count( $text ) ) {
			throw new RuntimeException( 'Segment count mismatch.' );
		}
		$rows = array();
		foreach ( $text as $key => $original ) {
			$value = $values[ $key ] ?? null;
			if ( ! is_string( $value ) || '' === trim( $value ) || T\DONE === trim( $value ) ||
				( 'en' === $locale && preg_match( '/[\x{4e00}-\x{9fff}]/u', $value ) ) ||
				strlen( $value ) > 6 * strlen( $original ) + 1024 ) {
				throw new RuntimeException( "Invalid $locale segment $key." );
			}
			$rows[ $key ] = array( $value );
		}
		$fields = T\translated_fields( $post, $segments, $rows, 0 );
		foreach ( array( 'post_excerpt', 'post_content' ) as $field ) {
			$fields[ $field ] = T\localize_links( $fields[ $field ], $post, $langs[ $locale ] );
		}
		$fields['post_name'] = sanitize_title( $post->post_name . '-' . $langs[ $locale ] );
		$description = '' !== $seo ? sanitize_textarea_field( $values['SEO'] ) : null;
		if ( '' === $description || '' === trim( $fields['post_title'] ) ) {
			throw new RuntimeException( 'Title or SEO description is empty.' );
		}
		$ready[ $locale ] = array( $fields, $description );
	}
	$published = array();
	foreach ( $ready as $locale => list( $fields, $description ) ) {
		$lang = $langs[ $locale ];
		if ( pll_get_post( $id, $lang ) ) {
			continue;
		}
		$target = T\save_translation( $post, $lang, 0, $fields, $description, true );
		$published[ $locale ] = array( 'id' => $target, 'url' => get_permalink( $target ) );
	}
	return array( 'id' => $id, 'published' => $published, 'missing' => missing( $id, $langs ) );
}

function handle( $request ) {
	global $wpdb;
	$input = $request->get_json_params();
	$action = $input['action'] ?? '';
	if ( ! function_exists( 'InterviewShow\Translations\save_translation' ) || ! function_exists( 'pll_get_post' ) ) {
		return new \WP_Error( 'dependency', 'Enable InterviewShow Translations.', array( 'status' => 503 ) );
	}
	try {
		$langs = T\languages();
		if ( 'zh' !== $langs['zh_cn'] || 'en' !== $langs['en'] || 'zh-tw' !== $langs['zh_tw'] ) {
			throw new RuntimeException( 'Check site language settings.' );
		}
		if ( 'queue' === $action ) {
			$data = queue( $langs );
		} else {
			$id = $input['id'] ?? 0;
			if ( ! is_int( $id ) || $id < 1 || ! in_array( $action, array( 'source', 'publish' ), true ) ) {
				throw new RuntimeException( 'Invalid operation or post ID.' );
			}
			// Share the workbook importer's lock. Re-read both language associations inside it.
			$lock = 'interviewshow-' . md5( DB_NAME . ':' . $wpdb->prefix );
			if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
				throw new RuntimeException( 'Translation import busy.' );
			}
			try {
				if ( 'publish' === $action ) {
					clean_post_cache( $id );
				}
				$data = article( source( $id, $langs ), $langs, $input );
			} finally {
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
			}
		}
		return new \WP_REST_Response( $data, 200, array( 'Cache-Control' => 'private, no-store' ) );
	} catch ( RuntimeException $error ) {
		return new \WP_Error( 'translation_check', $error->getMessage(), array( 'status' => 409 ) );
	} catch ( \Throwable $error ) {
		error_log( 'InterviewShow translation API: ' . $error->getMessage() );
		return new \WP_Error( 'translation_error', 'Check site log and refresh the queue.', array( 'status' => 500 ) );
	}
}

add_action( 'rest_api_init', static function () {
	register_rest_route( 'interviewshow/v1', '/translation-jobs', array(
		'methods' => 'POST', 'permission_callback' => __NAMESPACE__ . '\\permitted',
		'callback' => __NAMESPACE__ . '\\handle',
	) );
} );
