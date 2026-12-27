<?php
namespace InterviewShow\Site;

defined( 'ABSPATH' ) || exit;

function reading_internal_url( $url ) {
	if ( ! is_array( $url ) || ! in_array( strtolower( $url['scheme'] ?? 'https' ), array( 'http', 'https' ), true ) ) {
		return false;
	}
	$host = strtolower( $url['host'] ?? '' );
	return ! $host || in_array( $host, array( 'interviewshow.com', 'www.interviewshow.com', wp_parse_url( home_url(), PHP_URL_HOST ) ), true );
}

// Keep every other query parameter, including repeated keys, escapes and fragments.
function clean_article_href( $href ) {
	if ( ! is_string( $href ) || ! str_contains( $href, '?' ) ) {
		return $href;
	}
	$url = wp_parse_url( $href );
	if ( ! isset( $url['query'] ) || ! reading_internal_url( $url ) ) {
		return $href;
	}
	$parts = explode( '&', $url['query'] );
	$keep  = array_filter( $parts, static function ( $part ) {
		return 0 !== strcasecmp( rawurldecode( $part ), 'utm_source=chatgpt.com' );
	} );
	if ( count( $parts ) === count( $keep ) ) {
		return $href;
	}
	return explode( '?', $href, 2 )[0] . ( $keep ? '?' . implode( '&', $keep ) : '' )
		. ( isset( $url['fragment'] ) ? '#' . $url['fragment'] : '' );
}

function clean_article_links( $html, &$linked = null ) {
	if ( null === $linked && false === stripos( $html, 'utm_source' ) ) {
		return $html;
	}
	$tags = new \WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'A' ) ) {
		$href  = $tags->get_attribute( 'href' );
		if ( null !== $linked && is_string( $href ) && ! str_starts_with( $href, '#' ) ) {
			$url = wp_parse_url( $href );
			if ( ! empty( $url['path'] ) && reading_internal_url( $url ) ) {
				$linked[ reading_slug( $href ) ] = true;
			}
		}
		$clean = clean_article_href( $href );
		if ( $href !== $clean ) {
			$tags->set_attribute( 'href', $clean );
		}
	}
	return $tags->get_updated_html();
}

function reading_query_args() {
	$args = array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'has_password'           => false,
		'suppress_filters'       => false,
		'ignore_sticky_posts'    => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => str_contains( get_option( 'permalink_structure' ), '%category%' ),
	);
	if ( function_exists( 'pll_current_language' ) && pll_current_language() ) {
		$args['lang'] = pll_current_language();
	}
	return $args;
}

function reading_slug( $url ) {
	return rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
}

