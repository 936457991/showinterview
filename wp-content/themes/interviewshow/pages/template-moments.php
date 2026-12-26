<?php
/*
Template Name: 时光圈
*/

get_header();

?>

<div id="page" class="container-fluid mt20">
    <?php get_template_part('templates/box', 'global-top') ?>
    <?php echo pk_breadcrumbs(); ?>
    <?php
    $page = get_query_var('paged') ? get_query_var('paged') : 1;
    $cache_key = sprintf(PKC_MOMENTS, $page);
    $posts = pk_cache_get($cache_key);
    if (!$posts) {
        $posts = query_posts(array(
            'post_type' => 'moments',
            'posts_per_page' => 10,
            'paged' => get_query_var('paged') ? get_query_var('paged') : 1
        ));
        pk_cache_set($cache_key, $posts);
    }
    ?>
    <div id="page-moments">
        <div id="page-<?php the_ID() ?>" class="row">
            <div id="posts"
                 class="col-lg-12 col-md-12 <?php pk_open_box_animated('animated fadeInLeft') ?> ">
                <?php foreach ($posts as $post):setup_postdata($post);
                    the_post(); ?>
                    <div class="mb20 puock-text moments-item">
                        <div class="row">
                            <div class="col-12 col-md-1">
                                <a class="meta ta3" href="<?php echo get_author_posts_url($post->post_author) ?>">
                                    <div class="avatar mb10">
                                        <img <?php echo pk_get_lazy_img_info(get_avatar_url(get_the_author_meta('email')), 'md-avatar mt-1') ?>
                                                alt="<?php the_author_meta('display_name') ?>"
                                                title="<?php the_author_meta('display_name') ?>">
                                    </div>
                                    <div class="t-line-1 info fs12"><?php the_author_meta('display_name') ?></div>
                                </a>
                            </div>
                            <div class="col-12 col-md-11">
                                <div class="p-block moment-content-box">
                                    <span class="al"></span>
                                    <div class="mt10 moment-content <?php get_entry_content_class() ?>">
                                        <?php the_content(); ?>
                                    </div>
                                    <div class="mt10 moment-footer p-flex-s-right">
                            <span class="t-sm c-sub">
                            <span class="mr-2"><?php pk_svg_icon('clock', 'pk-icon mr-1') ?><?php pk_get_post_date(); ?></span>
                                </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach;
                wp_reset_postdata(); ?>
                <?php pk_paging(); ?>
            </div>
            <?php wp_reset_query(); ?>
        </div>
    </div>
    <?php get_template_part('templates/box', 'global-bottom') ?>
</div>

<?php get_footer() ?>
