<?php
$paths = [
    'oa' => ['OA 在线笔试', '看笔试题型和解题思路'],
    'vo' => ['VO 技术面试', '看面试流程和技术追问'],
    'guide' => ['求职指南', '从投简历到谈薪'],
];
$sources = interviewshow_case_sources();
$translated = function_exists('pll_get_term') && pll_current_language() && pll_current_language() !== pll_default_language();
$search_home = $translated ? pll_home_url(pll_default_language()) : interviewshow_home_url();
$uses_fallback = false;
?>
<section class="show-paths" aria-labelledby="show-paths-title">
    <h2 id="show-paths-title"><?php echo esc_html(interviewshow_text('你在准备哪一轮？')); ?></h2>
    <div class="show-path-list">
        <?php foreach ($paths as $slug => [$title, $description]):
            $id = $sources[$slug] ?? 0;
            $local = $id && $translated ? pll_get_term($id) : $id;
            $term = $local ? get_term($local, 'category') : null;
            $fallback = $translated && (!$term || is_wp_error($term) || !$term->count);
            $uses_fallback = $uses_fallback || $fallback;
            $target = $fallback ? $id : $local;
            $url = $target ? get_category_link($target) : '';
            if (!$url || is_wp_error($url)) $url = add_query_arg('s', $slug === 'guide' ? '求职' : strtoupper($slug), $search_home);
            ?>
            <a href="<?php echo esc_url($url); ?>"<?php if ($fallback) echo ' hreflang="zh-CN"'; ?>>
                <strong><?php echo esc_html(interviewshow_text($title)); ?></strong>
                <span><?php echo esc_html(interviewshow_text($description)); ?></span>
                <span aria-hidden="true">→</span>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="show-path-links">
        <a href="<?php echo esc_url(interviewshow_page_url('services') . '#options'); ?>"><?php echo esc_html(interviewshow_text('查看服务与价格')); ?> <span aria-hidden="true">↗</span></a>
        <nav aria-label="<?php echo esc_attr(interviewshow_text('按公司找面经')); ?>">
            <?php $company_search = $uses_fallback ? $search_home : interviewshow_home_url();
            foreach (['Google', 'Amazon', 'Microsoft'] as $company): ?>
                <a href="<?php echo esc_url(add_query_arg('s', $company, $company_search)); ?>"<?php if ($uses_fallback) echo ' hreflang="zh-CN"'; ?>><?php echo esc_html($company); ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
    <?php if ($uses_fallback): ?><small><?php echo esc_html(interviewshow_text('暂无译文的案例将以简体中文展示。')); ?></small><?php endif; ?>
</section>
