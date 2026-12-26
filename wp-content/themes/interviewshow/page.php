<?php
get_header();
$show_intro = false;
$layout = function_exists('interviewshow_service_layout') ? interviewshow_service_layout() : '';
$source = $layout ? interviewshow_service_content(get_queried_object_id()) : null;
if (is_front_page() && have_posts() && !post_password_required()) {
    // Fall back to the standard H1 if the new template hasn't been uploaded yet.
    $show_intro = false !== get_template_part('templates/front', 'intro');
}
?>

<div id="page" class="container-fluid mt20">
    <?php get_template_part('templates/box', 'global-top') ?>
    <?php while (have_posts()): the_post();
        if ($source && false !== get_template_part('templates/page', 'services', compact('source', 'layout'))) {
            get_template_part('templates/box', 'global-bottom');
            continue;
        }
        echo pk_breadcrumbs();
    ?>
        <div id="page-empty">
            <div id="page-<?php the_ID() ?>" class="row row-cols-1">
                <?php if (pk_is_checked('use_post_toc_sidebar', true)): // 默认开启左侧目录 ?>
                    <div class="col-lg-2 d-none d-lg-block">
                        <?php get_template_part('templates/post', 'toc-sidebar'); ?>
                    </div>
                    <div id="post-main" class="col-lg-10 col-md-12 <?php pk_open_box_animated('animated fadeInLeft') ?> ">
                <?php else: ?>
                <div id="post-main" class="col-lg-12 col-md-12 <?php pk_open_box_animated('animated fadeInLeft') ?> ">
                <?php endif; ?>
                    <div class="p-block">
                        <?php if (!$show_intro): ?>
                            <div><h1 id="post-title" class="mb-0 puock-text t-xxl"><?php the_title() ?></h1></div>
                        <?php endif; ?>
                        <div class="options p-flex-sbc mt20">
                            <div>
                                <?php if (is_user_logged_in() && current_user_can('edit_post', $post->ID)): ?>
                                    <a target="_blank" href="<?php echo get_edit_post_link() ?>">
                                        <div class="option puock-bg ta3 t-sm mr-1"><?php pk_svg_icon('pen-to-square', 'pk-icon mr-1') ?><?php _e('编辑', PUOCK) ?></div>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mt20 puock-text <?php get_entry_content_class() ?>">
                            <?php the_content() ?>
                            <?php do_action('pk_page_content_footer'); ?>
                            <?php
                            $link_pages = wp_link_pages(array(
                                'before'=> '<li>',
                                'after'=> '</li>',
                                'prev_text'=>'&laquo;',
                                'next_text'=>'&raquo;',
                                'format'=>'<li>%1</li>',
                                'echo'=>false
                            ));
                            if(!empty($link_pages)):
                                ?>
                                <div class="mt20 clearfix text-center">
                                    <ul class="pagination float-right">
                                        <?php echo $link_pages ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php get_template_part('templates/post', 'actions') ?>
                    </div>
                </div><!-- 结束 post-main -->
            </div><!-- 结束 row -->
            <?php get_template_part('templates/box', 'global-bottom') ?>
        </div>
    <?php endwhile; ?>
</div>

<?php get_footer() ?>
