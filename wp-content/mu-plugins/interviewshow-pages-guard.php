<?php
/**
 * Plugin Name: Interview Show — keep the single-language site available during migration
 */
defined('ABSPATH') || exit;

add_filter('option_active_plugins', static function ($plugins) {
    if (!is_array($plugins) || untrailingslashit(get_option('home')) !== 'https://interviewshow.com') return $plugins;
    if (wp_doing_cron() && in_array(get_option('interviewshow_pages_v1'), ['languages','pages'], true)) return $plugins;
    return array_values(array_diff($plugins, ['polylang/polylang.php']));
}, 99);

// Expose only a fixed deployment health state, never PHP errors or database contents.
add_action('wp_loaded', static function () {
    if (headers_sent() || wp_doing_cron() || is_admin()) return;
    $phase = get_option('interviewshow_pages_v1');
    $status = in_array($phase, ['languages','pages','complete','stopped'],true) ? $phase : 'waiting';
    if ($phase === 'stopped') {
        $failure = get_option('interviewshow_pages_v1_error','');
        foreach (['source','menu','Language','slug','draft','installation','Activate','assignment','locale','settings','markup','Schedule','translation group','path taken','default language'] as $label) {
            if (stripos($failure, $label) !== false) {
                $status .= '-'.str_replace(' ','-',strtolower($label));
                break;
            }
        }
    }
    if (get_option('interviewshow_pages_v1_lock')) $status .= '-running';
    if (wp_next_scheduled('interviewshow_pages_v1')) $status .= '-queued';
    header('X-InterviewShow-Release: '.$status);
}, 99);

// Keep the original posts index while Polylang is isolated. Its public path
// comes from Permalink Manager and the English page has the native slug "blog".
add_filter('request', static function ($vars) {
    if (is_admin() || function_exists('pll_current_language') || get_option('interviewshow_pages_v1') !== 'complete') return $vars;
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (!preg_match('~^blog(?:/page/([1-9][0-9]*))?$~D', $path, $match)) return $vars;
    $id = (int) get_option('page_for_posts');
    if ($id !== 14 || get_post_status($id) !== 'publish' || isset($vars['s']) || isset($vars['preview'])) return $vars;
    unset($vars['error'], $vars['pagename'], $vars['name'], $vars['p'], $vars['post_type'], $vars['page']);
    $vars['page_id'] = $id;
    if (isset($match[1])) $vars['paged'] = (int)$match[1];
    return $vars;
}, 1000);

add_action('wp_loaded', static function () {
    if (get_option('interviewshow_pages_v1') === 'complete' && !function_exists('pll_current_language')
        && has_action('litespeed_purge_url') && add_option('interviewshow_index_refresh_v1',time(),'',false)) {
        do_action('litespeed_purge_url',home_url('/blog/'));
    }
}, 100);
