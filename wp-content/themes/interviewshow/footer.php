<?php if (pk_is_checked('use_post_menu')) get_template_part('templates/module', 'menus') ?>
<!--返回顶部和底部-->
<div id="rb-float-actions">
    <?php echo apply_filters('pk_rb_float_actions','') ?>
    <button class="p-block search-modal-btn" type="button" title="<?php _e('搜索', PUOCK) ?>" aria-label="<?php _e('搜索', PUOCK) ?>">
        <?php pk_svg_icon('search', 'pk-icon puock-text') ?>
    </button>
    <?php if (pk_is_checked('theme_mode_s')): ?>
        <?php $theme_icon = (pk_theme_mode() === 'auto' ? 'circle-half-stroke' : (pk_theme_light() ? 'sun' : 'moon')); ?>
        <button class="p-block colorMode" type="button" title="<?php _e('切换主题', PUOCK) ?>" aria-label="<?php _e('切换主题', PUOCK) ?>">
            <?php pk_svg_icon($theme_icon, 'pk-icon puock-text') ?>
        </button>
    <?php endif; ?>
</div>
<footer id="footer" class="footer-aid">
    <div class="container">
        <div class="footer-aid-inner">
            <p class="footer-aid-copy">Copyright &copy; 2020-2026 Interview Show. All rights reserved.</p>
            <nav class="footer-aid-links" aria-label="<?php esc_attr_e('页脚链接', PUOCK); ?>">
                <a href="https://github.com/programhelp-cs/interviewAid-service/tree/main" target="_blank" rel="nofollow noopener">GitHub</a>
                <span class="footer-aid-divider" aria-hidden="true">|</span>
                <a href="https://interviewshow.com/privacypolicy/">隐私政策</a>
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
        
        const contentArea = document.querySelector('.entry-content, .content-main');
        if (!contentArea) return;
        
        const headings = contentArea.querySelectorAll('h1, h2, h3, h4');
        
        // 如果没有标题，显示替代内容
        if (headings.length === 0) {
            if (tocSection) tocSection.style.display = 'none';
            if (tocFallback) tocFallback.style.display = 'block';
            return;
        }
        
        // 有标题，显示目录区域
        if (tocSection) tocSection.style.display = 'block';
        if (tocFallback) tocFallback.style.display = 'none';
        
        // 定义不同标题级别的图标
        const iconMap = {
            'h1': '<svg class="pk-icon toc-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="currentColor"><path d="M3 4h18v2H3V4zm0 7h18v2H3v-2zm0 7h18v2H3v-2z"/></svg>',
            'h2': '<svg class="pk-icon toc-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="currentColor"><path d="M9 5v14l11-7z"/></svg>',
            'h3': '<svg class="pk-icon toc-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="2"/></svg>',
            'h4': '<svg class="pk-icon toc-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="1.5"/></svg>'
        };
        
        let tocHTML = '<ul>';
        headings.forEach((heading, index) => {
            const level = heading.tagName.toLowerCase();
            const text = heading.textContent.trim();
            const id = heading.id || `toc-heading-${index}`;
            const icon = iconMap[level] || iconMap['h4'];
            
            if (!heading.id) {
                heading.id = id;
            }
            
            tocHTML += `<li class="toc-${level}">
                <a href="#${id}" class="toc-link" data-target="${id}">
                    ${icon}
                    <span class="toc-text">${text}</span>
                </a>
            </li>`;
        });
        tocHTML += '</ul>';
        
        tocContent.innerHTML = tocHTML;
        
        // 添加点击滚动事件
        tocContent.querySelectorAll('.toc-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('data-target');
                const targetElement = document.getElementById(targetId);
                if (targetElement) {
                    // 避免 offsetTop 在滚动中触发不必要的布局计算：使用 viewport rect + scrollY
                    const offsetTop = (targetElement.getBoundingClientRect().top + window.scrollY) - 80;
                    window.scrollTo({
                        top: offsetTop,
                        behavior: 'smooth'
                    });
                    
                    // 更新激活状态
                    updateActiveTOC(this);
                }
            });
        });
        
        // 初始化滚动监听
        initScrollSpy();
        
        // 初始化目录内容滚动检测
        initTOCScroll();
    }
    
    // 目录内容滚动检测
    function initTOCScroll() {
        const tocContent = document.getElementById('post-toc-content');
        if (!tocContent) return;
        
        function checkScroll() {
            if (tocContent.scrollTop > 10) {
                tocContent.classList.add('is-scrolled');
            } else {
                tocContent.classList.remove('is-scrolled');
            }
        }
        
        tocContent.addEventListener('scroll', checkScroll);
        // 初始检查
        checkScroll();
    }

    // 目录吸顶兜底（解决部分页面 sticky 失效导致左侧目录滚动后消失）
    function initTOCStickyFallback() {
        // 只在桌面端启用
        const isDesktop = () => window.matchMedia && window.matchMedia('(min-width: 992px)').matches;

        const tocSidebar = document.getElementById('post-toc-sidebar');
        const sidebarCol = tocSidebar?.parentElement;
        if (!tocSidebar || !sidebarCol) return;

        // 占位符：目录 fixed 后保持列宽/高度不塌陷
        let placeholder = document.getElementById('post-toc-sidebar-placeholder');
        if (!placeholder) {
            placeholder = document.createElement('div');
            placeholder.id = 'post-toc-sidebar-placeholder';
            placeholder.style.display = 'none';
            sidebarCol.insertBefore(placeholder, tocSidebar);
        }

        const TOP_OFFSET = 80; // 与目录/标题滚动偏移保持一致

        let cached = null; // { left, width, height }
        let triggerY = null;
        let ticking = false;

        function reset() {
            tocSidebar.classList.remove('is-fixed');
            tocSidebar.style.left = '';
            tocSidebar.style.width = '';
            placeholder.style.display = 'none';
            placeholder.style.height = '';
        }

        // 尽量减少滚动中的测量：只在 init/resize 时测量并缓存
        function measure() {
            if (!isDesktop()) {
                cached = null;
                triggerY = null;
                reset();
                return;
            }

            const colRect = sidebarCol.getBoundingClientRect();
            if (colRect.width === 0 || colRect.height === 0) {
                cached = null;
                triggerY = null;
                reset();
                return;
            }

            // 测量自然位置前，确保不是 fixed（避免测到 fixed 的位置）
            const wasFixed = tocSidebar.classList.contains('is-fixed');
            if (wasFixed) reset();

            const rect = tocSidebar.getBoundingClientRect();
            cached = { left: rect.left, width: rect.width, height: tocSidebar.offsetHeight };
            triggerY = rect.top + window.scrollY - TOP_OFFSET;

            // 如果测量后已经处于触发范围，立即进入 fixed（避免跳动）
            if (window.scrollY >= triggerY) {
                placeholder.style.height = cached.height + 'px';
                placeholder.style.display = 'block';
                tocSidebar.classList.add('is-fixed');
                tocSidebar.style.left = cached.left + 'px';
                tocSidebar.style.width = cached.width + 'px';
            }
        }

        function update() {
            ticking = false;

            if (!isDesktop() || !cached || triggerY == null) {
                reset();
                return;
            }

            const y = window.scrollY;
            const fixed = tocSidebar.classList.contains('is-fixed');

            if (!fixed && y >= triggerY) {
                placeholder.style.height = cached.height + 'px';
                placeholder.style.display = 'block';
                tocSidebar.classList.add('is-fixed');
                tocSidebar.style.left = cached.left + 'px';
                tocSidebar.style.width = cached.width + 'px';
            } else if (fixed && y < triggerY) {
                reset();
            }
        }

        function onScroll() {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(update);
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', () => {
            measure();
            onScroll();
        }, { passive: true });

        measure();
        onScroll();
    }
    
    // 更新激活的目录项
    function updateActiveTOC(activeLink) {
        document.querySelectorAll('.toc-link').forEach(link => {
            link.classList.remove('active');
        });
        if (activeLink) {
            activeLink.classList.add('active');
        }
    }
    
    // 滚动监听
    function initScrollSpy() {
        let ticking = false;
        const contentArea = document.querySelector('.entry-content, .content-main');
        if (!contentArea) return;

        const headings = Array.from(contentArea.querySelectorAll('h1, h2, h3, h4'));
        if (headings.length === 0) return;

        // 获取目录容器
        const tocWrapper = document.querySelector('#post-toc-sidebar .toc-wrapper');
        const tocSidebar = document.getElementById('post-toc-sidebar');

        const HEADER_OFFSET = 100;
        let headingMeta = []; // [{ id, top }]

        // 预计算：避免每次滚动读取 offsetTop（可能触发布局计算）
        function measureHeadings() {
            headingMeta = headings.map(h => ({
                id: h.id,
                top: h.getBoundingClientRect().top + window.scrollY
            }));
        }

        function updateTOCOnScroll() {
            const scrollPos = window.scrollY + HEADER_OFFSET;
            let activeId = null;

            for (let i = headingMeta.length - 1; i >= 0; i--) {
                if (headingMeta[i].top <= scrollPos) {
                    activeId = headingMeta[i].id;
                    break;
                }
            }

            if (activeId) {
                const activeLink = document.querySelector(`.toc-link[data-target="${activeId}"]`);
                updateActiveTOC(activeLink);
            }

            // 吸顶视觉效果：以 is-fixed 为信号，避免每次滚动测量 rect
            if (tocWrapper && tocSidebar) {
                tocWrapper.classList.toggle('is-stuck', tocSidebar.classList.contains('is-fixed'));
            }

            ticking = false;
        }

        function onScroll() {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(updateTOCOnScroll);
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', () => {
            measureHeadings();
            onScroll();
        }, { passive: true });

        measureHeadings();
        updateTOCOnScroll();
    }
    
    // 页面加载完成后生成目录
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            generateTOC();
            initTOCStickyFallback();
        });
    } else {
        generateTOC();
        initTOCStickyFallback();
    }
})();
</script>
<?php endif; ?>

