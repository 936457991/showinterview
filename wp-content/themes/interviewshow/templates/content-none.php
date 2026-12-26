<div class="show-list-tools show-index">
    <?php if (is_search()): ?><p>搜索结果 <em>0</em></p><?php endif; ?>
    <?php get_template_part('templates/show-search'); ?>
</div>
<div class="p-block text-center">
    <p>没有找到匹配的内容，换个公司名或关键词试试。</p>
    <?php if ($blog_id = (int) get_option('page_for_posts')): ?>
        <a href="<?php echo esc_url(get_permalink($blog_id)); ?>">浏览全部面试案例 →</a>
    <?php endif; ?>
</div>
