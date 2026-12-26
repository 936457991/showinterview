<?php
// This comparison UI and title index are restricted to the local design preview.
if (!defined('ABSPATH') || wp_get_environment_type() !== 'local') return;
$query = [
    'numberposts' => -1,
    'post_type' => 'post',
    'post_status' => 'publish',
    'has_password' => false,
    'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
    'update_post_meta_cache' => false,
    'update_post_term_cache' => false,
];
if (is_category()) $query['cat'] = get_queried_object_id();
$index = [];
foreach (get_posts($query) as $item) {
    $index[] = [
        html_entity_decode(wp_strip_all_tags($item->post_title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        get_permalink($item),
        substr($item->post_date, 0, 10),
    ];
}
?>
<script type="application/json" id="case-index"><?php echo wp_json_encode($index, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
<nav class="edition-picker" aria-label="本地博客排版预览" hidden>
    <span>本地预览</span>
    <a href="#original">现版</a>
    <a href="#a">A <span>精选大卡</span></a>
    <a href="#b">B <span>紧凑双栏</span></a>
    <a href="#c">C <span>公司目录</span></a>
</nav>
