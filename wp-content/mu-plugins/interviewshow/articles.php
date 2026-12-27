<?php
namespace InterviewShow\Site;

defined( 'ABSPATH' ) || exit;

// Keep public archives stable when several articles share a publication date.
add_action( 'pre_get_posts', static function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() || $query->is_feed() || $query->is_search() || wp_is_json_request() || ! is_interview_show() ) {
		return;
	}
	$type = $query->get( 'post_type' );
	if ( $type && array( 'post' ) !== (array) $type ) {
		return;
	}
	if ( $query->is_home() || $query->is_category() || $query->is_tag() || $query->is_author() || $query->is_date() ) {
		$query->set( 'ignore_sticky_posts', true );
		$query->set( 'orderby', array( 'date' => 'DESC', 'ID' => 'DESC' ) );
	}
} );

// Keep the original company aliases, then match the first word of other English titles.
function company_patterns( $title ) {
	global $wpdb;
	foreach ( array(
		array( 'Amazon', '亚马逊', '亞馬遜' ),
		array( 'Google', '谷歌' ),
		array( 'Microsoft', '微软', '微軟' ),
		array( 'Stripe' ),
		array( 'TikTok' ),
	) as $names ) {
		foreach ( $names as $name ) {
			if ( false !== stripos( $title, $name ) ) {
				return array_map( static fn( $alias ) => '%' . $wpdb->esc_like( $alias ) . '%', $names );
			}
		}
	}
	return preg_match( '/^[A-Za-z][A-Za-z0-9.]+/', trim( $title ), $m ) ? array( $wpdb->esc_like( $m[0] ) . '%' ) : array();
}

function related_articles( $post ) {
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'post__not_in'        => array( $post->ID ),
		'posts_per_page'      => 3,
		'orderby'             => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'suppress_filters'    => false,
		'ignore_sticky_posts' => true,
	);
	$patterns = company_patterns( $post->post_title );
	$posts    = array();
	if ( $patterns ) {
		// Limit the title search in SQL instead of loading the entire article index.
		$posts = get_posts( $args + array( 'interviewshow_titles' => $patterns ) );
	}
	if ( count( $posts ) < 3 ) {
		$categories = wp_get_post_categories( $post->ID );
		if ( $categories && ! is_wp_error( $categories ) ) {
			$args['posts_per_page'] -= count( $posts );
			$args['post__not_in'] = array_merge( $args['post__not_in'], wp_list_pluck( $posts, 'ID' ) );
			$posts = array_merge( $posts, get_posts( $args + array( 'category__in' => $categories ) ) );
		}
	}
	if ( ! $posts ) {
		$posts = get_posts( $args );
	}
	if ( ! $posts ) {
		return '';
	}

	$html = '<section class="interviewshow-reading"><h2>延伸阅读</h2><ul>';
	foreach ( wp_list_sort( $posts, array( 'post_date' => 'DESC', 'ID' => 'DESC' ) ) as $item ) {
		// Refresh this cached page when a linked article changes title, URL or visibility.
		do_action( 'litespeed_tag_add_post', (int) $item->ID );
		$html .= '<li><a href="' . esc_url( get_permalink( $item ) ) . '">' . esc_html( get_the_title( $item ) ) . '</a></li>';
	}
	return $html . '</ul></section>';
}

function prepare_images( $html, $article ) {
	$tags = new \WP_HTML_Tag_Processor( $html );
	$lead = $article;
	while ( $tags->next_tag( 'IMG' ) ) {
		if ( $lead ) {
			$tags->add_class( 'interviewshow-lead' );
			$tags->set_attribute( 'loading', 'eager' );
			$tags->set_attribute( 'fetchpriority', 'high' );
		} else {
			$tags->set_attribute( 'loading', 'lazy' );
			$tags->remove_attribute( 'fetchpriority' );
		}
		if ( $tags->get_attribute( 'srcset' ) ) {
			$sizes = $article ? '(max-width: 768px) 92vw, (max-width: 1200px) 62vw, 740px' : '(max-width: 767px) 88vw, 280px';
			$tags->set_attribute( 'sizes', ( $lead ? '' : 'auto, ' ) . $sizes );
		}
		$lead = false;
	}
	return $tags->get_updated_html();
}

function register_article_features() {
	if ( ! is_singular( 'post' ) ) {
		if ( is_front_page() ) {
			add_filter( 'the_content', static function ( $html ) {
				// Keep the first section and its TOC position if it repeats the page title.
				if ( in_the_loop() && is_main_query() && get_the_ID() === get_queried_object_id() ) {
					$title = preg_quote( esc_html( get_the_title() ), '~' );
					$html  = preg_replace( '~^(\s*<h2\b[^>]*>)\s*' . $title . '\s*</h2>~u', '${1}团队经验与辅导方式</h2>', $html, 1 );
				}
				return prepare_images( $html, false );
			}, 25 );
		}
		return;
	}
	$post = get_queried_object();
	if ( post_password_required( $post ) ) {
		return;
	}

	// These older posts have a level-one section in addition to the template's H1.
	if ( is_single( array(
		'hsbc-oa-java-employee-resignation-simulation',
		'microsoft-sde-interview-4-rounds-coding-system-design',
		'apple-data-scientist-full-interview-breakdown',
	) ) ) {
		add_filter( 'render_block_core/heading', static function ( $html, $block ) use ( $post ) {
			if ( 1 !== ( $block['attrs']['level'] ?? 2 ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== $post->ID ) {
				return $html;
			}
			return preg_replace( '~<(/?)h1(?=[\s>])~i', '<$1h2', $html );
		}, 10, 2 );
	}

	add_filter( 'posts_where', static function ( $where, $query ) {
		global $wpdb;
		$patterns = $query->get( 'interviewshow_titles' );
		if ( ! is_array( $patterns ) || ! $patterns ) {
			return $where;
		}
		$conditions = array_fill( 0, count( $patterns ), "{$wpdb->posts}.post_title LIKE %s" );
		return $where . $wpdb->prepare( ' AND (' . implode( ' OR ', $conditions ) . ')', $patterns );
	}, 10, 2 );

	add_filter( 'the_content', static function ( $html ) use ( $post ) {
		if ( ! in_the_loop() || ! is_main_query() || get_the_ID() !== $post->ID ) {
			return $html;
		}
		return prepare_images( $html, true ) . related_articles( $post );
	}, 30 );
	add_filter( 'litespeed_media_lazy_img_cls_excludes', static fn( $classes ) => array_merge( $classes, array( 'interviewshow-lead' ) ) );
	add_action( 'wp_enqueue_scripts', static function () {
		$style  = __DIR__ . '/article.css';
		$script = __DIR__ . '/code.js';
		// Without the folding styles the full code should remain visible.
		if ( ! is_readable( $style ) ) {
			return;
		}
		wp_enqueue_style( 'interviewshow-article', plugins_url( 'article.css', __FILE__ ), array(), filemtime( $style ) );
		if ( is_readable( $script ) ) {
			wp_enqueue_script( 'interviewshow-code', plugins_url( 'code.js', __FILE__ ), array(), filemtime( $script ), true );
		}
	}, 30 );
}
