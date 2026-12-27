<!--文章列表-->
<?php
$show_blog = is_home() && !is_front_page();
$terms = $show_blog || is_category() ? interviewshow_case_terms() : [];
$case_list = $show_blog || (is_category() && isset($terms[get_queried_object_id()]));
if (is_home() || is_category()): ?>
    <?php if ($case_list && wp_get_environment_type() === 'local' && !function_exists('pll_current_language')) get_template_part('templates/blog', 'preview'); ?>
    <div class="show-blog-head">
        <?php if ($show_blog): ?>
            <h1 class="show-blog-title"><?php echo esc_html(get_the_title(get_queried_object_id()) ?: interviewshow_text('面试案例')); ?></h1>
        <?php else: ?>
            <p class="show-blog-title"><?php echo is_category() && !$case_list ? esc_html(single_cat_title('', false)) : esc_html(interviewshow_text('面试案例')); ?></p>
        <?php endif; ?>
        <div class="show-list-tools">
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
            <?php get_template_part('templates/show-search'); ?>
        </div>
    </div>
<?php elseif (is_search() || is_archive()): ?>
    <div class="show-list-tools <?php echo is_search() ? 'show-index' : 'mb20'; ?>">
        <?php if (is_search()): ?>
            <p><?php echo esc_html(interviewshow_text('搜索结果')); ?> <em><?php echo (int) $GLOBALS['wp_query']->found_posts; ?></em></p>
        <?php endif; ?>
        <?php get_template_part('templates/show-search'); ?>
    </div>
<?php endif; ?>
<?php if ($show_blog && !have_posts() && function_exists('pll_get_post') && pll_current_language() !== pll_default_language()):
    $original = pll_get_post(get_queried_object_id(), pll_default_language());
    if ($original && get_post_status($original) === 'publish'): ?>
        <div class="p-block text-center mt15">
            <p><?php echo get_locale() === 'zh_TW' ? '目前的面試案例以簡體中文刊登，可依公司、職缺或關鍵字搜尋。' : 'Interview guides are currently available in Simplified Chinese. Search by company, role or keyword.'; ?></p>
            <a class="show-primary" hreflang="zh-CN" href="<?php echo esc_url(get_permalink($original)); ?>"><?php
                echo get_locale() === 'zh_TW' ? '瀏覽簡體中文面試案例' : 'Browse guides in Simplified Chinese';
            ?> →</a>
        </div>
    <?php endif; ?>
<?php endif; ?>
<div id="posts"<?php if ($case_list): ?> class="show-blog"<?php endif; ?> style="--show-offset:<?php echo absint(max(0, (int) get_query_var('paged', 1) - 1) * (int) get_query_var('posts_per_page')); ?>">
    <div class="<?php if(!pk_post_style_list()){echo 'row';} ?> mr-0 ml-0">
        <?php
        // The custom cover template bypasses the_post_thumbnail()'s batch lookup.
        update_post_thumbnail_cache();
        while(have_posts()) : the_post(); ?>
            <?php get_template_part('templates/module','post') ?>
        <?php endwhile; ?>
    </div>
    <?php if(!(pk_get_option('index_mode','')=='cms' && is_home())): ?>
    <?php pk_paging(); ?>
    <?php endif; ?>
</div>
<?php if ($case_list && is_category() && !is_paged()) do_action('interviewshow_category_reading'); ?>
