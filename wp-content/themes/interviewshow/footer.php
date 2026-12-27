<?php if (!is_singular('post') && pk_is_checked('use_post_menu')) get_template_part('templates/module', 'menus') ?>
<!--返回顶部和底部-->
<div id="rb-float-actions">
    <?php echo apply_filters('pk_rb_float_actions','') ?>
    <button class="p-block search-modal-btn" type="button" title="<?php echo esc_attr(interviewshow_text('搜索')); ?>" aria-label="<?php echo esc_attr(interviewshow_text('搜索')); ?>">
        <?php pk_svg_icon('search', 'pk-icon puock-text') ?>
    </button>
</div>
<footer id="footer" class="footer-aid">
    <div class="container">
        <div class="footer-aid-inner">
            <p class="footer-aid-copy">Copyright &copy; 2020-2026 Interview Show. All rights reserved.</p>
            <nav class="footer-aid-links" aria-label="<?php echo esc_attr(interviewshow_text('页脚链接')); ?>">
                <a href="https://github.com/programhelp-cs/interviewAid-service/tree/main" target="_blank" rel="nofollow noopener">GitHub</a>
                <span class="footer-aid-divider" aria-hidden="true">|</span>
                <a href="<?php echo esc_url(interviewshow_page_url('privacypolicy')); ?>"><?php echo esc_html(interviewshow_text('隐私政策')); ?></a>
            </nav>
        </div>
    </div>
</footer>
</div>
<div id="gt-validate-box"></div>
<?php get_template_part('inc/metas') ?>
<?php wp_footer(); ?>
<?php if (!empty(pk_get_option('tj_code_footer', ''))): ?>
    <?php echo pk_get_option('tj_code_footer', ''); ?>
<?php endif; ?>
<?php pk_debug_print_sql_list(); ?>

<?php if(is_single() || is_page()): ?>
<script>
(function() {
    'use strict';
    
    // 生成左侧文章目录（文章页和页面通用）
    function generateTOC() {
        const tocContent = document.getElementById('post-toc-content');
        const tocSection = document.getElementById('toc-section');
        const tocFallback = document.getElementById('toc-fallback');
        
        if (!tocContent) return;
        
        const contentArea = document.querySelector('#post-main .content-main, #post-main .entry-content');
        if (!contentArea) return;
        
        const outline = document.querySelector('#post-main .article-outline');
        const headings = Array.from(contentArea.querySelectorAll('h1, h2, h3, h4'))
            .filter(h => h.textContent.trim() && !h.closest('.interviewshow-reading'));
        
        // 如果没有标题，显示替代内容
        if (headings.length === 0) {
            if (tocSection) tocSection.style.display = 'none';
            if (tocFallback) tocFallback.style.display = '';
            return;
        }
        
        // 有标题，显示目录区域
        if (tocSection) tocSection.style.display = '';
        if (tocFallback) tocFallback.style.display = 'none';
        
        const list = document.createElement('ul');
        headings.forEach((heading, index) => {
            if (!heading.id || document.getElementById(heading.id) !== heading) {
                let id = `toc-heading-${index}`;
                while (document.getElementById(id)) id += '-section';
                heading.id = id;
            }
            const item = document.createElement('li');
            item.className = 'toc-' + heading.tagName.toLowerCase();
            const link = document.createElement('a');
            link.className = 'toc-link';
            link.href = '#' + encodeURIComponent(heading.id);
            link.textContent = heading.textContent.trim();
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                // Let the browser keep fragment history and resolve the final scroll position.
                if (outline) outline.open = false;
            });
            item.appendChild(link);
            list.appendChild(item);
        });
        if (outline) {
            const mobile = window.matchMedia('(max-width: 991.98px)');
            const nav = outline.querySelector('nav');
            outline.querySelector('.outline-count').textContent = headings.length + ' 节';
            outline.hidden = false;
            const placeList = () => {
                outline.open = false;
                (mobile.matches ? nav : tocContent).replaceChildren(list);
            };
            placeList();
            mobile.addEventListener('change', placeList);
        } else {
            tocContent.replaceChildren(list);
        }
        initScrollSpy(headings, list.querySelectorAll('.toc-link'));
        if (outline && location.hash) {
            const target = headings.find(h => '#' + encodeURIComponent(h.id) === location.hash);
            if (target) requestAnimationFrame(() => target.scrollIntoView());
        }
    }

    function initScrollSpy(headings, links) {
        let active = -1;
        let ticking = false;
        function update() {
            ticking = false;
            let next = headings.length - 1;
            let start = 0;
            const activationTop = (parseFloat(getComputedStyle(headings[0]).scrollMarginTop) || 96) + 1;
            while (start < next) {
                const mid = Math.ceil((start + next) / 2);
                // The browser rounds the scroll offset to whole pixels.
                if (headings[mid].getBoundingClientRect().top <= activationTop) start = mid;
                else next = mid - 1;
            }
            if (active === next) return;
            if (active >= 0) {
                links[active].classList.remove('active');
                links[active].removeAttribute('aria-current');
            }
            active = next;
            links[active].classList.add('active');
            links[active].setAttribute('aria-current', 'location');
            const pane = links[active].closest('#post-toc-content');
            if (pane && pane.clientHeight) {
                const link = links[active].getBoundingClientRect();
                const bounds = pane.getBoundingClientRect();
                if (link.top < bounds.top || link.bottom > bounds.bottom) {
                    pane.scrollTop += link.top - bounds.top - pane.clientHeight / 3;
                }
            }
        }

        function scheduleUpdate() {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(update);
        }

        window.addEventListener('scroll', scheduleUpdate, { passive: true });
        window.addEventListener('resize', scheduleUpdate, { passive: true });
        window.addEventListener('load', scheduleUpdate, { once: true });
        update();
    }

    // 页面加载完成后生成目录
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            generateTOC();
        });
    } else {
        generateTOC();
    }
})();
</script>
<?php endif; ?>

</body>
</html>
