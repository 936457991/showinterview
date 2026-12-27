<!--文章列表-->
<?php
$show_blog = is_home() && !is_front_page();
$case_list = $show_blog || is_category(['oa', 'vo', 'guide']);
if (is_home() || is_category()): ?>
    <?php if ($case_list && wp_get_environment_type() === 'local') get_template_part('templates/blog', 'preview'); ?>
    <div class="show-blog-head">
        <?php if ($show_blog): ?>
            <h1 class="show-blog-title"><?php echo esc_html(get_the_title(get_queried_object_id()) ?: '面试案例'); ?></h1>
        <?php else: ?>
            <p class="show-blog-title"><?php echo is_category() && !$case_list ? esc_html(single_cat_title('', false)) : '面试案例'; ?></p>
        <?php endif; ?>
        <div class="show-list-tools">
            <nav class="show-blog-categories" aria-label="面试分类">
                <?php $blog = (int) get_option('page_for_posts'); ?>
                <a href="<?php echo esc_url($blog ? get_permalink($blog) : home_url('/')); ?>" <?php if (is_home()) echo 'aria-current="page"'; ?>>全部</a>
                <?php
                $labels = ['oa' => 'OA 笔试', 'vo' => 'VO 面试', 'guide' => '求职指南'];
                $terms = get_terms([
                    'taxonomy' => 'category',
                    'slug' => array_keys($labels),
                    'get' => 'all',
                    'orderby' => 'none',
                    'update_term_meta_cache' => false,
                    'suppress_filter' => true,
                ]);
                $by_slug = is_wp_error($terms) ? [] : array_column($terms, null, 'slug');
                foreach ($labels as $slug => $label):
                    if (!isset($by_slug[$slug])) continue;
                    $term = $by_slug[$slug];
                    $url = get_category_link($term);
                    if (is_wp_error($url)) continue;
                    ?>
                    <a href="<?php echo esc_url($url); ?>" <?php if (is_category($term->term_id)) echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </nav>
            <?php get_template_part('templates/show-search'); ?>
        </div>
    </div>
<?php elseif (is_search() || is_archive()): ?>
    <div class="show-list-tools <?php echo is_search() ? 'show-index' : 'mb20'; ?>">
        <?php if (is_search()): ?>
            <p>搜索结果 <em><?php echo (int) $GLOBALS['wp_query']->found_posts; ?></em></p>
        <?php endif; ?>
        <?php get_template_part('templates/show-search'); ?>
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
    </div>
    <?php if(!(pk_get_option('index_mode','')=='cms' && is_home())): ?>
    <?php pk_paging(); ?>
    <?php endif; ?>
</div>
<?php if ($case_list && is_category() && !is_paged()) do_action('interviewshow_category_reading'); ?>
