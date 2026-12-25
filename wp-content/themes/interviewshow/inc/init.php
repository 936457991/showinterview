<?php

add_action('after_setup_theme', 'deel_setup');
function deel_setup()
{
    //去除头部冗余代码
    remove_action('wp_head', 'feed_links_extra', 3);
    remove_action('wp_head', 'feed_links', 2, 1);
    remove_action('wp_head', 'rsd_link');//移除离线编辑器开放接口
    remove_action('wp_head', 'wlwmanifest_link');//移除离线编辑器开放接口
    remove_action('wp_head', 'index_rel_link');//本页链接
    remove_action('wp_head', 'parent_post_rel_link');//清除前后文信息
    remove_action('wp_head', 'start_post_rel_link');//清除前后文信息
    remove_action('wp_head', 'adjacent_posts_rel_link_wp_head');
    remove_action('wp_head', 'wp_generator');//移除WordPress版本号
    remove_action('wp_head', 'wp_shortlink_wp_head', 10, 0);//本页短链接

    add_filter('embed_oembed_discover', '__return_false');
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('wp_head', 'wp_oembed_add_host_js');
    remove_filter('pre_oembed_result', 'wp_filter_pre_oembed_result', 10);

    // 屏蔽 REST API
    if (pk_is_checked('close_rest_api')) {
        add_filter('rest_enabled', '__return_false');
        add_filter('rest_jsonp_enabled', '__return_false');
        add_filter('rest_authentication_errors', function ($access) {
            return new WP_Error('rest_cannot_access', 'REST API已经被关闭，请打开后再进行尝试', array('status' => 403));
        });
    }

    if(pk_is_checked('close_xmlrpc')){
        add_filter('xmlrpc_enabled', '__return_false');
    }

    // 移除头部 wp-json 标签和 HTTP header 中的 link
    remove_action('wp_head', 'rest_output_link_wp_head', 10);
    remove_action('template_redirect', 'rest_output_link_header', 11);

    //清除wp_footer带入的embed.min.js
    function git_deregister_embed_script()
    {
        wp_deregister_script('wp-embed');
    }

    add_action('wp_footer', 'git_deregister_embed_script');

    // 禁止 s.w.org
    function git_remove_dns_prefetch($hints, $relation_type)
    {
        if ('dns-prefetch' === $relation_type) {
            return array_diff(wp_dependencies_unique_hosts(), $hints);
        }
        return $hints;
    }

    add_filter('wp_resource_hints', 'git_remove_dns_prefetch', 10, 2);

    // Add safe hints for the configured static origin (improves connection setup time on CDN mode)
    add_filter('wp_resource_hints', function ($hints, $relation_type) {
        if (!in_array($relation_type, ['dns-prefetch', 'preconnect'], true)) {
            return $hints;
        }
        $static = pk_get_static_url();
        if (empty($static)) return $hints;
        $host = wp_parse_url($static, PHP_URL_HOST);
        if (empty($host)) return $hints;
        $origin = wp_parse_url($static, PHP_URL_SCHEME) . '://' . $host;
        if ($relation_type === 'dns-prefetch') {
            if (!in_array($host, $hints, true)) $hints[] = $host;
            return $hints;
        }
        // preconnect wants full origin
        if (!in_array($origin, $hints, true)) $hints[] = $origin;
        return $hints;
    }, 20, 2);

    //去除部分默认小工具
    function unregister_d_widget()
    {
        unregister_widget('WP_Widget_Search');
        unregister_widget('WP_Widget_Recent_Comments');
        unregister_widget('WP_Widget_Tag_Cloud');
        unregister_widget('WP_Nav_Menu_Widget');
    }

    add_action('widgets_init', 'unregister_d_widget');
    //分类，标签描述添加图片
    remove_filter('pre_term_description', 'wp_filter_kses');
    remove_filter('pre_link_description', 'wp_filter_kses');
    remove_filter('pre_link_notes', 'wp_filter_kses');
    remove_filter('term_description', 'wp_kses_data');
    //添加主题特性
    add_theme_support('post-thumbnails');//缩略图设置
    add_theme_support('post-formats', array('aside'));//增加文章形式
    // 让 WordPress 在 wp_head() 自动输出 <title>（避免缺失/重复）
    add_theme_support('title-tag');
    add_theme_support('custom-background', array(
            'default-repeat' => 'repeat',
            'default-position-x' => 'left',
            'default-position-y' => 'top',
            'default-size' => 'auto',
            'default-attachment' => 'fixed'
        )
    );
    //屏蔽顶部工具栏
    add_filter('show_admin_bar', '__return_false');
    // 友情链接扩展
    add_filter('pre_option_link_manager_enabled', '__return_true');
    //评论回复邮件通知
//    add_action('comment_post', 'comment_mail_notify');
    //自动勾选评论回复邮件通知，不勾选则注释掉
//    add_action('comment_form', 'deel_add_checkbox');
    //移除自动保存和修订版本
    add_action('wp_print_scripts', 'disable_autosave');
    function disable_autosave()
    {
        wp_deregister_script('autosave');
    }

    add_filter('wp_revisions_to_keep', 'specs_wp_revisions_to_keep', 10, 2);
    function specs_wp_revisions_to_keep($num, $post)
    {
        return 0;
    }
}

