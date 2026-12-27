<?php
/**
 * Plugin Name: Interview Show translation rows
 * Description: 在后台文章和页面列表中，将 Polylang 译文折叠到简体中文原文下。
 */

namespace InterviewShow\TranslationRows;

defined( 'ABSPATH' ) || exit;

// Keep the same column order on the list and on rows returned by Quick Edit.
function order_language_columns( $columns ) {
	if ( 'interviewshow' !== get_template() || ! function_exists( 'pll_languages_list' ) ) {
		return $columns;
	}

	$slugs = wp_list_pluck( pll_languages_list( array( 'fields' => '' ) ), 'slug', 'locale' );
	$flags = array();
	foreach ( array( 'en_US', 'zh_CN', 'zh_TW' ) as $locale ) {
		$key = 'language_' . ( $slugs[ $locale ] ?? '' );
		if ( isset( $columns[ $key ] ) ) {
			$flags[ $key ] = $columns[ $key ];
		}
	}
	$ordered = array();
	foreach ( $columns as $key => $label ) {
		if ( isset( $flags[ $key ] ) ) {
			$ordered += $flags;
		} else {
			$ordered[ $key ] = $label;
		}
	}
	return $ordered;
}
add_filter( 'manage_edit-post_columns', __NAMESPACE__ . '\\order_language_columns', 110 );
add_filter( 'manage_edit-page_columns', __NAMESPACE__ . '\\order_language_columns', 110 );

// Column widths also apply to filtered lists and pages with no translation groups.
add_action( 'admin_enqueue_scripts', static function ( $hook ) {
	if ( 'edit.php' !== $hook || 'interviewshow' !== get_template()
		|| ! in_array( get_current_screen()->id, array( 'edit-post', 'edit-page' ), true ) ) {
		return;
	}
	$file = 'interviewshow/translation-rows.css';
	if ( is_readable( __DIR__ . '/' . $file ) ) {
		wp_enqueue_style( 'interviewshow-translation-rows', plugins_url( $file, __FILE__ ), array( 'list-tables' ), filemtime( __DIR__ . '/' . $file ) );
	}
} );

add_action( 'load-edit.php', static function () {
	$screen = get_current_screen();
	if ( 'interviewshow' !== get_template() || ! in_array( $screen->id, array( 'edit-post', 'edit-page' ), true )
		|| ! function_exists( 'pll_languages_list' ) || ! pll_is_translated_post_type( $screen->post_type )
		|| pll_current_language() || ( ! empty( $_GET['lang'] ) && 'all' !== $_GET['lang'] )
		|| ( ! empty( $_GET['post_status'] ) && 'all' !== $_GET['post_status'] )
		|| ! empty( $_GET['author'] ) || ! empty( $_GET['show_sticky'] )
		|| ! is_readable( __DIR__ . '/interviewshow/translation-rows.js' )
		|| ! is_readable( __DIR__ . '/interviewshow/translation-rows.css' ) ) {
		return;
	}

	// Resolve custom language slugs without changing the site's language names or order.
	$source  = '';
	$targets = array();
	$taiwan  = '';
	foreach ( pll_languages_list( array( 'fields' => '' ) ) as $language ) {
		if ( 'zh_CN' === $language->locale ) {
			$source = $language->slug;
		} elseif ( preg_match( '/^en(?:_|$)/', $language->locale ) ) {
			$targets[ $language->slug ] = $language->name;
		} elseif ( 'zh_TW' === $language->locale ) {
			$taiwan = $language->slug;
		}
	}
	if ( $taiwan ) {
		$targets[ $taiwan ] = '中文 (台灣)';
	}
	if ( ! $source || ! $targets ) {
		return;
	}

	$post_type = $screen->post_type;
	add_filter( 'posts_clauses_request', static function ( $clauses, $query ) use ( $post_type, $source, $targets ) {
		global $wpdb;
		if ( ! $query->is_main_query() || $query->is_search() || $post_type !== $query->get( 'post_type' ) ) {
			return $clauses;
		}

		// Only group translations that also match the original query's permissions and filters.
		// Read candidate IDs before LIMIT and let core paginate and sort the remaining rows.
		$ids = $wpdb->get_col(
			"SELECT DISTINCT {$wpdb->posts}.ID FROM {$wpdb->posts} {$clauses['join']}
			WHERE 1=1 {$clauses['where']} AND {$wpdb->posts}.ID IN (
				SELECT rel.object_id FROM {$wpdb->term_relationships} rel
				INNER JOIN {$wpdb->term_taxonomy} tax ON tax.term_taxonomy_id = rel.term_taxonomy_id
				WHERE tax.taxonomy = 'post_translations'
			)"
		);
		if ( ! $ids ) {
			return $clauses;
		}

		update_object_term_cache( $ids, $post_type );
		$matches  = array_fill_keys( $ids, true );
		$children = array();
		$grouped  = array();
		foreach ( $ids as $id ) {
			if ( $source !== pll_get_post_language( $id ) ) {
				continue;
			}
			$translations = pll_get_post_translations( $id );
			foreach ( array_intersect_key( $targets, $translations ) as $slug => $label ) {
				$child = (int) $translations[ $slug ];
				if ( isset( $matches[ $child ] ) && ! isset( $grouped[ $child ] ) && $slug === pll_get_post_language( $child ) ) {
					$children[ $id ][ $child ] = $label;
					$grouped[ $child ] = $child;
				}
			}
		}
		if ( $grouped ) {
			$clauses['where'] .= " AND {$wpdb->posts}.ID NOT IN (" . implode( ',', $grouped ) . ')';
			register_rows( $post_type, $children );
		}
		return $clauses;
	}, 100, 2 );
} );

function register_rows( $post_type, $children ) {
	add_action( 'admin_enqueue_scripts', static function () {
		$path = 'interviewshow/translation-rows';
		wp_enqueue_script( 'interviewshow-translation-rows', plugins_url( "$path.js", __FILE__ ), array( 'inline-edit-post' ), filemtime( __DIR__ . "/$path.js" ), true );
	} );

	add_filter( $post_type . '_row_actions', static function ( $actions, $post ) use ( $children ) {
		global $wp_list_table;
		if ( empty( $children[ $post->ID ] ) ) {
			return $actions;
		}

		$labels = $children[ $post->ID ];
		_prime_post_caches( array_keys( $labels ) );
		echo '<details class="is-translations"><summary>' . esc_html( implode( ' · ', $labels ) ) . '</summary>';
		echo '<table data-languages="' . esc_attr( wp_json_encode( $labels ) ) . '" aria-label="' . esc_attr( $post->post_title ) . '"><tbody>';
		// Native rows keep each translation's capabilities, nonces, edit links and checkbox.
		foreach ( array_keys( $labels ) as $id ) {
			$translation = get_post( $id );
			if ( $translation ) {
				$wp_list_table->single_row( $translation );
			}
		}
		echo '</tbody></table></details>';
		setup_postdata( $post );
		return $actions;
	}, 10, 2 );
}
