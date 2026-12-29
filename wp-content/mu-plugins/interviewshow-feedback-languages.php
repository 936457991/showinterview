<?php
/**
 * Plugin Name: Interview Show — link student feedback translations
 * Description: One-time Polylang import for the existing feedback page and its two missing menus.
 */
namespace InterviewShow\Feedback;

defined('ABSPATH') || exit;

const JOB = 'interviewshow_feedback_languages_v1';
const COPY_FILE = ABSPATH . 'tools/student-feedback/translations.php';

function target() {
    return !is_multisite() && wp_get_environment_type() === 'production'
        && untrailingslashit(get_option('home')) === 'https://interviewshow.com'
        && get_stylesheet() === 'interviewshow' && is_readable(COPY_FILE)
        && function_exists('pll_default_language') && pll_default_language() === 'zh';
}

add_action('wp_loaded', static function () {
    if (get_option(JOB) || !target() || wp_next_scheduled(JOB)) return;
    wp_schedule_single_event(time(), JOB);
});

function check($value, $step) {
    if (!$value || is_wp_error($value)) throw new \RuntimeException($step);
    return $value;
}

function prepare($source) {
    $copy = require COPY_FILE;
    // Do not copy an obsolete top-level divider into either new page.
    $blocks = parse_blocks($source->post_content);
    $content = serialize_blocks(array_filter($blocks, static fn($block) =>
        $block['blockName'] !== 'core/heading' || wp_strip_all_tags($block['innerHTML'], true) !== '求职辅导情景模拟'
    ));
    foreach ($copy as $text => $pair) {
        check(str_contains($content, $text), 'Source changed');
    }
    $menus = PLL()->options['nav_menus'][get_stylesheet()]['primary'] ?? [];
    $uris = get_option('permalink-manager-uris', []);
    $pages = [];
    foreach ([
        'zh-tw' => [0, 'student-feedback-tw', '輔導回饋', '輔導回饋', '聯絡我們'],
        'en' => [1, 'student-stories', 'Student Feedback', 'Feedback', 'Contact'],
    ] as $language => [$column, $slug, $title, $label, $last]) {
        check(in_array($language, pll_languages_list(), true) && !pll_get_post($source->ID, $language), "Translation $language");
        check(!get_page_by_path($slug, OBJECT, ['page']) && !in_array("$language/$slug", $uris, true), "Slug $slug");
        $menu = check($menus[$language] ?? 0, "Menu $language");
        $items = wp_get_nav_menu_items($menu);
        check(is_array($items) && count($items) === 4 && $items[3]->title === $last && $items[3]->object === 'page'
            && pll_get_post_language($items[3]->object_id) === $language, "Contact $language");
        $contact = $items[3]->ID;
        $position = (int) get_post_field('menu_order', $contact);
        $map = array_map(static fn($pair) => $pair[$column], $copy);
        $body = wp_kses_post(strtr($content, $map));
        check(substr_count($body, '<article ') === 12 && substr_count($body, '<summary>') === 12
            && substr_count($body, '<img ') === 24 && ($language !== 'en' || !preg_match('/\p{Han}/u', $body)), "Cards $language");
        $pages[$language] = compact('slug', 'title', 'label', 'body', 'menu', 'contact', 'position');
    }
    return $pages;
}

add_action(JOB, static function () {
    if (!wp_doing_cron() || !target() || !add_option(JOB, 'running')) return;
    try {
        $source = get_page_by_path('student-feedback', OBJECT, ['page']);
        check($source && $source->ID === 1701 && $source->post_status === 'publish' && !$source->post_password
            && $source->post_title === '辅助反馈' && pll_get_post_language($source->ID) === 'zh'
            && get_page_template_slug($source) === 'page-student-feedback.php', 'Source');
        $pages = prepare($source);
        $group = pll_get_post_translations($source->ID) + ['zh' => $source->ID];
        foreach ($pages as $lang => $page) {
            $id = check(wp_insert_post(wp_slash([
                'post_type' => 'page', 'post_status' => 'draft', 'post_author' => $source->post_author,
                'post_name' => $page['slug'], 'post_title' => $page['title'], 'post_content' => $page['body'],
                'comment_status' => 'closed', 'ping_status' => 'closed',
                'page_template' => 'page-student-feedback.php',
            ]), true), "Draft $lang");
            pll_set_post_language($id, $lang);
            $group[$lang] = $id;
            $draft = get_post($id);
            check($draft->post_content === $page['body'] && $draft->post_name === $page['slug']
                && get_page_template_slug($draft) === 'page-student-feedback.php'
                && pll_get_post_language($id) === $lang, "Validate $lang");
        }
        pll_save_post_translations($group);
        foreach ($pages as $lang => $page) {
            $id = $group[$lang];
            check((int) pll_get_post($source->ID, $lang) === $id, "Link $lang");
            wp_publish_post($id);
            check(get_post_status($id) === 'publish', "Publish $lang");
            // Make room immediately before the existing contact item, including on mobile.
            check(wp_update_post(['ID' => $page['contact'], 'menu_order' => $page['position'] + 1], true), "Order $lang");
            check(wp_update_nav_menu_item($page['menu'], 0, [
                'menu-item-title' => $page['label'], 'menu-item-object' => 'page',
                'menu-item-object-id' => $id, 'menu-item-position' => $page['position'],
                'menu-item-type' => 'post_type', 'menu-item-status' => 'publish',
            ]), "Navigation $lang");
        }
        update_option(JOB, 'complete');
        do_action('litespeed_purge_all');
    } catch (\Throwable $e) {
        update_option(JOB, 'stopped');
        error_log('Interview Show feedback: ' . $e->getMessage());
    }
});