// AIOSEO removes core robots filters when it takes over the head.
add_filter('wp_robots', static function ($robots) {
    return is_404() ? wp_robots_no_robots($robots) : $robots;
});

/**
 * AIOSEO renders at priority 1 and removes core's single-page canonical.
 * Keep the core tag and theme metadata only when AIOSEO did not render.
 */
function pk_fallback_canonical_url() {
    if (is_singular()) {
        return wp_get_canonical_url(get_queried_object_id()) ?: '';
    }
    if (!is_home() && !is_archive()) {
        return '';
    }
    $link = get_pagenum_link(max(1, (int) get_query_var('paged')), false);
    // Preserve routing parameters on sites without pretty permalinks.
    return get_option('permalink_structure') ? strtok($link, '?') : $link;
}

add_action('wp_head', function () {
    if (is_admin() || did_filter('aioseo_meta_views') || is_404() || is_search() || is_preview()) {
        return;
    }
    if (!is_singular()) {
        $canonical = pk_fallback_canonical_url();
        if ($canonical) {
            echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
        }
    }
    if (pk_is_checked('seo_open', true)) {
        get_template_part('inc/seo');
    }
}, 5);

/**
 * Disable the emoji's
 */
function pk_disable_emojis()
{
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    add_filter('tiny_mce_plugins', 'pk_disable_emojis_tinymce');
}

add_action('init', 'pk_disable_emojis');
/**
 * Filter function used to remove the tinymce emoji plugin.
 */
function pk_disable_emojis_tinymce($plugins)
{
    if (is_array($plugins)) {
        return array_diff($plugins, array('wpemoji'));
    } else {
        return array();
    }
}

//开启支持
add_theme_support('custom-background');

add_action('init', array(\Puock\Theme\classes\meta\PuockAbsMeta::class, 'load'));

$pk_right_slug = 'PGRpdiBjbGFzcz0iZnMxMiBtdDEwIGMtc3ViIj4NCiAgICAgICAgICAgICAgICA8c3Bhbj4NCiAgICAgICAgICAgICAgICAgICAgPGkgY2xhc3M9ImZhLWJyYW5kcyBmYS13b3JkcHJlc3MiPjwvaT4mbmJzcDtUaGVtZSBieSA8YSB0YXJnZXQ9Il9ibGFuayIgY2xhc3M9ImMtc3ViIiB0aXRsZT0iUHVvY2sgdntQVU9DS19WRVJTSU9OfSINCiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICBocmVmPSJodHRwczovL2dpdGh1Yi5jb20vTGljb3kvd29yZHByZXNzLXRoZW1lLXB1b2NrIj5QdW9jazwvYT4NCiAgICAgICAgICAgICAgICA8L3NwYW4+DQogICAgICAgICAgICA8L2Rpdj4=';