// Audited public slugs may differ from WordPress post_name under Permalink Manager.
function reading_picks( $source, $linked = array() ) {
	global $permalink_manager_uris;
	if ( function_exists( 'pll_current_language' ) && pll_current_language() && 'zh_CN' !== pll_current_language( 'locale' ) ) {
		return array();
	}
	$plan = array(
		'amazon-interview-process-guide' => array(
			'amazon-sde-ng-vo-four-rounds-offer' => 'Amazon NG 从 OA 到录用的时间线',
		),
		'amazon-sde-ng-4-round-vo-interview-experience' => array(
			'amazon-sde-ng-code-bq' => 'Amazon NG 三轮 Coding 与一轮 BQ',
		),
		'drw-oa-codility-three-tasks-breakdown' => array(
			'drw-quant-oa-codility-two-tasks' => 'DRW Quant 岗 Codility 两题',
		),
		'google-oa-two-questions-array-split' => array(
			'google-oa-2026-two-questions-full-ac-ideas-passed' => '另一场 Google OA 的两题解法',
		),
		'hrt-new-grad-interview' => array(
			'hrt-oa-codesignal-four-questions-recap' => 'HRT CodeSignal 70 分钟四题节奏',
		),
		'ibm-interview-process-guide' => array(
			'ibm-oa-复盘两道题搞定思路清晰就能过' => 'IBM 两道编程题复盘',
		),
		'category/oa' => array(
			'expedia-27-ng-oa-balanced-numbers-api-prompt' => 'Expedia 的 API 与 Prompt 题',
			'airbnb-oa-banking-system-four-levels' => 'Airbnb 银行账户四阶段实现',
			'hsbc-oa-java-employee-resignation-simulation' => 'HSBC Java 21 两题拆解',
			'matroid-oa-four-questions-good-tuple-sliding-window-robot-house-segments' => 'Matroid 四道实现题的时间分配',
			'tsmc-oa-questions-greedy-grouping-database-recovery' => 'TSMC 資料庫連線與部署最佳化',
		),
		'oa-microsoft-oa-problem-analysis-two-coding-questions-solutions' => array(
			'microsoft-oa-coding-question-share' => 'Microsoft 八月 OA 编程题复盘',
		),
		'ov-tiktok-sde-oa-interview-experience-4-questions-25-minutes' => array(
			'tiktok-27-summer-sde-oa-30min-4-questions-pass-tips' => 'TikTok OA 做题顺序与时间管理',
		),
		'stripe-oa-questions-split-tender' => array(
			'stripe-oa-subscription-billing-four-parts' => 'Stripe 计费系统的分阶段实现',
		),
		'tiktok-sde-interview-process-full-guide' => array(
			'tiktok-swe-vo-hashmap-resume-deep-dive' => 'TikTok 项目深挖与手写 HashMap',
		),
		'virtu-financial-swe-internship-oa' => array(
			'virtu-oa-interview-experience-fix-sql-banking-profit-2026' => 'Virtu 金融技术岗四题复盘',
		),
		'category/vo' => array(
			'google-sde-2027-oa-system-design-ai-coding-interview-full-breakdown' => 'Google SDE 系统设计与 AI Coding',
			'jpmorgan-sde-oa-superday-full-review' => 'JPMorgan 从 OA 到 Superday',
			'snapchat-sde-interview-experience' => 'Snapchat 电面与 VO 高频算法题',
			'starbucks-data-scientist-interview-oa-to-hm-2026' => 'Starbucks 数据科学岗三轮面试',
			'zoom-swe-interview-experience' => 'Zoom SWE 面试全流程',
		),
		'vo-google-swe-vo-two-coding-rounds-questions-solutions' => array(
			'google-26ng-sde-interview-experience-two-rounds-plus-additional' => 'Google NG 两轮 VO 与加面',
			'google-swe-vo-coding-ood-two-rounds' => 'Google SWE 面向对象设计面经',
			'google-vo-r1-two-rounds-coding-bq' => 'Google 的纯行为面与编程轮',
		),
	);
	$labels = array_diff_key( $plan[ $source ] ?? array(), $linked );
	if ( ! $labels ) {
		return array();
	}
	$args   = reading_query_args() + array( 'posts_per_page' => count( $labels ) );
	$posts  = get_posts( $args + array( 'post_name__in' => array_keys( $labels ) ) );
	$missing = array_diff_key( $labels, array_flip( array_map( 'rawurldecode', wp_list_pluck( $posts, 'post_name' ) ) ) );
	if ( $missing && ! empty( $permalink_manager_uris ) ) {
		$ids = array();
		foreach ( $permalink_manager_uris as $id => $uri ) {
			if ( is_numeric( $id ) && isset( $missing[ reading_slug( $uri ) ] ) ) {
				$ids[] = (int) $id;
			}
		}
		if ( $ids ) {
			$posts = array_merge( $posts, get_posts( $args + array( 'post__in' => $ids ) ) );
		}
	}
	$links = array();
	foreach ( $posts as $item ) {
		$url  = get_permalink( $item );
		$slug = reading_slug( $url );
		if ( $url && isset( $labels[ $slug ] ) ) {
			do_action( 'litespeed_tag_add_post', (int) $item->ID );
			$links[ $item->ID ] = '<a href="' . esc_url( $url ) . '">' . esc_html( $labels[ $slug ] ) . '</a>';
		}
	}
	return $links;
}

