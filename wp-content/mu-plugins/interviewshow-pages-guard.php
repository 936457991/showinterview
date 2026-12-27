<?php
/**
 * Plugin Name: Interview Show — multilingual routing cache refresh
 */
defined('ABSPATH') || exit;
add_action('wp_loaded', static function () {
    if (get_option('interviewshow_routes_v1') || get_option('interviewshow_pages_v1') !== 'complete'
        || !function_exists('pll_default_language') || pll_default_language() !== 'zh'
        || wp_doing_cron() || is_admin() || !did_action('init')) return;
    if (!add_option('interviewshow_routes_v1', time(), '', false)) return;
    flush_rewrite_rules(false);
    do_action('litespeed_purge_all');
}, 99);