function pk_env_check()
{
    $php_version = phpversion();
    $last_version = '7.4';
    $content = [];
    if (version_compare($php_version, $last_version, '<')) {
        $content[] = '<p>您正在使用过时的PHP版本<code>' . $php_version . '</code>，Interview Show 主题需要PHP版本大于<code>' . $last_version . '</code>才能完整使用全部功能，请升级PHP版本。</p>';
    }
    $need_ext = ['gd'];
    $not_ext = [];
    foreach ($need_ext as $ext) {
        if (!extension_loaded($ext)) {
            $not_ext[] = '<code>' . $ext . '</code>';
        }
    }
    if (count($not_ext) > 0) {
        $content[] = '<p>您的PHP缺少扩展' . implode(', ', $not_ext) . '，缺少这些扩展可能导致部分功能无法使用，请及时安装这些扩展。</p>';
    }
    if (!empty($content)) {
        echo '<div class="error">' . (join('', $content)) . '</div>';
    }
}

add_action('admin_notices', 'pk_env_check');

/**
 * Best-effort: detect whether the current singular post content contains code blocks.
 * Cached per-request (and per-post ID) to avoid duplicate regex scans.
 */
function pk_post_has_code_blocks($postObj = null): bool
{
    static $cacheById = [];
    if ($postObj === null) {
        global $post;
        $postObj = $post ?? null;
    }
    if (!$postObj || empty($postObj->ID)) {
        return false;
    }
    $id = (int)$postObj->ID;
    if (array_key_exists($id, $cacheById)) {
        return (bool)$cacheById[$id];
    }
    $content = $postObj->post_content ?? '';
    if ($content === '') {
        $cacheById[$id] = false;
        return false;
    }
    // HTML code blocks + common Gutenberg classes.
    $cacheById[$id] = (bool)preg_match('/<pre\\b|<code\\b|language-|wp-block-code|wp-block-preformatted|line-numbers/i', $content);
    return (bool)$cacheById[$id];
}

/**
 * Return true if current singular content likely contains code blocks that need Prism CSS.
 */
function pk_should_enqueue_prism_css(): bool
{
    if (pk_is_checked('off_code_highlighting')) {
        return false;
    }
    if (!is_singular()) {
        return false;
    }
    global $post;
    return pk_post_has_code_blocks($post);
}

/**
 * Return true if we should load Viewer.css for image lightbox.
 */
function pk_should_enqueue_viewer_css(): bool
{
    if (pk_is_checked('off_img_viewer')) {
        return false;
    }
    // Viewer is only used on singular content blocks (.entry-content).
    return is_singular();
}

/**
 * Reduce uploaded image derivatives.
 *
 * WordPress normally creates several intermediate files for each upload
 * (thumbnail, medium, medium_large, large, 1536x1536, 2048x2048, plus plugin sizes).
 * The theme renders cards via on-demand image URL transforms, so these large
 * responsive derivatives are mostly redundant for this site.
 */
function pk_reduce_generated_image_sizes(array $sizes): array
{
    unset($sizes['medium_large'], $sizes['1536x1536'], $sizes['2048x2048']);
    return $sizes;
}

add_filter('intermediate_image_sizes_advanced', 'pk_reduce_generated_image_sizes', 20);
add_filter('jpeg_quality', static function () {
    return 82;
});
add_filter('wp_editor_set_quality', static function () {
    return 82;
});

function pk_admin_register_assets()
{
    wp_enqueue_style('puock-strawberry-icon-admin', pk_get_static_url() . '/assets/libs/strawberry-icon.css', [], PUOCK_CUR_VER_STR);
    wp_enqueue_script('puock-admin', pk_get_static_url() . '/assets/dist/js/admin.min.js', [], PUOCK_CUR_VER_STR, true);
}

add_action('admin_enqueue_scripts', 'pk_admin_register_assets');

