<?php
/**
 * Title: 辅助反馈卡片
 * Slug: interviewshow/student-feedback
 * Categories: testimonials
 * Post Types: page
 * Description: 替换评价、昵称、公司名称、标志和背景，在详细历程里按顺序插入已脱敏的微信截图。
 */
defined('ABSPATH') || exit;
?>
<!-- wp:group {"tagName":"article","className":"feedback-card"} -->
<article class="wp-block-group feedback-card">
    <!-- wp:quote -->
    <blockquote class="wp-block-quote"><!-- wp:paragraph -->
    <p>在这里填写已获授权的评价。</p>
    <!-- /wp:paragraph --></blockquote>
    <!-- /wp:quote -->

    <!-- wp:group {"className":"feedback-company"} -->
    <div class="wp-block-group feedback-company">
        <!-- wp:heading -->
        <h2 class="wp-block-heading">学员昵称</h2>
        <!-- /wp:heading -->
        <!-- wp:paragraph -->
        <p>Amazon</p>
        <!-- /wp:paragraph -->
        <!-- wp:image {"linkDestination":"none"} -->
        <figure class="wp-block-image"><img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/feedback-amazon.svg'); ?>" alt=""/></figure>
        <!-- /wp:image -->
    </div>
    <!-- /wp:group -->

    <!-- wp:paragraph {"className":"feedback-info"} -->
    <p class="feedback-info"><strong>背景 &amp; 专业</strong>学校及专业</p>
    <!-- /wp:paragraph -->

    <!-- wp:details -->
    <details class="wp-block-details"><summary>详细历程</summary>
        <!-- wp:paragraph {"className":"feedback-placeholder"} -->
        <p class="feedback-placeholder">微信聊天截图待补充。</p>
        <!-- /wp:paragraph -->
    </details>
    <!-- /wp:details -->
</article>
<!-- /wp:group -->
