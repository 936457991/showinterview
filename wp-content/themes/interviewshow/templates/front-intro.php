<?php
// The title and lead follow the edited WordPress page, including future translations.
$title = get_the_title();
$accent = ['zh_TW' => '面試輔導團隊', 'en_US' => 'for North America'][get_locale()] ?? '面试辅助团队';
$lead = get_post_field('post_excerpt', get_queried_object_id());
if (!$lead && preg_match('~<p\b[^>]*>(.*?)</p>~is', get_post_field('post_content', get_queried_object_id()), $paragraph)) {
    $lead = wp_html_excerpt(wp_strip_all_tags(strip_shortcodes($paragraph[1])), 96, '…');
    $lead = preg_split('/(?<=。)/u', $lead, 2)[0];
}
$posts_page = (int) get_option('page_for_posts');
$hero_path = '/assets/img/interview-hero';
$hero_url = get_template_directory_uri() . $hero_path;
$hero_sources = [];
// Keep the original usable during partial theme uploads.
foreach ([420, 704, 1056] as $width) {
    if (is_readable(get_template_directory() . $hero_path . "-{$width}.webp")) {
        $hero_sources[] = $hero_url . "-{$width}.webp {$width}w";
    }
}
$hero_sources[] = $hero_url . '.webp 1280w';
?>
<div class="show-hero">
    <div class="show-wrap">
        <div class="show-copy">
            <span class="show-kicker"><?php echo esc_html(interviewshow_text('北美技术面试')); ?><span lang="en">INTERVIEW SHOW</span></span>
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
                    <a class="show-primary" href="<?php echo esc_url(get_permalink($posts_page)); ?>"><?php echo esc_html(interviewshow_text('面试案例')); ?> <span aria-hidden="true">→</span></a>
                <?php endif; ?>
                <a href="<?php echo esc_url(interviewshow_page_url('services')); ?>"><?php echo esc_html(interviewshow_text('服务介绍')); ?> <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <div class="show-art">
            <?php // Match the mobile 420px cap and the desktop 52% column with 106% artwork. ?>
            <img src="<?php echo esc_url($hero_url . '.webp'); ?>"
                 srcset="<?php echo esc_attr(implode(', ', $hero_sources)); ?>"
                 sizes="(max-width: 359px) calc(100vw - 36px), (max-width: 466px) 90vw, (max-width: 767.98px) 420px, (max-width: 1315px) 49.61vw, 653px"
                 width="1280" height="960" alt="" loading="eager" fetchpriority="high" data-no-lazy="1">
        </div>
    </div>
</div>
