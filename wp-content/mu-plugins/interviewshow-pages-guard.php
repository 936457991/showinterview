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
