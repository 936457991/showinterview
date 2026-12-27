<?php
if (!defined('WP_CLI') || !WP_CLI) exit;
(function ($args) {
    if (!current_user_can('manage_categories') || !current_user_can('edit_posts') || !function_exists('pll_get_post_translations') || pll_default_language() !== 'zh') {
        WP_CLI::error('Use a site editor with category permissions. Polylang must be configured with zh as default.');
    }
    foreach (['zh'=>'zh_CN','en'=>'en_US','zh-tw'=>'zh_TW'] as $key=>$locale) {
        if ((PLL()->model->get_language($key)->locale ?? '') !== $locale) WP_CLI::error("Missing language $key / $locale");
    }
    $file = $args[0] ?? '';
    if (!is_file($file) || !is_readable($file)) WP_CLI::error('Supply the path to drafts.php');
    // Read the JSON as data. Never execute the supplied file.
    $data = file_get_contents($file);
    $parts = explode("\n", $data, 2);
    if (count($parts) !== 2 || rtrim($parts[0]) !== '<?php exit; ?>') WP_CLI::error('Missing draft file guard.');
    $rows = json_decode($parts[1],true,512,JSON_THROW_ON_ERROR);
    if (count($rows)!==20) WP_CLI::error('Expected 20 translations.');
    $plan=[]; $seen=[]; $terms=[];
    foreach ($rows as $d) {
        $id=(int)$d['source_id']; $lang=$d['language']; $slug=$d['slug'];
        $source=get_post($id);
        if (!$id || !$source || !current_user_can('edit_post',$id) || $source->post_type!=='post' || $source->post_status!=='publish'
            || html_entity_decode($source->post_title,ENT_QUOTES|ENT_HTML5,'UTF-8')!==$d['source_title'] || $source->post_modified_gmt!==str_replace('T',' ',$d['source_modified_gmt'])
            || pll_get_post_language($id)!=='zh' || !in_array($lang,['en','zh-tw'],true) || $d['status']!=='draft' || !$d['content'] || !$d['title']
            || isset($seen[$id][$lang]) || (int)get_post_thumbnail_id($id)!==$d['featured_media'] || wp_get_post_categories($id)!==$d['source_category_ids']) {
            WP_CLI::error("Check original $id / $lang. No import started.");
        }
        $seen[$id][$lang]=true;
        if (pll_get_post($id,$lang)) continue;
        if (get_page_by_path($slug,OBJECT,['post','page','attachment']) || isset($plan[$slug])) WP_CLI::error("Slug already exists $slug");
        $cid=$d['source_category_ids'][0];
        $cat=get_term($cid,'category');
        if (!$cat || is_wp_error($cat) || $cat->slug!==$d['source_category_slug'] || !in_array($cat->slug,['oa','guide'],true) || pll_get_term_language($cid)!=='zh') WP_CLI::error("Check source category $cid");
        $tid=(int)pll_get_term($cid,$lang);
        if (!$tid) {
            $target=$cat->slug.($lang==='en'?'-en':'-tw');
            $name=($cat->slug==='oa'?($lang==='en'?'OA practice':'OA 筆試'):($lang==='en'?'Interview guides':'面試指南'));
            if (get_term_by('slug',$target,'category') || get_term_by('name',$name,'category')) WP_CLI::error("Link the existing category first $target");
            $terms[$target]=[$cid,$lang,$name];
        }
        $plan[$slug]=$d;
    }
    if (count($seen)!==10) WP_CLI::error('Expected ten originals');
    WP_CLI::log(count($plan).' new drafts, '.count($terms).' new categories '.implode(' ',array_keys($terms)));
    if (($args[1]??'')!=='apply') return;
    foreach ($terms as $slug=>[$cid,$lang,$name]) {
        if (pll_get_term($cid,$lang)) continue;
        $res=wp_insert_term($name,'category',['slug'=>$slug]);
        if (is_wp_error($res)) WP_CLI::error($res->get_error_message());
        $tid=(int)$res['term_id'];
        pll_set_term_language($tid,$lang);
        pll_save_term_translations(array_merge(pll_get_term_translations($cid),['zh'=>$cid,$lang=>$tid]));
        if ((int)pll_get_term($cid,$lang)!==$tid) WP_CLI::error("Check category $tid");
    }
    foreach ($plan as $slug=>$d) {
        $id=$d['source_id']; $lang=$d['language'];
        if (pll_get_post($id,$lang)) continue;
        $tid=(int)pll_get_term($d['source_category_ids'][0],$lang);
        if (!$tid || pll_get_term_language($tid)!==$lang) WP_CLI::error("Check category $tid");
        $new=wp_insert_post(wp_slash(['post_type'=>'post','post_status'=>'draft','post_name'=>$slug,'post_title'=>$d['title'],
            'post_content'=>$d['content'],'post_excerpt'=>$d['excerpt'],'post_category'=>[$tid]]),true);
        if (is_wp_error($new)) WP_CLI::error($new->get_error_message());
        if (!$new || get_post_status($new)!=='draft') WP_CLI::error("Check draft $new");
        pll_set_post_language($new,$lang);
        wp_set_post_categories($new,[$tid]);
        if ($d['featured_media']) update_post_meta($new,'_thumbnail_id',$d['featured_media']);
        pll_save_post_translations(array_merge(pll_get_post_translations($id),['zh'=>$id,$lang=>$new]));
        if ((int)pll_get_post($id,$lang)!==$new || pll_get_post_language($new)!==$lang || wp_get_post_categories($new)!==[$tid]
            || (int)get_post_thumbnail_id($new)!==$d['featured_media']) WP_CLI::error("Check draft $new");
        WP_CLI::log("Linked draft $new to $id / $lang");
    }
})($args);
