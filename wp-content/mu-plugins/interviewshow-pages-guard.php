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
