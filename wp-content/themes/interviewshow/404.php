<?php
get_header();
$blog = (int) get_option('page_for_posts');
?>
<main id="content" class="container-fluid min-height-container show-not-found">
    <span class="show-kicker">404</span>
    <h1><?php echo esc_html(interviewshow_text('找不到这个页面')); ?></h1>
    <p><?php echo esc_html(interviewshow_text('试试搜索公司或岗位，或浏览面试案例。')); ?></p>
    <?php get_template_part('templates/show-search', null, ['placeholder' => interviewshow_text('公司或岗位')]); ?>
    <div class="show-actions">
        <?php if ($blog): ?>
            <a class="show-primary" href="<?php echo esc_url(get_permalink($blog)); ?>"><?php echo esc_html(interviewshow_text('面试案例')); ?> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
        <a href="<?php echo esc_url(interviewshow_home_url()); ?>"><?php echo esc_html(interviewshow_text('返回首页')); ?></a>
    </div>
</main>
<?php get_footer(); ?>
