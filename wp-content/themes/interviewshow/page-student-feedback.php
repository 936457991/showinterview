<?php
/**
 * Template Name: 辅助反馈
 * Template Post Type: page
 */
defined('ABSPATH') || exit;

if (post_password_required()) {
    require __DIR__ . '/page.php';
    return;
}

add_action('wp_enqueue_scripts', static function () {
    $assets = get_template_directory_uri() . '/assets/';
    $version = PUOCK_CUR_VER_STR . '.8';
    pk_enqueue_small_style('show-feedback', '/assets/css/show-feedback.css', ['puock-beautify'], get_template_directory_uri(), $version);
    wp_enqueue_script('show-feedback', $assets . 'js/show-feedback.js', [], $version, true);
});

get_header();
while (have_posts()): the_post();
    // An optional leading paragraph is the introduction in the block editor.
    $blocks = parse_blocks(trim(get_the_content()));
    $intro = interviewshow_text('从笔试到终面，听听他们怎么说。');
    if (($blocks[0]['blockName'] ?? null) === 'core/paragraph') {
        $intro = wp_strip_all_tags(array_shift($blocks)['innerHTML'], true);
    }
    // Older imports include a standalone heading between rows of cards.
    $content = serialize_blocks(array_filter($blocks, static fn($block) =>
        $block['blockName'] !== 'core/heading'
        || wp_strip_all_tags($block['innerHTML'], true) !== '求职辅导情景模拟'
    ));
?>
<main id="page" class="container-fluid show-feedback">
    <div class="feedback-hero">
        <div class="show-copy">
            <div class="feedback-kicker" lang="en">Student stories</div>
            <h1 id="post-title"><span><?php the_title(); ?></span></h1>
            <p><?php echo esc_html($intro); ?></p>
        </div>
        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/feedback-stories.webp'); ?>"
             alt="" width="1200" height="512" loading="eager" fetchpriority="high" data-no-lazy="1">
    </div>
    <div class="feedback-grid">
        <?php
        // Core blocks already include paragraph tags and the editor's image alt text.
        $autop = remove_filter('the_content', 'p_wpautop', 11);
        $auto_alt = remove_filter('the_content', 'content_img_add_alt_title', 99);
        $cards = WP_HTML_Processor::create_fragment(apply_filters('the_content', $content));
        if ($autop) add_filter('the_content', 'p_wpautop', 11);
        if ($auto_alt) add_filter('the_content', 'content_img_add_alt_title', 99);

        // Keep the real src in the HTML. The dialog clones images from closed details.
        while ($cards->next_tag('IMG')) {
            $screenshot = in_array('DETAILS', $cards->get_breadcrumbs(), true);
            $cards->set_attribute('data-no-lazy', '1');
            $cards->set_attribute('loading', $screenshot ? 'lazy' : 'eager');
        }
        echo $cards->get_updated_html();
        ?>
    </div>
    <div class="feedback-contact">
        <h2><?php echo esc_html(interviewshow_text('下一轮面试，想重点练什么？')); ?></h2>
        <div class="show-actions">
            <a href="<?php echo esc_url(interviewshow_page_url('services')); ?>"><?php echo esc_html(interviewshow_text('服务与价格')); ?> <span aria-hidden="true">→</span></a>
            <a class="show-primary" href="<?php echo esc_url(interviewshow_page_url('contactus')); ?>"><?php echo esc_html(interviewshow_text('咨询面试辅导')); ?> <span aria-hidden="true">↗</span></a>
        </div>
    </div>
    <dialog aria-labelledby="feedback-title">
        <div class="feedback-head">
            <h2 id="feedback-title"><span></span><small></small></h2>
            <form method="dialog"><button aria-label="<?php echo esc_attr(interviewshow_text('关闭')); ?>">×</button></form>
        </div>
        <div class="feedback-story" data-zoom="<?php echo esc_attr(interviewshow_text('放大截图')); ?>"></div>
        <div class="feedback-controls" hidden>
            <button type="button" data-step="-1" aria-label="<?php echo esc_attr(interviewshow_text('上一张')); ?>">‹</button>
            <span role="status"></span>
            <button type="button" data-step="1" aria-label="<?php echo esc_attr(interviewshow_text('下一张')); ?>">›</button>
        </div>
    </dialog>
</main>
<?php endwhile;
get_footer();
