<?php

require_once __DIR__ . '/show-languages.php';

// LiteSpeed can remove every query string at priority 999. Restore only the
// version registered for our own assets, leaving CDN and plugin URLs alone.
function interviewshow_asset_version($src, $handle) {
    if (!$src || is_admin() || str_contains($src, '?') ||
        !preg_match('/^(?:puock(?:-|$)|show-|interviewshow-)/', $handle)) return $src;
    $registry = current_filter() === 'style_loader_src' ? wp_styles() : wp_scripts();
    $version = $registry->registered[$handle]->ver ?? null;
    return $version ? add_query_arg('ver', $version, $src) : $src;
}
add_filter('style_loader_src', 'interviewshow_asset_version', 1001, 2);
add_filter('script_loader_src', 'interviewshow_asset_version', 1001, 2);

if (is_readable(__DIR__ . '/show-services.php')) {
    require_once __DIR__ . '/show-services.php';
}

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
    // Plain inline <code> in an article needs only the base typography. Keep
    // Prism for preformatted blocks, explicit languages and pre-highlighted tokens.
    $cacheById[$id] = (bool)preg_match('/<pre\b|language-|lang-|wp-block-code|wp-block-preformatted|line-numbers|class=["\']token\b/i', $content)
        || (($postObj->post_type ?? '') !== 'post' && preg_match('/<code\b/i', $content));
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

/**
 * Let core inline small local styles within its shared byte budget. WordPress
 * keeps the external URL and dependency order when the budget is exhausted.
 */
function pk_enqueue_small_style($handle, $path, $deps, $origin, $version)
{
    wp_enqueue_style($handle, $origin . $path, $deps, $version);
    if ($origin === PUOCK_ABS_URI && !pk_is_checked('page_ajax_load')) {
        $file = get_template_directory() . $path;
        if (is_readable($file)) {
            wp_style_add_data($handle, 'path', $file);
        }
    }
}

