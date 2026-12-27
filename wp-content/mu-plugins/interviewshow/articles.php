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

// Display only known names at the start of a title, never a guessed first word.
function article_company( $title ) {
	$companies = 'Coinbase|Stripe|OKX|Databricks|BCG X|BCG|WeRide|Ramp|Circle|PayPal|DRW|Citadel|Barclays'
		. '|Pure Storage|Box|Splunk|Virtu Financial|HRT|xAI|SIG|eBay|Pinterest|Palantir|NVIDIA|Apple'
		. '|IMC|DoorDash|BlackRock|Uber|Meta|Salesforce|Cisco|Anthropic|IBM|ByteDance|Scale AI|Microsoft'
		. '|QRT|Jane Street|TSMC|McKinsey|Amazon|Snowflake|Google|Goldman Sachs|Capital One|Intuit|OpenAI'
		. '|TikTok|Hudson River Trading|Waymo|Two Sigma|Walmart|Roblox|LinkedIn|Visa|Weee!|Netflix'
		. '|Akuna Capital|Airbnb|Oracle|Rippling|Spotify|JPMorgan|Optiver|Starbucks|Matroid|Zoom|SoFi'
		. '|Bloomberg|Shopify|Expedia|Cloudflare|Snapchat|HSBC';
	return preg_match( '/^(?:20\d\d\s+)?(' . $companies . ')(?![a-z0-9])/i', trim( $title ), $match ) ? $match[1] : '';
}

add_action( 'interviewshow_article_meta', static function ( $post ) {
	$types = array( 'oa' => 'OA 笔试', 'vo' => 'VO 面试', 'guide' => '求职指南' );
	$category = '';
	$translated = function_exists( 'interviewshow_case_terms' ) && function_exists( 'pll_current_language' ) && pll_current_language()
		? interviewshow_case_terms() : array();
	foreach ( get_the_category( $post->ID ) as $term ) {
		if ( isset( $translated[ $term->term_id ] ) || isset( $types[ $term->slug ] ) ) {
			$category = $translated[ $term->term_id ] ?? $types[ $term->slug ];
			break;
		}
	}
	$title = $post->post_title;
	$company = article_company( $title );
	$role = '';
	if ( preg_match( '/\b(?:SWE|SDE|MLE|Software Engineer|Data Scientist|Data Analyst|AI Engineer|Machine Learning Engineer)(?:\s+(?:Intern(?:ship)?|NG|New Grad))?\b/i', $title, $match ) ) {
		$role = $match[0];
	}
	echo '<div class="article-facts">';
	if ( $category ) {
		echo '<span class="article-type">' . esc_html( $category ) . '</span>';
	}
	foreach ( array_filter( array( $company, $role ) ) as $label ) {
		echo '<span>' . esc_html( $label ) . '</span>';
	}
	echo '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'Y-m-d', $post ) ) . '</time></div>';
} );

// Keep the original aliases and prefer complete company names for multi-word titles.
function company_patterns( $title ) {
	global $wpdb;
	foreach ( array(
		array( 'Amazon', '亚马逊', '亞馬遜' ),
		array( 'Google', '谷歌' ),
		array( 'Microsoft', '微软', '微軟' ),
		array( 'Stripe' ),
		array( 'TikTok' ),
		array( 'Hudson River Trading', 'HRT' ),
	) as $names ) {
		foreach ( $names as $name ) {
			if ( false !== stripos( $title, $name ) ) {
				return array_map( static fn( $alias ) => '%' . $wpdb->esc_like( $alias ) . '%', $names );
			}
		}
	}
	$company = article_company( $title );
	return $company ? array( $wpdb->esc_like( $company ) . ' %' ) : array();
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
	if ( function_exists( 'pll_current_language' ) && pll_current_language() ) {
		$args['lang'] = pll_current_language();
	}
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

	$heading = function_exists( 'interviewshow_text' ) ? interviewshow_text( '延伸阅读' ) : '延伸阅读';
	$html = '<section class="interviewshow-reading"><h2>' . esc_html( $heading ) . '</h2><ul>';
	// Both queries are newest first. A global sort would demote same-company articles.
	foreach ( $posts as $item ) {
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
			$tags->set_attribute( 'data-no-lazy', '1' );
			$tags->set_attribute( 'loading', 'eager' );
			$tags->set_attribute( 'fetchpriority', 'high' );
		} else {
			$tags->set_attribute( 'loading', 'lazy' );
			$tags->remove_attribute( 'fetchpriority' );
		}
		if ( $article && ! $tags->get_attribute( 'width' ) && ! $tags->get_attribute( 'height' ) ) {
			$src = (string) $tags->get_attribute( 'src' );
			$size = false;
			if ( preg_match( '/\bwp-image-(\d+)\b/', (string) $tags->get_attribute( 'class' ), $m ) ) {
				$meta = wp_get_attachment_metadata( (int) $m[1] );
				if ( $meta ) {
					$size = wp_image_src_get_dimensions( rawurldecode( $src ), $meta, (int) $m[1] );
				}
			}
			if ( $size && $size[0] && $size[1] ) {
				$tags->set_attribute( 'width', $size[0] );
				$tags->set_attribute( 'height', $size[1] );
			}
		}
		if ( $tags->get_attribute( 'srcset' ) ) {
			$sizes = '(max-width: 767px) 88vw, 280px';
			if ( $article ) {
				// Respect the size selected in the editor even when wider variants exist.
				$width = (int) $tags->get_attribute( 'width' );
				if ( preg_match( '/(?:^|;)\s*width\s*:\s*(\d+(?:\.\d+)?)px\b/i', (string) $tags->get_attribute( 'style' ), $match ) ) {
					$width = (int) $match[1];
				}
				$limit = min( 820, $width ?: 820 ) . 'px';
				$sizes = "(max-width: 575px) min($limit, 90vw), (max-width: 991px) min($limit, 90vw - 64px), min($limit, 62vw)";
			}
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
					$html  = preg_replace_callback( '~^(\s*<h2\b[^>]*>)\s*' . $title . '\s*</h2>~u', static function ( $match ) {
						$heading = function_exists( 'interviewshow_text' ) ? interviewshow_text( '团队经验与辅导方式' ) : '团队经验与辅导方式';
						return $match[1] . esc_html( $heading ) . '</h2>';
					}, $html, 1 );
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
		if ( is_readable( $script ) && preg_match( '/<pre\b/i', get_post_field( 'post_content', get_queried_object_id() ) ) ) {
			wp_enqueue_script( 'interviewshow-code', plugins_url( 'code.js', __FILE__ ), array( 'jquery' ), filemtime( $script ), true );
			$labels = array(
				'code' => '代码', 'lines' => '%d 行', 'copy' => '复制代码', 'copied' => '已复制',
				'collapse' => '收起代码', 'expand' => '展开全部 %d 行', 'manual' => '已选中，请手动复制',
			);
			wp_localize_script( 'interviewshow-code', 'interviewShowCode', function_exists( 'interviewshow_text' ) ? array_map( 'interviewshow_text', $labels ) : $labels );
		}
	}, 30 );
}
