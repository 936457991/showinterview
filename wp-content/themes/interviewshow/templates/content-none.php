<div class="p-block text-center show-no-results">
    <p><?php echo esc_html(interviewshow_text('没有找到匹配的内容，换个公司名或关键词试试。')); ?></p>
    <?php if (is_search() && function_exists('pll_current_language') && pll_current_language() && pll_current_language() !== pll_default_language()):
        $search = add_query_arg('s', rawurlencode(get_search_query(false)), pll_home_url(pll_default_language()));
        ?>
        <p><a hreflang="zh-CN" href="<?php echo esc_url($search); ?>"><?php echo esc_html(interviewshow_text('在简体中文案例中搜索')); ?> →</a></p>
    <?php endif; ?>
    <?php if ($blog_id = (int) get_option('page_for_posts')): ?>
        <a href="<?php echo esc_url(get_permalink($blog_id)); ?>"><?php echo esc_html(interviewshow_text('浏览全部面试案例')); ?> →</a>
    <?php endif; ?>
</div>