function pk_init_register_assets()
{
    // Frontend only.
    // Use the WordPress alias and its dependency graph, including plugin dependencies.
    wp_enqueue_script('jquery');

    // Cache-busting for custom assets: bump this suffix when you update custom CSS/JS.
    // (User-requested: do NOT use filemtime())
    // Bump this suffix to bust caches when you update custom CSS/JS.
    $pk_custom_assets_ver = PUOCK_CUR_VER_STR . '.54';

    // --- CSS: split vendor libs for on-demand loading ---
    $boot_custom = get_template_directory() . '/assets/libs/basic/bootstrap/bootstrap.custom.min.css';
    $boot_css = file_exists($boot_custom)
        ? pk_get_static_url() . '/assets/libs/basic/bootstrap/bootstrap.custom.min.css'
        : pk_get_static_url() . '/assets/libs/basic/bootstrap/bootstrap.min.css';

    // Base vendor styles that are used globally by the theme:
    // Keep the full bundle available for custom templates and PJAX navigation.
    $public_css = '/assets/css/bootstrap-public.min.css';
    $feedback = is_page_template('page-student-feedback.php') || is_page('student-feedback');
    $public_layout = is_front_page() || is_home() || is_category() || is_search()
        || is_singular('post') || (is_page() && !is_page_template()) || $feedback;
    if ($public_layout && !pk_is_checked('page_ajax_load') && !file_exists($boot_custom)
        && is_readable(get_template_directory() . $public_css)) {
        $boot_css = get_template_directory_uri() . $public_css;
    }
    wp_enqueue_style('puock-bootstrap', $boot_css, [], $pk_custom_assets_ver);
    $static = pk_get_static_url();
    pk_enqueue_small_style('puock-ripple', '/assets/libs/basic/ripple/ripple.min.css', ['puock-bootstrap'], $static, PUOCK_CUR_VER_STR);
    pk_enqueue_small_style('puock-toastify', '/assets/libs/basic/toastify/toastify.css', ['puock-bootstrap'], $static, PUOCK_CUR_VER_STR);

    // On-demand vendor styles:
    $layout = function_exists('interviewshow_service_layout') ? interviewshow_service_layout() : '';
    if (!$layout && !$feedback && pk_should_enqueue_viewer_css()) {
        pk_enqueue_small_style('puock-viewer', '/assets/libs/basic/viewer/viewer.min.css', ['puock-bootstrap'], $static, PUOCK_CUR_VER_STR);
    }
    if (pk_should_enqueue_prism_css()) {
        pk_enqueue_small_style('puock-prism', '/assets/dist/style/prism-combined.min.css', ['puock-bootstrap'], $static, PUOCK_CUR_VER_STR);
    }

    // Theme styles
    pk_enqueue_small_style('puock-svg-icons', '/assets/css/svg-icons.css', [], $static, PUOCK_CUR_VER_STR);
    pk_enqueue_small_style('puock-animations', '/assets/css/animations.css', [], $static, PUOCK_CUR_VER_STR);
    wp_enqueue_style('puock', pk_get_static_url() . '/assets/dist/style/style.min.css', ['puock-bootstrap'], PUOCK_CUR_VER_STR);
    // Custom enhancement assets should always load from the active theme directory (avoid 404 when static origin is CDN)
    $pk_theme_uri = get_template_directory_uri();
    // Small, safe UI overrides (modern typography + cards/buttons)
    wp_enqueue_style('puock-beautify', $pk_theme_uri . '/assets/css/beautify.css', ['puock'], $pk_custom_assets_ver);
    if (function_exists('pll_current_language') && pll_current_language()) {
        wp_enqueue_script('show-languages', $pk_theme_uri . '/assets/js/show-languages.js', [], $pk_custom_assets_ver, true);
    }
    // Add a bit of color (optional)
    if (pk_is_checked('style_colorful', true)) {
        pk_enqueue_small_style('puock-colorful', '/assets/css/colorful.css', ['puock-beautify'], $pk_theme_uri, $pk_custom_assets_ver);
    }

    if (is_front_page() && is_page()) {
        wp_enqueue_style('show-front', $pk_theme_uri . '/assets/css/show-front.css', ['puock-beautify'], $pk_custom_assets_ver);
        wp_style_add_data('show-front', 'path', get_template_directory() . '/assets/css/show-front.css');
    }
    if (is_home() || is_archive() || is_search()) {
        wp_enqueue_style('show-blog', $pk_theme_uri . '/assets/css/show-blog.css', ['puock-beautify'], $pk_custom_assets_ver);
        if (wp_get_environment_type() === 'local' && !function_exists('pll_current_language') && ((is_home() && !is_front_page()) || is_category(['oa', 'vo', 'guide']))) {
            wp_enqueue_style('show-blog-preview', $pk_theme_uri . '/assets/css/show-blog-preview.css', ['show-blog'], $pk_custom_assets_ver);
            wp_enqueue_script('show-blog-preview', $pk_theme_uri . '/assets/js/show-blog-preview.js', [], $pk_custom_assets_ver, true);
        }
    }
    $contact = is_page() && !is_front_page() && !post_password_required() &&
        interviewshow_is_page(get_queried_object_id(), 'contactus');
    if ($contact || $layout) {
        // Build the contact card before its first paint instead of moving the
        // footer when a separate request completes. Other pages reuse the file.
        $card_script = get_template_directory() . '/assets/js/show-contact.js';
        if ($contact && !pk_is_checked('page_ajax_load') && is_readable($card_script)) {
            wp_register_script('interviewshow-contact', false, [], null, true);
            wp_enqueue_script('interviewshow-contact');
            wp_add_inline_script('interviewshow-contact', file_get_contents($card_script));
        } else {
            wp_enqueue_script('interviewshow-contact', $pk_theme_uri . '/assets/js/show-contact.js', [], $pk_custom_assets_ver, true);
        }
        wp_localize_script('interviewshow-contact', 'interviewShowContact', [
            'copy' => interviewshow_text('复制微信号'), 'copied' => interviewshow_text('已复制'),
            'manual' => interviewshow_text('请手动复制'), 'id' => interviewshow_text('微信号'),
            'email' => interviewshow_text('电子邮箱'), 'website' => interviewshow_text('官方网站'),
            'services' => interviewshow_text('服务介绍'), 'pricing' => interviewshow_text('查看服务与价格'),
            'pricingUrl' => interviewshow_page_url('services') . '#options',
            'contactHint' => interviewshow_text('添加时请注明目标岗位、面试轮次和时间。'),
        ]);
    }
    if ($contact) {
        // --show-mark is a relative URL resolved against the consuming stylesheet.
        wp_enqueue_style('interviewshow-contact', $pk_theme_uri . '/assets/css/show-contact.css', ['puock-beautify'], $pk_custom_assets_ver);
    }
    if ($layout) {
        $style = $layout === 'b' ? 'show-workbook' : 'show-coaching';
        wp_enqueue_style('show-services', $pk_theme_uri . '/assets/css/show-services.css', ['puock-beautify'], $pk_custom_assets_ver);
        wp_enqueue_style($style, $pk_theme_uri . '/assets/css/' . $style . '.css', ['show-services'], $pk_custom_assets_ver);
        wp_enqueue_script('show-services', $pk_theme_uri . '/assets/js/show-services.js', [], $pk_custom_assets_ver, true);
    }

    wp_enqueue_script('puock-libs', $static . '/assets/dist/js/libs.min.js', ['jquery'], $pk_custom_assets_ver, true);
    wp_enqueue_script('puock-layer', $static . '/assets/libs/layer/layer.js', ['jquery'], PUOCK_CUR_VER_STR, true);
    $theme_scripts = ['puock-libs', 'puock-layer'];
    // PJAX can navigate to a code article without reloading the page scripts.
    if (pk_should_enqueue_prism_css() || (pk_is_checked('page_ajax_load') && !pk_is_checked('off_code_highlighting'))) {
        wp_enqueue_script('puock-prism', $pk_theme_uri . '/assets/dist/js/prism-bundle.min.js', [], $pk_custom_assets_ver, true);
        $theme_scripts[] = 'puock-prism';
    }
    if (pk_is_checked('dplayer')) {
        wp_enqueue_style('puock-dplayer', pk_get_static_url() . '/assets/libs/dplayer/DPlayer.min.css', ['puock'], PUOCK_CUR_VER_STR);
        wp_enqueue_script('puock-dplayer', pk_get_static_url() . '/assets/libs/dplayer/DPlayer.min.js', ['puock-libs'], PUOCK_CUR_VER_STR, true);
    }
    if (pk_get_option('vd_type') === 'gt') {
        wp_enqueue_script('puock-gt4', pk_get_static_url() . '/assets/libs/gt4.js', [], PUOCK_CUR_VER_STR, true);
    }
    wp_enqueue_script('puock', $static . '/assets/dist/js/puock.min.js', $theme_scripts, $pk_custom_assets_ver, true);
    if (pk_is_checked('style_fireworks', false)) {
        wp_enqueue_script('puock-fireworks', $pk_theme_uri . '/assets/js/fireworks.js', [], $pk_custom_assets_ver . '.1', [
            'in_footer' => true, 'strategy' => 'defer', 'fetchpriority' => 'low',
        ]);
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

    // 加载自定义样式
    if (!empty(pk_get_option('css_code_header', ''))) {
        wp_add_inline_style('puock', pk_get_option('css_code_header', ''));
    }
}

add_action('wp_enqueue_scripts', 'pk_init_register_assets');

// Let WordPress promote dependencies back to the head or remove defer when
// another plugin requires synchronous execution. Preserve legacy inline users.
function interviewshow_frontend_scripts()
{
    if (is_admin() || is_user_logged_in() || is_preview() || is_customize_preview()
        || pk_is_checked('page_ajax_load') || pk_is_checked('dplayer')
        || (pk_is_checked('async_view') && !pk_is_checked('hide_post_views'))) {
        return;
    }
    $inline = pk_get_option('tj_code_header', '') . pk_get_option('tj_code_footer', '');
    if (preg_match('/jQuery|\$\s*\(/i', $inline)
        || (is_singular() && stripos((string) get_post_field('post_content', get_queried_object_id()), '<script') !== false)) {
        return;
    }

    foreach (['jquery', 'jquery-core', 'jquery-migrate'] as $handle) {
        wp_script_add_data($handle, 'group', 1);
    }
    foreach (['jquery-core', 'jquery-migrate', 'puock-libs', 'puock-layer', 'puock-prism', 'puock', 'interviewshow-code'] as $handle) {
        if (wp_script_is($handle, 'enqueued')) {
            wp_script_add_data($handle, 'strategy', 'defer');
        }
    }
}
add_action('wp_enqueue_scripts', 'interviewshow_frontend_scripts', 100);

// Layer loads theme/default/layer.css relative to its own script URL.
add_filter('litespeed_optimize_js_excludes', static function ($files) {
    $files[] = '/assets/libs/layer/layer.js';
    return $files;
});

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
