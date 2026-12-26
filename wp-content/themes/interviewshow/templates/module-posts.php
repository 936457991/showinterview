<!--文章列表-->
<?php
// The dedicated posts page uses the existing menu and per-post category links.
$show_blog = is_home() && !is_front_page();
if ($show_blog): ?>
    <h1 class="show-blog-title"><?php echo esc_html(get_the_title(get_queried_object_id()) ?: '面试案例'); ?></h1>
<?php elseif (is_home() || is_category()): ?>
    <div class="show-index">
        <p><?php echo is_category() && !is_category(['oa','vo','guide']) ? esc_html(single_cat_title('', false)) : '面试案例'; ?></p>
        <nav aria-label="面试分类">
            <?php $blog = (int) get_option('page_for_posts'); ?>
            <a href="<?php echo esc_url($blog ? get_permalink($blog) : home_url('/')); ?>" <?php if (is_home()) echo 'aria-current="page"'; ?>>全部</a>
            <?php foreach (['oa'=>'OA 笔试', 'vo'=>'VO 面试', 'guide'=>'求职指南'] as $slug=>$label):
                $term = get_category_by_slug($slug);
                if (!$term) continue;
                $url = get_category_link($term);
                if (is_wp_error($url)) continue;
                ?>
                <a href="<?php echo esc_url($url); ?>" <?php if (is_category($term->term_id)) echo 'aria-current="page"'; ?>><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
<?php elseif (is_search()): ?>
    <div class="show-index">
        <p>搜索结果 <em><?php echo (int) $GLOBALS['wp_query']->found_posts; ?></em></p>
        <form role="search" action="<?php echo esc_url(home_url('/')); ?>">
            <input name="s" value="<?php the_search_query(); ?>" aria-label="关键词" required>
            <button aria-label="搜索"><?php pk_svg_icon('search', 'pk-icon'); ?></button>
        </form>
    </div>
<?php endif; ?>
<div id="posts"<?php if ($show_blog): ?> class="show-blog"<?php endif; ?> style="--show-offset:<?php echo absint(max(0, (int) get_query_var('paged', 1) - 1) * (int) get_query_var('posts_per_page')); ?>">
    <div class="<?php if(!pk_post_style_list()){echo 'row';} ?> mr-0 ml-0">
        <?php while(have_posts()) : the_post(); ?>
            <?php get_template_part('templates/module','post') ?>
        <?php endwhile; ?>
    </div>
    <?php if(!(pk_get_option('index_mode','')=='cms' && is_home())): ?>
    <?php pk_paging(); ?>
    <?php endif; ?>
</div>
