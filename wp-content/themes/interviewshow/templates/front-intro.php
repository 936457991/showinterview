<?php
// The title and lead follow the edited WordPress page, including future translations.
$title = get_the_title();
$accent = '面试辅助团队';
$lead = get_post_field('post_excerpt', get_queried_object_id());
if (!$lead && preg_match('~<p\b[^>]*>(.*?)</p>~is', get_post_field('post_content', get_queried_object_id()), $paragraph)) {
    $lead = wp_html_excerpt(wp_strip_all_tags(strip_shortcodes($paragraph[1])), 96, '…');
    $lead = preg_split('/(?<=。)/u', $lead, 2)[0];
}
$posts_page = (int) get_option('page_for_posts');
?>
<div class="show-hero">
    <div class="show-wrap">
        <div class="show-copy">
            <span class="show-kicker">北美技术面试<span lang="en">INTERVIEW SHOW</span></span>
            <h1 id="post-title"><?php
                if (str_ends_with($title, $accent)) {
                    echo esc_html(substr($title, 0, -strlen($accent))) . '<span>' . esc_html($accent) . '</span>';
                } else {
                    echo esc_html($title);
                }
            ?></h1>
            <?php if ($lead): ?><p><?php echo esc_html($lead); ?></p><?php endif; ?>
            <div class="show-actions">
                <?php if ($posts_page): ?>
                    <a class="show-primary" href="<?php echo esc_url(get_permalink($posts_page)); ?>">面试案例 <span aria-hidden="true">→</span></a>
                <?php endif; ?>
                <a href="<?php echo esc_url(home_url('/services/')); ?>">服务介绍 <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <div class="show-art">
            <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/interview-hero.webp'); ?>"
                 width="1280" height="960" alt="" fetchpriority="high">
        </div>
    </div>
</div>