<!-- Language菜单样式强制注入（绕过缓存） -->
<script>
(function() {
    'use strict';
    
    // 动态注入CSS，确保Language菜单样式正确
    const style = document.createElement('style');
    style.id = 'language-menu-override';
    style.textContent = `
        /* Language子菜单：统一黑字+浅色背景（强制注入，版本:${Date.now()}） */
        #header #menus ul li#menu-item-733 .sub-menu li,
        #menus ul li#menu-item-733 .sub-menu li {
            background-color: transparent !important;
        }
        
        #header #menus ul li#menu-item-733 .sub-menu li:hover,
        #menus ul li#menu-item-733 .sub-menu li:hover {
            background-color: var(--pk-bg-box-content) !important;
        }
        
        #header #menus ul li#menu-item-733 .sub-menu li.current-language-menu-item,
        #menus ul li#menu-item-733 .sub-menu li.current-language-menu-item {
            background-color: rgba(0, 0, 0, 0.15) !important;
        }
        
        #header #menus ul li#menu-item-733 .sub-menu li a,
        #header #menus ul li#menu-item-733 .sub-menu li:hover a,
        #header #menus ul li#menu-item-733 .sub-menu li.current-language-menu-item a,
        #header #menus ul li#menu-item-733 .sub-menu li.current-language-menu-item:hover a,
        #menus ul li#menu-item-733 .sub-menu li a,
        #menus ul li#menu-item-733 .sub-menu li:hover a,
        #menus ul li#menu-item-733 .sub-menu li.current-language-menu-item a,
        #menus ul li#menu-item-733 .sub-menu li.current-language-menu-item:hover a {
            color: var(--pk-c-font) !important;
        }
    `;
    document.head.appendChild(style);
})();
</script>

</body>
</html>
