<?php get_header() ?>

<?php while (have_posts()) : the_post(); ?>
    <div id="post" role="main" class="container-fluid mt20">
        <?php get_template_part('templates/box', 'global-top') ?>
        <div class="show-post-tools">
            <?php echo pk_breadcrumbs() ?>
            <?php get_template_part('templates/show-search'); ?>
        </div>
        <?php get_template_part('ad/page', 'top') ?>
        <div class="row row-cols-1 post-row">
            <!-- 左侧文章目录 -->
            <div class="col-lg-2 col-md-12 d-none d-lg-block <?php pk_open_box_animated('animated fadeInLeft') ?>">
                <?php get_template_part('templates/post-toc', 'sidebar') ?>
            </div>
            <!-- 文章主体内容 -->
            <div id="post-main"
                 class="col-lg-10 col-md-12 <?php pk_open_box_animated('animated fadeInLeft') ?> ">
                <div class="p-block">
                    <div><h1 id="post-title" class="mb-0 puock-text t-xxl"><?php
                        // Split plain-text headlines only. Keep the separator in the title for copying and sharing.
                        echo preg_replace(
                            '/^([^<>]+?)(｜| \| |：)([^<>]+)$/u',
                            '$1<span class="article-subtitle"><span class="title-separator">$2</span>$3</span>',
                            get_the_title()
                        );
                    ?></h1></div>
                    <?php if (!post_password_required()): ?>
                        <?php do_action('interviewshow_article_meta', get_post()); ?>
                        <details class="article-outline d-lg-none" hidden>
                            <summary>
                                <svg viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path d="M2 4h2m3 0h11M2 10h2m3 0h11M2 16h2m3 0h11"/>
                                </svg>
                                <?php echo esc_html(interviewshow_text('文章目录')); ?> <span class="outline-count"></span>
                            </summary>
                            <nav class="toc-content" aria-label="<?php echo esc_attr(interviewshow_text('文章目录')); ?>"></nav>
                        </details>
                    <?php endif; ?>
                    <div class="options p-flex-sbc mt20">
                        <div>
                            <?php if (is_user_logged_in() && current_user_can('edit_post', $post->ID)): ?>
                                <a target="_blank" href="<?php echo get_edit_post_link() ?>">
                                    <div class="option puock-bg ta3 t-sm mr-1"><?php pk_svg_icon('pen-to-square', 'pk-icon mr-1') ?><?php _e('编辑', PUOCK) ?>
                                    </div>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="mt20 entry-content-box">
                        <div class="<?php get_entry_content_class() ?> content-main puock-text <?php pk_checked_out('post_content_indent', 'p-indent') ?>">
                            <?php if (pk_is_checked('post_read_time')): ?>
                                <p class="fs12 c-sub no-indent">
                                    <?php pk_svg_icon('clock', 'pk-icon') ?>
                                    <?php echo pk_read_time_tip() ?>
                                </p>
                            <?php endif; ?>
                            <?php the_content(); ?>
                            <?php do_action('pk_post_content_footer'); ?>
                        </div>
                        <?php
                        $link_pages = wp_link_pages(array(
                            'before' => '<li>',
                            'after' => '</li>',
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                            'format' => '<li>%1</li>',
                            'echo' => false
                        ));
                        if (!empty($link_pages)):
                            ?>
                            <div class="mt20 clearfix text-center">
                                <ul class="pagination">
                                    <?php echo $link_pages ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <div class="t-separator c-sub t-sm mt30"><?php echo esc_html(interviewshow_text('正文完')) ?></div>
                        <?php if (pk_is_checked('post_foot_qrcode_open')): ?>
                            <div class="post-foot-qrcode">
                                <div class="title"><?php echo pk_get_option('post_foot_qrcode_title', '无说明') ?></div>
                                <img src="<?php echo pk_get_option('post_foot_qrcode_img', '') ?>"
                                     alt="post-qrcode">
                            </div>
                        <?php endif; ?>
                        <div class="footer-info puock-text mt20">
                            <?php echo get_post_tags('mt20 tags', 'mb10') ?>
                            <div class="p-flex-sbc mt20 t-sm">
                                <div>
                                    <span><?php echo esc_html(interviewshow_text('发表至：')) ?></span> <?php echo get_post_category_link_exec(true) ?>
                                </div>
                                <div>
                                    <span class="c-sub"><?php pk_svg_icon('clock', 'pk-icon') ?> <?php pk_get_post_date() ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php get_template_part('templates/post', 'actions') ?>
                </div>
                <?php dynamic_sidebar('post_content_author_top'); ?>
                <?php if (pk_is_checked('page_copy_right')): ?>
                    <div class="p-block p-flex-sc">
                        <div class="mr-3 p-flex-sk-0">
                            <img class="md-avatar mt-1"
                                 src="<?php echo pk_get_gravatar(get_the_author_meta('email')) ?>"
                                 alt="<?php the_author_meta('display_name') ?>"
                                 title="<?php the_author_meta('display_name') ?>">
                        </div>
                        <div class="puock-text t-md">
                            <?php $origin_author = get_post_meta(get_the_ID(), 'origin_author', true);
                            if (empty($origin_author)): ?>
                                <div>
                                    <span class="font-weight-bold"><?php _e('版权声明：', PUOCK) ?></span><span><?php _e('本站原创文章，由', PUOCK) ?></span>
                                    <a class="a-link"
                                       href="<?php global $authordata;
                                       if ($authordata) {
                                           echo get_author_posts_url($authordata->ID,
                                               $authordata->user_nicename);
                                       } ?>"><?php the_author() ?> </a><?php _e('于', PUOCK) ?><?php the_date('Y-m-d') ?><?php
                                    _e('发表，', PUOCK) ?><?php _e('共计', PUOCK) ?><?php echo count_words() ?><?php _e('字。', PUOCK) ?>
                                </div>
                                <div class="mt-2">
                                    <span class="font-weight-bold c-sub"><?php _e('转载说明：', PUOCK) ?></span><span
                                            class="c-sub"><?php echo pk_get_option('post_reprint_note', pk_get_option('footer_copyright')) ?></span>
                                </div>
                            <?php else: ?>
                                <div>
                                    <span class="font-weight-bold"><?php _e('版权声明：', PUOCK) ?></span><?php _e('本文于', PUOCK) ?><?php the_date('Y-m-d')
                                    ?><?php _e('转载自', PUOCK) ?><a target="_blank"
                                                                  href="<?php echo get_post_meta(get_the_ID(), 'origin_url', true) ?>"
                                                                  class="a-link" rel="nofollow"><?php
                                        echo $origin_author ?></a><?php _e('，共计', PUOCK) ?><?php echo count_words('') ?><?php _e('字。', PUOCK) ?>
                                </div>
                                <div class="mt-2">
                                    <span class="font-weight-bold c-sub"><?php _e('转载提示：', PUOCK) ?></span><span
                                            class="c-sub"><?php _e('此文章非本站原创文章，若需转载请联系原作者获得转载授权。', PUOCK) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php dynamic_sidebar('post_content_author_bottom'); ?>
                <?php get_template_part('ad/page', 'innerb') ?>
                <?php if (pk_is_checked('page_b_recommend')): ?>
                    <?php get_template_part('templates/post', 'relevant') ?>
                <?php endif; ?>
                <?php get_template_part('templates/module', 'andb') ?>
            </div>
        </div>
        <?php get_template_part('templates/box', 'global-bottom') ?>
    </div>

<?php endwhile; ?>

<?php get_footer() ?>
