<?php
/**
 * Plugin Name: Interview Show — approved translations, batch 01
 * Description: One-time site-specific background import. No HTTP input or API.
 */
namespace InterviewShow\Articles01;

use InterviewShow\Translations as T;
use RuntimeException;

defined( 'ABSPATH' ) || exit;
const JOB = 'interviewshow_articles_01';
const PLUGIN = 'interviewshow-translations/interviewshow-translations.php';
const HASH = 'f4b1feb559cbf4fb9cc750df2aaf74ebb96c6bcf7ed3e4f0580fe4f4731254b3';

function target() {
    return ! is_multisite() && wp_get_environment_type() === 'production'
        && untrailingslashit( get_option( 'home' ) ) === 'https://interviewshow.com'
        && 'interviewshow' === get_template() && 'complete' === get_option( 'interviewshow_pages_v1' );
}

function ready() {
    foreach ( array( PLUGIN, 'interviewshow-translations/segments.php', 'interviewshow-translations/workbook.php',
        'interviewshow-translations/draft-metadata.php', 'interviewshow-translations/reference.php', 'interviewshow-translations/links.php' ) as $file ) {
        if ( ! is_readable( WP_PLUGIN_DIR . '/' . $file ) ) return false;
    }
    return is_readable( ABSPATH . 'tools/polylang/articles-01/drafts.php' );
}

add_action( 'wp_loaded', static function () {
    if ( ! target() ) return;
    $state = get_option( JOB, 'waiting' );
    if ( in_array( $state, array( 'waiting', 'ready', 'working' ), true ) && ready() && ! get_option( JOB.'_lock' ) && ! wp_next_scheduled( JOB ) ) {
        wp_schedule_single_event( time(), JOB );
    }
    if ( ! headers_sent() && ! wp_doing_cron() && ! is_admin() ) {
        $code = preg_replace( '/[^a-z0-9-]/', '', $state );
        header( 'X-InterviewShow-Articles: ' . $code . '-' . (int) get_option( JOB.'_count' )
            . ( get_option( JOB.'_lock' ) ? '-running' : '' ) . ( wp_next_scheduled( JOB ) ? '-queued' : '' ) );
    }
}, 99 );

function check( $ok, $label ) {
    if ( ! $ok || is_wp_error( $ok ) ) throw new RuntimeException( $label );
}

function batch() {
    $data = file_get_contents( ABSPATH . 'tools/polylang/articles-01/drafts.php' );
    check( HASH === hash( 'sha256', $data ), 'payload' );
    $rows = json_decode( explode( "\n", $data, 2 )[1], true, 512, JSON_THROW_ON_ERROR );
    check( count( $rows ) === 20, 'size' );
    check( function_exists( 'pll_get_post' ) && pll_default_language() === 'zh'
        && function_exists( 'aioseo' ) && class_exists( 'Permalink_Manager_URI_Functions' ), 'dependencies' );
    $langs = T\languages();
    check( $langs['zh_cn'] === 'zh' && $langs['zh_tw'] === 'zh-tw' && $langs['en'] === 'en', 'languages' );
    $seen = array();
    foreach ( $rows as $d ) {
        $id = $d['source_id'];
        $lang = $d['language'];
        $p = get_post( $id );
        check( $p && 'post' === $p->post_type && 'publish' === $p->post_status && '' === $p->post_password
            && 'zh' === pll_get_post_language( $id ) && $p->post_modified_gmt === str_replace( 'T', ' ', $d['source_modified_gmt'] )
            && html_entity_decode( $p->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) === $d['source_title'], 'source' );
        check( (int) get_post_thumbnail_id( $p ) === $d['featured_media'], 'cover' );
        $cats = wp_get_object_terms( $id, 'category', array( 'fields'=>'ids', 'lang'=>'' ) );
        check( ! is_wp_error( $cats ) && array_map( 'intval', $cats ) === $d['source_category_ids'], 'category' );
        check( T\source_uri( $p ) === trim( wp_parse_url( $d['source_url'], PHP_URL_PATH ), '/' ), 'source-path' );
        check( in_array( $lang, array( 'en','zh-tw' ), true ) && ! isset( $seen[$id][$lang] ), 'mapping' );
        $seen[$id][$lang] = true;
        if ( ! pll_get_post( $id, $lang ) ) {
            check( ! get_page_by_path( $d['slug'], OBJECT, array( 'post','page','attachment' ) ), 'slug' );
        }
    }
    check( count( $seen ) === 10, 'pairs' );
    return $rows;
}

add_action( JOB, static function () {
    global $wpdb;
    if ( ! wp_doing_cron() || ! target() || ! ready() ) return;
    $phase = get_option( JOB, 'waiting' );
    if ( ! in_array( $phase, array( 'waiting', 'ready', 'working' ), true ) || ! add_option( JOB.'_lock', time(), '', false ) ) return;
    $lock = 'interviewshow-' . md5( DB_NAME . ':' . $wpdb->prefix );
    $locked = false;
    $step = 'activation';
    try {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        if ( ! is_plugin_active( PLUGIN ) ) {
            check( $phase === 'waiting', 'inactive' );
            $result = activate_plugin( PLUGIN, '', false, true );
            check( ! is_wp_error( $result ) && is_plugin_active( PLUGIN ), 'activation' );
            update_option( JOB, 'ready', false );
            wp_schedule_single_event( time() + 2, JOB );
            return;
        }
        $step = 'lock';
        $locked = '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
        check( $locked, 'lock' );
        $step = 'preflight';
        $rows = batch();
        $until = microtime( true ) + 12;
        $count = 0;
        $created = get_option( JOB.'_created', array() );
        foreach ( $rows as $d ) {
            $id = $d['source_id'];
            $lang = $d['language'];
            $step = 'import';
            if ( ! pll_get_post( $id, $lang ) ) {
                $p = get_post( $id );
                $fields = array( 'post_title'=>$d['title'], 'post_name'=>$d['slug'],
                    'post_excerpt'=>$d['excerpt'], 'post_content'=>$d['content'] );
                $new = T\save_translation( $p, $lang, 0, $fields, $d['excerpt'], true );
                $created[$id][$lang] = $new;
                update_option( JOB.'_created', $created, false );
            }
            ++$count;
            update_option( JOB.'_count', $count, false );
            if ( $count < count( $rows ) && microtime( true ) > $until ) {
                update_option( JOB, 'working', false );
                wp_schedule_single_event( time() + 2, JOB );
                return;
            }
        }
        update_option( JOB, 'complete', false );
        do_action( 'litespeed_purge_all' );
    } catch ( \Throwable $e ) {
        $reason = $e->getMessage();
        foreach ( array( 'source-path','source','slug','category','cover','languages','dependencies','payload','mapping',
            'SEO'=>'seo','Permalink'=>'permalink','路径'=>'path','关联译文'=>'link','分类'=>'term','固定链接'=>'uri','数据库'=>'database','发布'=>'publish' ) as $needle=>$label ) {
            if ( is_int( $needle ) ) $needle = $label;
            if ( false !== stripos( $reason, $needle ) ) { $step = $label; break; }
        }
        update_option( JOB, 'stopped-'.$step, false );
        error_log( 'Interview Show articles 01: '.$reason );
    } finally {
        if ( $locked ) $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
        delete_option( JOB.'_lock' );
    }
} );
