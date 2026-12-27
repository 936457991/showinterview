<form class="show-search" role="search" method="get" action="<?php echo esc_url($args['action'] ?? interviewshow_home_url()); ?>">
    <input type="search" name="s" value="<?php the_search_query(); ?>" aria-label="<?php echo esc_attr(interviewshow_text('搜索公司、岗位或关键词')); ?>"
           placeholder="<?php echo esc_attr($args['placeholder'] ?? interviewshow_text('搜索公司、岗位或关键词')); ?>" enterkeyhint="search" required pattern=".*\S.*">
    <button type="submit" aria-label="<?php echo esc_attr(interviewshow_text('搜索')); ?>">
        <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/>
        </svg>
    </button>
</form>