function category_reading_picks() {
	if ( ! is_category( array( 'oa', 'vo' ) ) || is_paged() ) {
		return;
	}
	$links = reading_picks( 'category/' . get_queried_object()->slug );
	if ( $links ) {
		echo '<nav class="show-case-picks" aria-label="精选案例"><strong>精选案例</strong>'
			. implode( '', $links ) . '</nav>';
	}
}

function reading_topics( $title ) {
	$patterns = array(
		'intern' => 'intern(?:ship)?|实习|實習',
		'grad'   => 'new[ -]?grad|ng|校招|应届|應屆',
		'swe'    => 'swe|sde|software engineer',
		'data'   => 'data scientist|data analyst|\bds\b|数据分析|資料分析',
		'ml'     => 'machine learning|mle|ai engineer',
		'design' => 'system design|系统设计|系統設計',
		'ood'    => 'ood|object.oriented|面向对象',
		'bq'     => 'behavior|behaviour|\bbq\b|行为面|行為面',
		'sql'    => 'sql|数据库|資料庫',
		'oa'     => 'oa|online assessment|笔试|筆試',
		'vo'     => 'vo|onsite|终面|終面',
		'cs'     => 'codesignal',
		'hr'     => 'hackerrank',
		'ai'     => 'ai coding|prompt',
	);
	return array_keys( array_filter( $patterns, static fn( $pattern ) => preg_match( '/(?<![a-z])(?:' . $pattern . ')(?![a-z])/i', $title ) ) );
}

function related_posts( $post, $exclude, $linked ) {
	$args = reading_query_args();
	$exclude[] = $post->ID;
	$patterns = company_patterns( $post->post_title );
	$company = $patterns ? get_posts( $args + array(
		'interviewshow_titles' => $patterns,
		'fields'               => 'ids',
		'posts_per_page'       => 24,
		'orderby'              => 'ID',
		'order'                => 'DESC',
	) ) : array();

	// Reuse the category's ID-only query across articles. Rotate the candidate
	// window by source, so older articles remain eligible without loading all bodies.
	$terms = get_the_terms( $post, 'category' );
	$category = $terms && ! is_wp_error( $terms ) ? get_posts( $args + array(
		'category__in'   => wp_list_pluck( $terms, 'term_id' ),
		'fields'         => 'ids',
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) ) : array();
	$ids = array_diff( $company, $exclude );
	if ( count( $ids ) < 3 + count( $linked ) && $category ) {
		$pool = array_values( array_diff( $category, $exclude, $company ) );
		if ( $pool ) {
			$offset = abs( crc32( 'reading:' . $post->ID ) ) % count( $pool );
			$ids = array_merge( $ids, array_slice( array_merge( $pool, $pool ), $offset, min( 12, count( $pool ) ) ) );
		}
	}
	if ( ! $ids ) {
		return array();
	}

	// Rank only the small candidate set. Fetch full post objects for the winners.
	global $wpdb, $permalink_manager_uris;
	$topics = reading_topics( $post->post_title );
	$ids_sql = implode( ',', array_map( 'absint', $ids ) );
	$posts = $wpdb->get_results( "SELECT ID, post_name, post_title FROM {$wpdb->posts} WHERE ID IN ($ids_sql)" );
	$rank = array();
	foreach ( $posts as $item ) {
		$id = (int) $item->ID;
		$slug = reading_slug( $permalink_manager_uris[ $id ] ?? $item->post_name );
		if ( isset( $linked[ $slug ] ) ) {
			continue;
		}
		$rank[ $id ] = array(
			in_array( $id, $company, true ),
			in_array( $id, $category, true ),
			count( array_intersect( $topics, reading_topics( $item->post_title ) ) ),
			crc32( $post->ID . ':' . $item->ID ),
		);
	}
	arsort( $rank );
	if ( ! $rank ) {
		return array();
	}
	return get_posts( $args + array(
		'post__in'       => array_slice( array_keys( $rank ), 0, 3 ),
		'orderby'        => 'post__in',
		'posts_per_page' => 3,
	) );
}
