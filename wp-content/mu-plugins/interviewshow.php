<?php
/**
 * Plugin Name: Interview Show public pages
 * Description: 中文前台、文章推荐、搜索引擎优化和旧链接跳转。
 */

namespace InterviewShow\Site;

defined( 'ABSPATH' ) || exit;

const SHOW_BRAND = 'Interview Show';
const GOOGLE_ADS_ID = 'AW-18658501297';
const SHOW_ROUTES = array(
	'contact_us' => 'contactus',
	'price'      => 'services',
);

function is_interview_show() {
	return 'interviewshow' === get_template();
}

// WordPress still loads retired MU files left by an upload-only deployment.
// Their closures can call helpers that no longer exist. Leave other plugins alone.
function detach_retired_mu_hooks() {
	global $wp_filter;
	$legacy = array();
	foreach ( get_included_files() as $file ) {
		if ( str_starts_with( $file, __DIR__ . '/csvoprep-' ) && str_ends_with( $file, '.php' ) && dirname( $file ) === __DIR__ ) {
			$legacy[ $file ] = true;
		}
	}
	if ( ! $legacy || ! is_interview_show() ) {
		return;
	}
	foreach ( $wp_filter as $tag => $hook ) {
		foreach ( $hook->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $entry ) {
				$callback = $entry['function'];
				if ( $callback instanceof \Closure && isset( $legacy[ ( new \ReflectionFunction( $callback ) )->getFileName() ] ) ) {
					remove_filter( $tag, $callback, $priority );
				}
			}
		}
	}
}
add_action( 'muplugins_loaded', __NAMESPACE__ . '\\detach_retired_mu_hooks', 0 );

// A partial upload must not take down routing, branding or the theme.
add_action( 'after_setup_theme', static function () {
	if ( ! is_interview_show() ) {
		return;
	}
	$module = __DIR__ . '/interviewshow/articles.php';
	if ( ! is_file( $module ) || ! is_readable( $module ) ) {
		error_log( 'Interview Show: articles.php is missing or unreadable.' );
		return;
	}
	try {
		include_once $module;
	} catch ( \ParseError $error ) {
		error_log( 'Interview Show: invalid articles.php on line ' . $error->getLine() );
		return;
	}
	if ( ! function_exists( __NAMESPACE__ . '\\register_article_features' ) ) {
		error_log( 'Interview Show: incomplete articles.php.' );
	}
} );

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
	// Polylang chooses the locale once it has resolved the request.
	add_filter( 'locale', static function ( $locale ) {
		if ( function_exists( 'pll_current_language' ) && pll_current_language() ) {
			return $locale;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( isset( $GLOBALS['wp_locale_switcher'] ) && is_locale_switched() ) ) {
			return $locale;
		}
		return 'zh_CN';
	}, 20 );
} );

function public_byline( $name ) {
	return is_string( $name ) && is_email( trim( $name ) ) ? SHOW_BRAND : $name;
}

function enqueue_google_ads_tag() {
	// Keep local copies, previews and staging traffic out of Google Ads.
	if ( 'production' !== wp_get_environment_type() || is_preview() || is_customize_preview()
		|| ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'interviewshow.com', 'www.interviewshow.com' ), true ) ) {
		return;
	}

	// The theme also allows administrators to paste tracking snippets.
	if ( function_exists( 'pk_get_option' ) ) {
		foreach ( array( 'tj_code_header', 'tj_code_footer' ) as $option ) {
			if ( str_contains( (string) pk_get_option( $option, '' ), GOOGLE_ADS_ID ) ) {
				return;
			}
		}
	}

	// Queue events immediately. Paid landings and early interactions should
	// not wait for the idle callback to start attribution.
	$loader = <<<'JS'
(function (id) {
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
    gtag('js', new Date());
    gtag('config', id);
    function loadTag() {
        if (document.getElementById('interviewshow-google-ads-js') ||
            document.querySelector('script[src*="googletagmanager.com/gtag/js?id=' + id + '"]')) return;
        const tag = document.createElement('script');
        tag.id = 'interviewshow-google-ads-js';
        tag.async = true;
        tag.fetchPriority = 'low';
        tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
        document.head.appendChild(tag);
    }
    const params = new URLSearchParams(location.search);
    if (['gclid', 'gbraid', 'wbraid'].some(key => params.has(key))) {
        loadTag();
        return;
    }
    window.addEventListener('pointerdown', loadTag, { once: true, passive: true });
    window.addEventListener('keydown', loadTag, { once: true });
    function afterLoad() {
        if (window.requestIdleCallback) window.requestIdleCallback(loadTag, { timeout: 1500 });
        else setTimeout(loadTag, 0);
    }
    if (document.readyState === 'complete') afterLoad();
    else window.addEventListener('load', afterLoad, { once: true });
})(%s);
JS;
	wp_print_inline_script_tag(
		sprintf( $loader, wp_json_encode( GOOGLE_ADS_ID ) ),
		array( 'id' => 'interviewshow-ads-queue', 'data-no-optimize' => '1' )
	);
}

