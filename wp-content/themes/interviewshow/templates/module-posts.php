<!--文章列表-->
<?php
$show_blog = is_home() && !is_front_page();
$terms = $show_blog || is_category() ? interviewshow_case_terms() : [];
$case_list = $show_blog || is_search() || (is_category() && isset($terms[get_queried_object_id()]));
$search_args = str_starts_with(get_locale(), 'en_') ? ['placeholder' => interviewshow_text('公司或岗位')] : [];
if (is_home() || is_category()): ?>
    <?php if ($case_list && wp_get_environment_type() === 'local' && !function_exists('pll_current_language')) get_template_part('templates/blog', 'preview'); ?>
    <div class="show-blog-head">
        <?php
        $heading = is_category()
            ? ($terms[get_queried_object_id()] ?? single_cat_title('', false))
            : (get_the_title(get_queried_object_id()) ?: interviewshow_text('面试案例'));
        ?>
        <h1 class="show-blog-title"><?php echo esc_html($heading); ?></h1>
        <?php
        // A translated index without posts searches the published Chinese archive.
        $original = 0;
        if ($show_blog && !have_posts() && function_exists('pll_get_post') && pll_current_language() !== pll_default_language()) {
            $original = pll_get_post(get_queried_object_id(), pll_default_language());
        }
        if ($original && get_post_status($original) === 'publish'):
            $search_args['action'] = pll_home_url(pll_default_language());
            $search_args['placeholder'] = interviewshow_text('搜索简体中文案例');
            ?>
            <div class="show-guides-empty">
                <p><?php echo esc_html(interviewshow_text('目前的面试案例以简体中文发布。可按公司名或岗位搜索。')); ?></p>
                <?php get_template_part('templates/show-search', null, $search_args); ?>
                <a hreflang="zh-CN" href="<?php echo esc_url(get_permalink($original)); ?>"><?php
                    echo esc_html(interviewshow_text('浏览简体中文面试案例'));
                ?> →</a>
            </div>
        <?php else: ?>
            <div class="show-list-tools">
                <?php if ($terms): ?>
                    <nav class="show-blog-categories" aria-label="<?php echo esc_attr(interviewshow_text('面试分类')); ?>">
                        <?php $blog = (int) get_option('page_for_posts'); ?>
                        <a href="<?php echo esc_url($blog ? get_permalink($blog) : interviewshow_home_url()); ?>" <?php if (is_home()) echo 'aria-current="page"'; ?>><?php echo esc_html(interviewshow_text('全部')); ?></a>
                        <?php foreach ($terms as $term_id => $label):
                            $url = get_category_link($term_id);
                            if (is_wp_error($url)) continue;
                            ?>
                            <a href="<?php echo esc_url($url); ?>" <?php if (is_category($term_id)) echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
                <?php get_template_part('templates/show-search', null, $search_args); ?>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($show_blog && !have_posts()) return; ?>
<?php elseif (is_search()): ?>
    <div class="show-blog-head show-list-tools">
        <h1 class="show-blog-title"><?php echo esc_html(interviewshow_text('搜索结果')); ?> <span><?php echo (int) $GLOBALS['wp_query']->found_posts; ?></span></h1>
        <?php get_template_part('templates/show-search', null, $search_args); ?>
    </div>
    <?php if (!have_posts()) {
        get_template_part('templates/content', 'none');
        return;
    } ?>
<?php elseif (is_archive()): ?>
    <div class="show-list-tools mb20">
        <?php get_template_part('templates/show-search', null, $search_args); ?>
    </div>
<?php endif; ?>
<div id="posts"<?php if ($case_list): ?> class="show-blog"<?php endif; ?> style="--show-offset:<?php echo absint(max(0, (int) get_query_var('paged', 1) - 1) * (int) get_query_var('posts_per_page')); ?>">
    <div class="<?php if(!pk_post_style_list()){echo 'row';} ?> mr-0 ml-0">
        <?php
        // The custom cover template bypasses the_post_thumbnail()'s batch lookup.
        update_post_thumbnail_cache();
        while(have_posts()) : the_post(); ?>
            <?php get_template_part('templates/module','post') ?>
        <?php endwhile; ?>
        <?php if ($case_list && is_category() && !is_paged()) do_action('interviewshow_category_reading'); ?>
    </div>
    <?php if(!(pk_get_option('index_mode','')=='cms' && is_home())): ?>
    <?php pk_paging($case_list ? 1 : 2); ?>
    <?php endif; ?>
</div>
