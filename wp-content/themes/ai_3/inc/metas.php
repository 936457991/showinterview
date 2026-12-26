<?php

function pk_metas_get_async_view_id()
{
    // If post views are hidden, do not emit async view metas (avoid extra AJAX request).
    if (pk_is_checked('hide_post_views')) {
        return null;
    }
    if (pk_is_checked('async_view') && (is_page() || is_single())) {
        return get_the_ID();
    }
    return null;
}

$headMetas = [
    'home' => home_url(),
    'vd_comment' => pk_is_checked('vd_comment'),
    'vd_gt_id' => pk_get_option('vd_gt_id'),
    'vd_type' => pk_get_option('vd_type', 'img'),
    'use_post_menu' => pk_is_checked('use_post_menu'),
    'is_single' => is_single(),
    'is_pjax' => pk_is_checked('page_ajax_load'),
    'main_lazy_img' => pk_is_checked('basic_img_lazy_z'),
    'link_blank_open' => pk_is_checked('link_blank_content'),
    'async_view_id' => pk_metas_get_async_view_id(),
    'mode_switch' => pk_is_checked('theme_mode_s'),
    // 图片灯箱预览：仅对正文区域生效（非正文页默认关闭，避免加载/初始化无意义）
    'off_img_viewer' => pk_is_checked('off_img_viewer') || !is_singular(),
    // 代码高亮：若页面没有代码块，则自动关闭（减少 JS 扫描 + 可配合按需加载 Prism CSS）
    'off_code_highlighting' => (function () {
        if (pk_is_checked('off_code_highlighting') || !is_singular()) {
            return true;
        }
        global $post;
        if (!$post || empty($post->post_content)) {
            return true;
        }
        // Use cached helper (defined in inc/init.php) to avoid duplicate scans.
        if (function_exists('pk_post_has_code_blocks')) {
            return !pk_post_has_code_blocks($post);
        }
        $content = $post->post_content;
        return !preg_match('/<pre\\b|<code\\b|language-|wp-block-code|wp-block-preformatted|line-numbers/i', $content);
    })(),
];
if($headMetas['async_view_id']){
    $headMetas['async_view_generate_time'] = time();
}
?>
<script data-instant>var puock_metas =<?php echo json_encode($headMetas) ?>;</script>