// Keep author email addresses out of public bylines and structured data.
add_action( 'wp', static function () {
	if ( is_admin() || wp_is_json_request() || ! is_interview_show() ) {
		return;
	}
	add_filter( 'the_author', __NAMESPACE__ . '\\public_byline', 30 );
	add_filter( 'get_the_author_display_name', __NAMESPACE__ . '\\public_byline', 30 );
	add_filter( 'aioseo_schema_output', static function ( $nodes ) {
		foreach ( $nodes as &$node ) {
			if ( is_array( $node ) && isset( $node['name'] ) && 'Person' === ( $node['@type'] ?? '' ) && is_email( $node['name'] ) ) {
				$node['name'] = SHOW_BRAND;
				$node['@type'] = 'Organization';
				unset( $node['email'], $node['givenName'], $node['familyName'] );
			}
		}
		return $nodes;
	} );
	if ( is_author() && is_email( get_queried_object()->display_name ) ) {
		add_filter( 'aioseo_title', static fn() => 'zh_CN' === get_locale() ? SHOW_BRAND . ' 编辑团队的文章' : SHOW_BRAND );
	}
	if ( 'zh_CN' !== get_locale() ) {
		if ( is_home() && ! is_front_page() && function_exists( 'interviewshow_text' ) ) {
			// AIOSEO can fall back to the untranslated site tagline on the posts page.
			add_filter( 'aioseo_description', static function ( $description ) {
				if ( $description && $description !== get_option( 'blogdescription' ) ) {
					return $description;
				}
				$excerpt = get_post_field( 'post_excerpt', get_queried_object_id() );
				return $excerpt ? wp_strip_all_tags( $excerpt ) : interviewshow_text( '按公司浏览北美技术面试经验、笔试题解和求职指南。' );
			} );
		}
		return;
	}
	add_filter( 'option_date_format', static fn() => 'Y年n月j日' );
	add_filter( 'nav_menu_item_title', static fn( $label ) => 'Blog' === $label ? '案例分享' : $label, 50 );
} );

add_action( 'wp', static function () {
	if ( is_admin() || is_feed() || is_embed() || wp_is_json_request() || ! is_interview_show() ) {
		return;
	}

	add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_google_ads_tag' );

	if ( function_exists( __NAMESPACE__ . '\\register_article_features' ) ) {
		register_article_features();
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
		$term = get_queried_object();
		$copy = array(
			'oa'    => array( 'OA 在线笔试题解', '按公司查看笔试题型、解题思路、边界条件和时间安排。' ),
			'vo'    => array( 'VO 技术面试经验', '从技术电话面试到终面，了解各轮编程、系统设计和行为面试的考查重点。' ),
			'guide' => array( '求职指南', '了解北美技术岗位的求职流程和面试准备方法。' ),
			'news'  => array( '海外求职动态', '查看海外科技岗位、招聘流程与求职准备的最新动态。' ),
		);
		list( $title, $intro ) = $copy[ $term->slug ] ?? array( $term->name, '浏览本分类的文章。' );
		$number = (int) get_query_var( 'paged' );
		$suffix = $number > 1 ? ' · ' . $number : '';
		if ( 'zh_CN' === get_locale() ) {
			add_filter( 'aioseo_title', static fn() => $title . $suffix . ' - ' . SHOW_BRAND );
			add_filter( 'aioseo_description', static fn() => $intro );
		}
		if ( is_category( 1 ) || empty( $GLOBALS['wp_query']->posts ) ) {
			add_filter( 'aioseo_robots_meta', static fn( $attributes ) => array_merge( $attributes, array( 'noindex' => 'noindex' ) ) );
		} elseif ( $number > 1 && get_option( 'blog_public' ) ) {
			add_filter( 'aioseo_robots_meta', static fn( $attributes ) => array_diff_key( $attributes, array( 'noindex' => 1, 'nofollow' => 1 ) ) );
		}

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
