<?php
/**
 * Plugin Name: Interview Show — multilingual pages, release 1
 * Description: One-time production data migration. No HTTP endpoint or request parameters.
 */
namespace InterviewShow\PagesV1;

defined('ABSPATH') || exit;
const KEY = 'interviewshow_pages_v1';
const PLUGIN = 'polylang/polylang.php';
const LANGS = [
    'zh' => ['zh_CN', '简体中文', 'cn', 1],
    'zh-tw' => ['zh_TW', '繁體中文', 'tw', 2],
    'en' => ['en_US', 'English', 'us', 3],
];

function target() {
    return !is_multisite() && wp_get_environment_type() === 'production'
        && untrailingslashit(get_option('home')) === 'https://interviewshow.com'
        && get_template() === 'interviewshow';
}

add_action('wp_loaded', static function () {
    if (get_option(KEY) || !target() || !is_readable(__DIR__.'/interviewshow/pages-v1.php')) return;
    if (!wp_next_scheduled(KEY)) wp_schedule_single_event(time(), KEY);
});

function check($value, $message) {
    if (is_wp_error($value)) throw new \RuntimeException($message.' '.$value->get_error_code());
    if (!$value) throw new \RuntimeException($message);
    return $value;
}

function preflight($rows) {
    check(count($rows) === 10 && function_exists('interviewshow_labels'), 'Incomplete release');
    check((int)get_option('page_on_front') === 6 && (int)get_option('page_for_posts') === 14, 'Reading settings changed');
    $uris = get_option('permalink-manager-uris', []);
    $seen = [];
    foreach ($rows as $r) {
        $source = get_post($r['source_id']);
        check($source && $source->post_type === 'page' && $source->post_status === 'publish'
            && !$source->post_password && $source->post_title === $r['source_title']
            && $source->post_modified_gmt === str_replace('T', ' ', $r['source_modified']), 'Review source '.$r['source_id']);
        check(in_array($r['language'], ['en','zh-tw'], true) && !isset($seen[$source->ID][$r['language']]), 'Invalid mapping');
        $seen[$source->ID][$r['language']] = true;
        check(wp_kses_post($r['content']) === $r['content'], 'Review filtered markup '.$r['path']);
        check(!get_page_by_path($r['slug'], OBJECT, ['page']) && !in_array(trim($r['path'],'/'), $uris,true), 'Page path taken '.$r['path']);
    }
    check(count($seen) === 5, 'Expected five sources');
}

function configure() {
    $pll = PLL();
    check(!array_diff(pll_languages_list(), array_keys(LANGS)), 'Unexpected language');
    check(!pll_default_language() || pll_default_language() === 'zh', 'Different default language');
    foreach (LANGS as $slug => [$locale, $name, $flag, $term_group]) {
        $lang = $pll->model->get_language($slug);
        check(!$lang || $lang->locale === $locale, 'Locale mismatch '.$slug);
    }
    foreach (LANGS as $slug => [$locale, $name, $flag, $term_group]) {
        if (!$pll->model->get_language($slug)) {
            check($pll->model->add_language(compact('slug','locale','name','flag','term_group') +
                ['rtl'=>false,'no_default_cat'=>true]), 'Language '.$slug);
        }
    }
    foreach (['default_lang'=>'zh','hide_default'=>true,'browser'=>false,'force_lang'=>1,
        'rewrite'=>true,'redirect_lang'=>true,'media_support'=>false] as $key=>$value) {
        $pll->options[$key] = $value;
    }
    $pll->options->save();
    $zh = check($pll->model->get_language('zh'), 'Missing zh');
    $posts = $pll->model->get_posts_with_no_lang(['post','page'], -1);
    $terms = $pll->model->get_terms_with_no_lang(['category','post_tag'], -1);
    add_option(KEY.'_unassigned', compact('posts','terms'), '', false);
    if ($posts) $pll->model->post->set_language_in_mass($posts, $zh);
    if ($terms) $pll->model->term->set_language_in_mass($terms, $zh);
    check(!$pll->model->get_posts_with_no_lang(['post','page'], 1)
        && !$pll->model->get_terms_with_no_lang(['category','post_tag'], 1), 'Incomplete default language');
}