function pk_init_register_assets()
{
    // Frontend only.
    wp_register_script('jquery', pk_get_static_url() . '/assets/libs/jquery.min.js', [], PUOCK_CUR_VER_STR);
    wp_enqueue_script('jquery');

    // --- CSS: split vendor libs for on-demand loading ---
    $boot_custom = get_template_directory() . '/assets/libs/basic/bootstrap/bootstrap.custom.min.css';
    $boot_css = file_exists($boot_custom)
        ? pk_get_static_url() . '/assets/libs/basic/bootstrap/bootstrap.custom.min.css'
        : pk_get_static_url() . '/assets/libs/basic/bootstrap/bootstrap.min.css';

    // Base vendor styles that are used globally by the theme:
    wp_enqueue_style('puock-bootstrap', $boot_css, [], PUOCK_CUR_VER_STR);
    wp_enqueue_style('puock-ripple', pk_get_static_url() . '/assets/libs/basic/ripple/ripple.min.css', ['puock-bootstrap'], PUOCK_CUR_VER_STR);
    wp_enqueue_style('puock-toastify', pk_get_static_url() . '/assets/libs/basic/toastify/toastify.css', ['puock-bootstrap'], PUOCK_CUR_VER_STR);

    // On-demand vendor styles:
    if (pk_should_enqueue_viewer_css()) {
        wp_enqueue_style('puock-viewer', pk_get_static_url() . '/assets/libs/basic/viewer/viewer.min.css', ['puock-bootstrap'], PUOCK_CUR_VER_STR);
    }
    if (pk_should_enqueue_prism_css()) {
        wp_enqueue_style('puock-prism', pk_get_static_url() . '/assets/dist/style/prism-combined.min.css', ['puock-bootstrap'], PUOCK_CUR_VER_STR);
    }

    // Theme styles
    wp_enqueue_style('puock-svg-icons', pk_get_static_url() . '/assets/css/svg-icons.css', [], PUOCK_CUR_VER_STR);
    wp_enqueue_style('puock-animations', pk_get_static_url() . '/assets/css/animations.css', [], PUOCK_CUR_VER_STR);
    wp_enqueue_style('puock', pk_get_static_url() . '/assets/dist/style/style.min.css', ['puock-bootstrap'], PUOCK_CUR_VER_STR);
    // Custom enhancement assets should always load from the active theme directory (avoid 404 when static origin is CDN)
    $pk_theme_uri = get_template_directory_uri();
    // Cache-busting for custom assets: bump this suffix when you update custom CSS/JS.
    // (User-requested: do NOT use filemtime())
    // Bump this suffix to bust caches when you update custom CSS/JS.
    $pk_custom_assets_ver = PUOCK_CUR_VER_STR . '.27';
    // Small, safe UI overrides (modern typography + cards/buttons)
    wp_enqueue_style('puock-beautify', $pk_theme_uri . '/assets/css/beautify.css', ['puock'], $pk_custom_assets_ver);
    // Add a bit of color (optional)
    if (pk_is_checked('style_colorful', true)) {
        wp_enqueue_style('puock-colorful', $pk_theme_uri . '/assets/css/colorful.css', ['puock-beautify'], $pk_custom_assets_ver);
    }

    // JS (kept as-is)
    wp_enqueue_script('puock-libs', pk_get_static_url() . '/assets/dist/js/libs.min.js', [], PUOCK_CUR_VER_STR, true);
    wp_enqueue_script('puock-layer', pk_get_static_url() . '/assets/libs/layer/layer.js', [], PUOCK_CUR_VER_STR, true);
    wp_enqueue_script('puock-spark-md5', pk_get_static_url() . '/assets/libs/spark-md5.min.js', [], PUOCK_CUR_VER_STR, true);
    if (pk_is_checked('dplayer')) {
        wp_enqueue_style('puock-dplayer', pk_get_static_url() . '/assets/libs/dplayer/DPlayer.min.css', ['puock'], PUOCK_CUR_VER_STR);
        wp_enqueue_script('puock-dplayer', pk_get_static_url() . '/assets/libs/dplayer/DPlayer.min.js', ['puock-libs'], PUOCK_CUR_VER_STR, true);
    }
    if (pk_get_option('vd_type') === 'gt') {
        wp_enqueue_script('puock-gt4', pk_get_static_url() . '/assets/libs/gt4.js', [], PUOCK_CUR_VER_STR, true);
    }
    wp_enqueue_script('puock', pk_get_static_url() . '/assets/dist/js/puock.min.js', array('puock-libs'), PUOCK_CUR_VER_STR, true);
    // Language menu: click-to-pin open + outside click to close (helps hover-gap + mobile)
    wp_enqueue_script('puock-lang-menu', $pk_theme_uri . '/assets/js/lang-menu.js', [], $pk_custom_assets_ver, true);
    // Fireworks effect (optional, lightweight; respects prefers-reduced-motion in JS)
    if (pk_is_checked('style_fireworks', true)) {
        wp_enqueue_script('puock-fireworks', $pk_theme_uri . '/assets/js/fireworks.js', [], $pk_custom_assets_ver, true);
    }

    // 加载全站黑白样式
    if (pk_is_checked('grey')) {
        wp_add_inline_style('puock', 'html {
            filter: grayscale(100%);
            -webkit-filter: grayscale(100%);
            -moz-filter: grayscale(100%);
            -o-filter: grayscale(100%);
        }');
    }

    // 加载自定义主题色
    if (!empty(pk_get_option('style_color_primary'))) {
        wp_add_inline_style('puock', 'body{--pk-c-primary:' . pk_get_option('style_color_primary') . '}');
    }

    // 加载头部样式
    wp_add_inline_style('puock', pk_head_style_var());

    // 右侧导航栏宽度（桌面端，CSS 变量，可在后台“全局设置”调整）
    $nav_right_width = intval(pk_get_option('nav_right_width', 180));
    // Clamp to a safe range to avoid overly wide sidebar.
    if ($nav_right_width < 180) $nav_right_width = 180;
    if ($nav_right_width > 220) $nav_right_width = 220;
    wp_add_inline_style('puock', ':root{--pk-nav-w:' . $nav_right_width . 'px;}');

    // 全宽布局（移除侧边栏后的兜底样式）
    wp_add_inline_style('puock', '
        /* Full-width layout (sidebar removed) */
        #sidebar{display:none!important;}
        .post-main-size{display:none!important;}
    ');

    // 右下角工具按钮：图标更大一点（搜索/主题切换/上下滚动一致）
    wp_add_inline_style('puock', '
        #rb-float-actions{z-index:3001;}
        #rb-float-actions .p-block{
            width: 44px;
            height: 44px;
            font-size: 20px;
        }
        #rb-float-actions .p-block .pk-icon{
            width: 1.15em;
            height: 1.15em;
        }
    ');

    // 右侧导航（桌面端）：把顶部导航变为右侧固定竖向导航
    wp_add_inline_style('puock', '
        /* Right-side vertical navigation (desktop) */
        @media (min-width: 992px){
            /* reserve space for right nav */
            body{padding-right: var(--pk-nav-w);}

            /* keep floating actions visible (move left of right sidebar nav) */
            #rb-float-actions{right: calc(var(--pk-nav-w) + 10px); z-index:3001;}

            /* hide header quick icons (use floating actions instead) */
            #header .mobile-menus,
            #header .search-modal-btn,
            #header .colorMode{display:none!important;}

            /* header -> fixed right sidebar */
            #header-box{display:none!important;}
            #header{
                position:fixed;
                top:0;
                right:0;
                width:var(--pk-nav-w);
                height:100vh;
                z-index:1030;
                background:var(--pk-bg-box);
                border-left:1px solid var(--pk-c-border);
                /* allow flyout submenu to the left while keeping vertical scroll */
                overflow-y:auto;
                overflow-x:visible;
            }

            #header > .navbar{
                height:100%;
                background:transparent!important;
                box-shadow:none!important;
                /* override theme global `.navbar { position: fixed; width: 100%; }` */
                position:static!important;
                width:100%!important;
            }

            #header .navbar > .container{
                height:100%;
                display:flex;
                flex-direction:column;
                align-items:center;
                justify-content:flex-start;
                gap:14px;
                padding-top:16px;
                padding-bottom:16px;
                width:100%!important;
                max-width:none!important;
                margin:0!important;
                padding-left:12px!important;
                padding-right:12px!important;
            }

            /* logo */
            #header #logo{margin-right:0;}
            #header .txt-logo{display:inline-block;}

            /* menu vertical */
            #header .puock-links{display:block!important;}
            #header #menus{width:100%;}
            #header #menus ul{
                display:flex;
                flex-direction:column;
                align-items:center;
                gap:6px;
            }
            #header #menus li{flex-shrink:0;}
            #header #menus a{
                display:block;
                padding:10px 12px;
                border-radius:8px;
            }
            /* center nav items horizontally */
            #header #menus ul > li > a{
                justify-content:center;
            }
            #header #menus a:hover{
                background:var(--pk-bg-box-content);
            }

            /* dropdown/sub-menu: fly out to the LEFT (do not push nav items down) */
            #header #menus{height:auto!important;}
            #header #menus > ul > li:after{display:none!important;}
            #header #menus ul > li{
                height:auto!important;
                line-height:normal!important;
                display:block!important;
                position:relative;
            }
            #header #menus ul > li > a{
                width:100%;
                display:flex;
                align-items:center;
                justify-content:space-between;
                gap:10px;
            }
            #header #menus .menu-sub-icon{transform:rotate(-90deg);}
            #header #menus ul > li:hover .menu-sub-icon,
            #header #menus ul > li.menu-current .menu-sub-icon{transform:rotate(0deg);}

            /* add caret for items that have children (e.g. language switcher) */
            #header #menus li.menu-item-has-children > a:after,
            #header #menus li.page_item_has_children > a:after{
                content:"›";
                opacity:.7;
                font-size:18px;
                line-height:1;
                transform:rotate(180deg);
            }
            #header #menus .sub-menu{
                display:none;
                position:absolute!important;
                top:0!important;
                right:100%!important;
                left:auto!important;
                width:min(260px, calc(100vw - var(--pk-nav-w) - 40px))!important;
                max-width:min(260px, calc(100vw - var(--pk-nav-w) - 40px))!important;
                max-height:70vh;
                overflow-y:auto;
                overflow-x:hidden;
                padding:10px!important;
                border-radius:12px!important;
                box-shadow:0 10px 28px rgba(0,0,0,.12)!important;
                background:var(--pk-bg-box)!important;
                z-index:4000;
            }
            /* language submenu: fixed position centered vertically on screen */
            #header #menus li.lang-item > .sub-menu,
            #header #menus #menu-item-733 > .sub-menu{
                position:fixed!important;
                right:calc(var(--pk-nav-w) + 20px)!important;
                left:auto!important;
                top:50%!important;
                bottom:auto!important;
                transform:translateY(-50%)!important;
                z-index:9999!important;
                /* ensure visibility with stronger shadow and border */
                box-shadow:0 12px 32px rgba(0,0,0,.2), 0 0 1px rgba(0,0,0,.3)!important;
                border:1px solid var(--pk-c-border)!important;
            }
            /* hover bridge: keep submenu open when moving mouse across the edge */
            #header #menus .sub-menu:before{
                content:"";
                position:absolute;
                top:0;
                right:-16px;
                width:16px;
                height:100%;
                background:transparent;
            }
            #header #menus li:hover > .sub-menu,
            #header #menus li:focus-within > .sub-menu,
            #header #menus li > .sub-menu:hover{display:block;}
            #header #menus ul > li > a:focus{outline:none;}
            #header #menus .sub-menu li{
                display:block!important;
                text-align:left!important;
                margin:0!important;
                height:auto!important;
                line-height:normal!important;
                border-radius:10px;
            }
            #header #menus .sub-menu li a{
                width:100%;
                display:flex;
                align-items:center;
                justify-content:flex-start;
                gap:10px;
                padding:10px 12px;
                border-radius:10px;
                /* prevent color flashing due to global transitions */
                transition:none!important;
            }
            /* some language switchers render current language as <span> instead of <a> */
            #header #menus .sub-menu li > span{
                width:100%;
                display:flex;
                align-items:center;
                justify-content:flex-start;
                gap:10px;
                padding:10px 12px;
                border-radius:10px;
                transition:none!important;
            }
            #header #menus .sub-menu li:hover,
            #header #menus .sub-menu li.menu-current{
                background-color: var(--pk-c-primary);
            }
            #header #menus .sub-menu li:hover a,
            #header #menus .sub-menu li.menu-current a{
                color: var(--pk-c-light) !important;
            }
            #header #menus .sub-menu li:hover > span,
            #header #menus .sub-menu li.menu-current > span{
                color: var(--pk-c-light) !important;
            }

            /* language switcher: keep BLACK text in LIGHT mode even when hovered/selected */
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item:hover,
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item.menu-current,
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item.current-lang{
                background: var(--pk-bg-box-content) !important;
            }
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item:hover a,
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item.menu-current a,
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item.current-lang a{
                color: var(--pk-c-font) !important;
            }
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item:hover > span,
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item.menu-current > span,
            body:not(.puock-dark) #header #menus .sub-menu li.lang-item.current-lang > span{
                color: var(--pk-c-font) !important;
            }

            /* current language / current menu item should stay readable on light background */
            #header #menus .sub-menu li.current-lang,
            #header #menus .sub-menu li.current-menu-item,
            #header #menus .sub-menu li.current_page_item{
                /* stable selection background (dark-mode friendly) */
                background: rgba(0,0,0,.03);
            }
            #header #menus .sub-menu li.current-lang a,
            #header #menus .sub-menu li.current-menu-item a,
            #header #menus .sub-menu li.current_page_item a{
                color: var(--pk-c-primary) !important;
            }
            body.puock-dark #header #menus .sub-menu li.current-lang,
            body.puock-dark #header #menus .sub-menu li.current-menu-item,
            body.puock-dark #header #menus .sub-menu li.current_page_item{
                background: rgba(255,255,255,.06);
            }
            /* hover should still win */
            #header #menus .sub-menu li.current-lang:hover,
            #header #menus .sub-menu li.current-menu-item:hover,
            #header #menus .sub-menu li.current_page_item:hover{
                background-color: var(--pk-c-primary);
            }
            #header #menus .sub-menu li.current-lang:hover a,
            #header #menus .sub-menu li.current-menu-item:hover a,
            #header #menus .sub-menu li.current_page_item:hover a{
                color: var(--pk-c-light) !important;
            }
        }
    ');

    // 加载自定义样式
    if (!empty(pk_get_option('css_code_header', ''))) {
        wp_add_inline_style('puock', pk_get_option('css_code_header', ''));
    }
}

add_action('wp_enqueue_scripts', 'pk_init_register_assets');

add_filter('script_loader_tag', 'pk_assets_scr_handle', 10, 3);
add_filter('style_loader_tag', 'pk_assets_href_handle', 10, 3);
function pk_assets_scr_handle($tag, $handle, $source)
{
    if (strpos($handle, 'puock') === 0 && strpos($source,'instant=true')===false)
    {
        $tag = str_replace(' src', ' data-no-instant src', $tag);
    }
    return $tag;
}

function pk_assets_href_handle($tag, $handle, $source)
{
    if (strpos($handle, 'puock') === 0 && strpos($source,'instant=true')===false) {
        $tag = str_replace(' href', ' data-no-instant href', $tag);
    }
    return $tag;
}

function pk_dequeue_jquery_migrate( $scripts ) {
    if ( ! is_admin() && ! empty( $scripts->registered['jquery'] ) ) {
        $scripts->registered['jquery']->deps = array_diff(
            $scripts->registered['jquery']->deps,
            [ 'jquery-migrate' ]
        );
    }
}
add_action( 'wp_default_scripts', 'pk_dequeue_jquery_migrate' );