function publish_pages($rows, $before) {
    $nav = $before['menus']['primary'] ?? 0;
    check($nav && wp_get_nav_menu_object($nav), 'Missing original menu');
    $menus = PLL()->options['nav_menus'];
    $theme = get_stylesheet();
    $primary = $menus[$theme]['primary'] ?? [];
    check(empty($primary['en']) && empty($primary['zh-tw']), 'Review existing translated menus');
    foreach ($rows as $r) {
        check(pll_get_post_language($r['source_id']) === 'zh' && !pll_get_post($r['source_id'],$r['language']), 'Review translation group '.$r['source_id']);
    }
    $ids = [];
    foreach ($rows as $r) {
        $id = check(wp_insert_post(wp_slash([
            'post_type'=>'page', 'post_status'=>'draft', 'post_name'=>$r['slug'],
            'post_title'=>$r['title'], 'post_excerpt'=>$r['excerpt'], 'post_content'=>$r['content'],
            'post_author'=>(int)get_post_field('post_author',$r['source_id']),
            'comment_status'=>'closed', 'ping_status'=>'closed',
        ]),true), 'Insert '.$r['path']);
        $lang = $r['language'];
        $ids[$lang][$r['role']] = $id;
        update_option(KEY.'_created', $ids, false);
        pll_set_post_language($id, $lang);
        $source = $r['source_id'];
        pll_save_post_translations(pll_get_post_translations($source) + ['zh'=>$source,$lang=>$id]);
        $draft = get_post($id);
        check($draft->post_status === 'draft' && $draft->post_name === $r['slug']
            && $draft->post_content === $r['content'] && (int)pll_get_post($source,$lang) === $id,
            'Check draft '.$id);
    }
    $primary['zh'] = $nav;
    $labels = [
        'en'=>['home'=>'Home','blog'=>'Interviews','services'=>'Services','contactus'=>'Contact'],
        'zh-tw'=>['home'=>'首頁','blog'=>'面試案例','services'=>'服務介紹','contactus'=>'聯絡我們'],
    ];
    foreach ($labels as $lang=>$items) {
        $menu = check(wp_create_nav_menu('Interview Show · '.LANGS[$lang][1]),'New menu '.$lang);
        foreach ($items as $role=>$title) {
            check(wp_update_nav_menu_item($menu,0,['menu-item-title'=>$title,'menu-item-object'=>'page',
                'menu-item-object-id'=>$ids[$lang][$role],'menu-item-type'=>'post_type','menu-item-status'=>'publish']), 'Menu item '.$role);
        }
        $primary[$lang] = $menu;
    }
    $menus[$theme]['primary'] = $primary;
    PLL()->options['nav_menus'] = $menus;
    PLL()->options->save();
    foreach ($rows as $r) {
        $id = $ids[$r['language']][$r['role']];
        wp_publish_post($id);
        check(get_post_status($id) === 'publish' && count(pll_get_post_translations($id)) === 3, 'Publish '.$id);
    }
    flush_rewrite_rules(false);
}

// Run only in the site's scheduled worker. Each phase uses a fresh WordPress
// bootstrap so Polylang sees the new active plugin, then the configured languages.
add_action(KEY, static function () {
    if (!wp_doing_cron() || !target()) return;
    $phase = get_option(KEY, 'start');
    if (!in_array($phase, ['start','languages','pages'],true) || !add_option(KEY.'_lock',time(),'',false)) return;
    require_once ABSPATH.'wp-admin/includes/plugin.php';
    try {
        $rows = json_decode(require __DIR__.'/interviewshow/pages-v1.php', true, 512, JSON_THROW_ON_ERROR);
        preflight($rows);
        add_filter('flush_rewrite_rules_hard','__return_false');
        if ($phase === 'start') {
            check(!defined('POLYLANG_PRO') && is_readable(WP_PLUGIN_DIR.'/'.PLUGIN), 'Check Polylang installation');
            $backup = ['active'=>is_plugin_active(PLUGIN), 'pll'=>get_option('polylang'),
                'menus'=>get_theme_mod('nav_menu_locations',[]),'uris'=>get_option('permalink-manager-uris',[]),
                'structure'=>get_option('permalink_structure'),'front'=>get_option('page_on_front'),'posts'=>get_option('page_for_posts')];
            check(!empty($backup['menus']['primary']) && add_option(KEY.'_before',$backup,'',false), 'Check menu or prior backup');
            if (!$backup['active']) {
                $result = activate_plugin(PLUGIN);
                check(!is_wp_error($result) && is_plugin_active(PLUGIN), 'Activate Polylang');
                delete_transient('pll_activation_redirect');
            }
            $next = 'languages';
        } elseif ($phase === 'languages') {
            configure();
            $next = 'pages';
        } else {
            publish_pages($rows, get_option(KEY.'_before'));
            $next = 'complete';
        }
        update_option(KEY,$next,false);
        if ($next === 'complete') {
            do_action('litespeed_purge_all');
        } else {
            check(wp_schedule_single_event(time()+2, KEY, [], true), 'Schedule '.$next);
        }
    } catch (\Throwable $e) {
        $reason = $phase.' / '.$e->getMessage();
        update_option(KEY,'stopped',false);
        update_option(KEY.'_error',$reason,false);
        error_log('Interview Show pages migration: '.$reason);
        $backup = get_option(KEY.'_before');
        if ($backup && !$backup['active'] && !get_option(KEY.'_created')) {
            deactivate_plugins(PLUGIN, true);
            flush_rewrite_rules(false);
        }
    } finally {
        delete_option(KEY.'_lock');
    }
});
