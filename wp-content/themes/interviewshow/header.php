<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta http-equiv='content-language' content='<?php echo esc_attr( str_replace( '_', '-', get_locale() ) ) ?>'>
    <?php echo pk_icon_mate(); ?>
    <?php if (!current_theme_supports('title-tag')) echo pk_get_seo_title(); ?>
    <meta name="theme-color" content="<?php echo esc_attr( pk_get_option( 'style_color_primary', '#1c60f3' ) ); ?>">
    <?php wp_head(); ?>
    <style>
        /* Logo: default is responsive (detailed styling in assets/css/beautify.css) */
        #logo{
            display: inline-block;
            margin: 0 auto !important;
            text-align: center;
        }
        #logo img{
            max-width: 100%;
            height: auto;
            object-fit: contain;
        }
        #logo .txt-logo{
            display: inline-block;
            line-height: 1.1;
            vertical-align: middle;
        }

        /* Desktop sidebar: keep logo centered above the menu */
        @media (min-width: 992px){
            #header .navbar > .container{
                display: flex;
                flex-direction: column;
                align-items: center;
            }
            #header .navbar-brand{
                margin-right: 0 !important;
            }
        }

        /* A11y: 清晰的键盘焦点样式（提升无障碍分数） */
        a:focus-visible,
        button:focus-visible,
        [role="button"]:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible {
            outline: 2px solid var(--pk-c-primary);
            outline-offset: 2px;
        }

        /* A11y: 浮动按钮用 button 语义时，重置默认按钮样式，保持原UI */
        #rb-float-actions button.p-block {
            border: 0;
            background: transparent;
            padding: 0;
            cursor: pointer;
        }
        
        /* 自定义4列卡片布局样式 */
        @media (min-width: 992px) {
            #posts .post-item-card {
                padding-left: 7px !important;
                padding-right: 7px !important;
            }
            #posts .post-item-card:nth-child(4n+1) {
                padding-left: 0 !important;
            }
            #posts .post-item-card:nth-child(4n) {
                padding-right: 0 !important;
            }
        }
        /* 中等屏幕保持2列布局 */
        @media (min-width: 768px) and (max-width: 991px) {
            #posts .post-item-card {
                padding-left: 7px !important;
                padding-right: 7px !important;
            }
            #posts .post-item-card:nth-child(2n+1) {
                padding-left: 0 !important;
            }
            #posts .post-item-card:nth-child(2n) {
                padding-right: 0 !important;
            }
        }

        /* 左侧文章目录样式 */
        #post-toc-sidebar {
            padding-right: 15px;
        }

        /* 目录吸顶兜底：某些布局下 sticky 失效时，由JS加 .is-fixed 强制固定 */
        @media (min-width: 992px) {
            #post-toc-sidebar.is-fixed {
                position: fixed !important;
                top: 80px !important;
                z-index: 2000;
            }
        }
        
        #post-toc-sidebar .toc-wrapper {
            position: sticky;
            top: 80px;
            max-height: calc(100vh - 100px);
            overflow: hidden;
            padding: 0;
            z-index: 100;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        /* 滚动时增强效果 */
        #post-toc-sidebar .toc-wrapper.is-stuck {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            background-color: var(--pk-bg-box);
        }
        
        /* 确保目录始终可见 */
        @media (min-width: 992px) {
            #post-toc-sidebar .toc-wrapper {
                position: -webkit-sticky;
                position: sticky;
            }
        }
        
        /* 目录标题固定不滚动 */
        #post-toc-sidebar .toc-header {
            flex-shrink: 0;
            padding: 15px 15px 10px 15px;
            margin: 0;
            background-color: var(--pk-bg-box);
            position: relative;
            z-index: 2;
        }
        
        /* 目录内容可滚动 */
        #post-toc-sidebar .toc-content {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 0 15px 15px 15px;
            scroll-behavior: smooth;
            position: relative;
        }
        
        /* 滚动渐变提示（顶部） */
        #post-toc-sidebar .toc-content::before {
            content: '';
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            height: 20px;
            background: linear-gradient(to bottom, var(--pk-bg-box) 0%, transparent 100%);
            pointer-events: none;
            z-index: 1;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        /* 滚动时显示顶部渐变 */
        #post-toc-sidebar .toc-content.is-scrolled::before {
            opacity: 1;
        }
        
        /* 滚动渐变提示（底部） */
        #post-toc-sidebar .toc-content::after {
            content: '';
            position: sticky;
            bottom: 0;
            left: 0;
            right: 0;
            height: 20px;
            background: linear-gradient(to top, var(--pk-bg-box) 0%, transparent 100%);
            pointer-events: none;
            z-index: 1;
            margin-top: -20px;
        }
        
        /* 目录标题样式 */
        #post-toc-sidebar .toc-title {
            font-size: 16px;
            margin: 0;
            display: flex;
            align-items: center;
            color: var(--pk-c-font);
            font-weight: 600;
        }
        
        #post-toc-sidebar .toc-header {
            border-bottom: 2px solid var(--pk-c-primary);
        }
        
        #post-toc-sidebar .toc-content ul {
            list-style: none;
            padding-left: 0;
            margin: 0;
        }
        
        #post-toc-sidebar .toc-content li {
            margin-bottom: 8px;
            line-height: 1.6;
        }
        
        #post-toc-sidebar .toc-content a {
            color: var(--pk-c-sub);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 5px 10px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        
        /* 目录SVG图标样式 */
        #post-toc-sidebar .toc-icon {
            width: 14px;
            height: 14px;
            margin-right: 8px;
            flex-shrink: 0;
            opacity: 0.6;
            transition: all 0.3s;
        }
        
        #post-toc-sidebar .toc-content a:hover .toc-icon,
        #post-toc-sidebar .toc-content a.active .toc-icon {
            opacity: 1;
            color: var(--pk-c-primary);
        }
        
        #post-toc-sidebar .toc-text {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        #post-toc-sidebar .toc-content a:hover {
            color: var(--pk-c-primary);
            background-color: var(--pk-bg-box-content);
            border-left-color: var(--pk-c-primary);
        }
        
        #post-toc-sidebar .toc-content a.active {
            color: var(--pk-c-primary);
            background-color: var(--pk-bg-box-content);
            border-left-color: var(--pk-c-primary);
            font-weight: 600;
        }
        
        #post-toc-sidebar .toc-content .toc-h1 {
            font-weight: 600;
        }
        
        #post-toc-sidebar .toc-content .toc-h1 .toc-icon {
            width: 16px;
            height: 16px;
        }
        
        #post-toc-sidebar .toc-content .toc-h2 {
            padding-left: 15px;
        }
        
        #post-toc-sidebar .toc-content .toc-h2 .toc-icon {
            width: 14px;
            height: 14px;
        }
        
        #post-toc-sidebar .toc-content .toc-h3 {
            padding-left: 30px;
            font-size: 13px;
        }
        
        #post-toc-sidebar .toc-content .toc-h3 .toc-icon {
            width: 12px;
            height: 12px;
        }
        
        #post-toc-sidebar .toc-content .toc-h4 {
            padding-left: 45px;
            font-size: 12px;
        }
        
        #post-toc-sidebar .toc-content .toc-h4 .toc-icon {
            width: 10px;
            height: 10px;
        }
        
        #post-toc-sidebar .toc-loading {
            text-align: center;
            color: var(--pk-c-sub);
            padding: 20px 0;
        }
        
        /* 滚动条样式 - 应用到目录内容区 */
        #post-toc-sidebar .toc-content::-webkit-scrollbar {
            width: 6px;
        }
        
        #post-toc-sidebar .toc-content::-webkit-scrollbar-track {
            background: transparent;
        }
        
        #post-toc-sidebar .toc-content::-webkit-scrollbar-thumb {
            background-color: var(--pk-c-border);
            border-radius: 3px;
        }
        
        #post-toc-sidebar .toc-content::-webkit-scrollbar-thumb:hover {
            background-color: var(--pk-c-primary);
        }
        
        /* 文章内容宽度优化 */
        @media (min-width: 992px) {
            #post .entry-content,
            #post .entry-content-box {
                max-width: 100%;
            }
        }

        /* 修复子菜单间隙问题，防止鼠标移动时菜单消失 */
        #menus ul .sub-menu {
            top: 65px !important;
            padding-top: 0 !important;
        }
        
        /* 为主菜单项添加伪元素，扩展悬停区域（更大的缓冲区） */
        #menus ul li {
            position: relative;
        }
        
        #menus ul li:hover::before {
            content: '';
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            height: 10px;
            z-index: 999;
            background: transparent;
            pointer-events: auto;
        }
        
        /* 子菜单显示时保持连接 */
        #menus ul li:hover .sub-menu {
            display: block !important;
        }

        /* 防止子菜单被正文/侧边栏遮挡（提高层级，并避免被容器裁剪） */
        #menus ul .sub-menu {
            z-index: 100000 !important;
        }
        
        /* 扩展子菜单的悬停区域 */
        #menus ul .sub-menu::before {
            content: '';
            position: absolute;
            top: -10px;
            left: 0;
            right: 0;
            height: 10px;
            background: transparent;
        }

        /* 修复「右侧竖排导航」下 Language 子菜单被固定到屏幕中间导致的 hover 断开问题
           让 Language 子菜单和其他子菜单一样，贴着菜单项弹出（无大间隙） */
        @media (min-width: 992px) {
            /* 右侧竖排导航模式下，确保 header 不裁剪子菜单，且层级足够高 */
            #header,
            #header > .navbar,
            #header #menus {
                overflow: visible !important;
            }
            #header {
                z-index: 99999 !important;
            }

            #header #menus li.lang-item > .sub-menu,
            #header #menus #menu-item-733 > .sub-menu {
                position: absolute !important;
                top: 0 !important;
                right: 100% !important;
                left: auto !important;
                bottom: auto !important;
                transform: none !important;
            }
        }

        /* 修复浅色主题下子菜单文字颜色，确保可读性 */
        #menus ul .sub-menu li a {
            color: var(--pk-c-font) !important;
        }
        
        /* 子菜单悬停/当前菜单项状态 - 背景色和文字色（Language 的“当前语言”不走主题色选中态） */
        #menus ul .sub-menu li:hover,
        #menus ul .sub-menu li.menu-current,
        #menus ul .sub-menu li.current-menu-item {
            background-color: var(--pk-c-primary) !important;
        }
        
        #menus ul .sub-menu li:hover a,
        #menus ul .sub-menu li.menu-current a,
        #menus ul .sub-menu li.current-menu-item a {
            color: var(--pk-c-light) !important;
        }

        /* Language 整个子菜单：统一取消主题色，全部使用浅色背景+黑字 */
        /* 针对 #menu-item-733（Language菜单）的所有子菜单项 */
        #header #menus ul li#menu-item-733 .sub-menu li,
        #menus ul li#menu-item-733 .sub-menu li {
            background-color: transparent !important;
        }
        
        /* Language 子菜单项 hover 时：浅色背景（不用主题色） */
        #header #menus ul li#menu-item-733 .sub-menu li:hover,
        #menus ul li#menu-item-733 .sub-menu li:hover {
            background-color: var(--pk-bg-box-content) !important;
        }
        
        /* Language 当前选中语言：加深背景色（rgba半透明，深浅主题通用） */
        #header #menus ul li#menu-item-733 .sub-menu li.current-language-menu-item,
        #menus ul li#menu-item-733 .sub-menu li.current-language-menu-item {
            background-color: rgba(0, 0, 0, 0.15) !important;
        }
        
        /* Language 所有子菜单项的文字：黑色（包括normal和hover状态） */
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

        /* Language 子菜单（桌面端）：
           之前用 position:fixed 把菜单放到远离触发点的位置，中间会出现“hover 空隙”，鼠标移动过去就会消失。
           改为：submenu 仍然脱离裁剪，但用 position:absolute 贴在触发项左侧（无缝衔接），并用 opacity/visibility 控制显隐。 */
        @media (min-width: 992px){
            #menus ul li#menu-item-733,
            #header #menus ul li#menu-item-733{
                position: relative !important;
                z-index: 200000 !important;
            }

            #menus ul li#menu-item-733 > .sub-menu,
            #header #menus ul li#menu-item-733 > .sub-menu{
                display: block !important; /* 关键：永远存在，鼠标才能移入 */
                /* Fixed-position portal: avoid being clipped by the right sidebar scroll container */
                position: fixed !important;
                right: calc(var(--pk-nav-w, 200px) - 2px) !important; /* 与导航边缘轻微重叠，避免 1-2px hover 断层 */
                left: auto !important;
                top: var(--pk-lang-top, 50%) !important; /* JS 会在打开时设置精确 top，fallback 50% */
                bottom: auto !important;
                transform: translateY(-50%) !important;
                z-index: 350001 !important; /* 提升层级，避免被正文/图片遮挡 */
                overflow: visible !important;
                width: 260px !important;
                max-width: min(260px, calc(100vw - var(--pk-nav-w, 200px) - 24px)) !important;
                box-shadow: 0 12px 28px rgba(0,0,0,.18) !important;

                /* 默认隐藏（通过 opacity/visibility） */
                opacity: 0 !important;
                visibility: hidden !important;
                pointer-events: none !important;
                /* 不要消失太快：visibility 延迟 220ms（鼠标移动到子菜单更从容） */
                transition: opacity 0.14s ease, visibility 0s linear 0.22s !important;
            }

            /* 父 li hover / focus-within 或子菜单 hover 时显示 */
            #menus ul li#menu-item-733:hover > .sub-menu,
            #menus ul li#menu-item-733:focus-within > .sub-menu,
            #menus ul li#menu-item-733 > .sub-menu:hover,
            #header #menus ul li#menu-item-733:hover > .sub-menu,
            #header #menus ul li#menu-item-733:focus-within > .sub-menu,
            #header #menus ul li#menu-item-733 > .sub-menu:hover{
                opacity: 1 !important;
                visibility: visible !important;
                pointer-events: auto !important;
                transition: opacity 0.12s ease, visibility 0s linear 0s !important;
            }
        }

        /* 强制：导航固定在右侧（覆盖可能把导航放左侧的样式） */
        @media (min-width: 992px) {
            body{
                padding-left: 0 !important;
                padding-right: var(--pk-nav-w, 200px) !important;
            }
            #header{
                position: fixed !important;
                top: 0 !important;
                right: 0 !important;
                left: auto !important;
                width: var(--pk-nav-w, 200px) !important;
                height: 100vh !important;
                /* 关键：提升整个右侧导航层级，避免 Language 下拉被正文（图片/卡片）盖住 */
                z-index: 300000 !important;
                border-left: 1px solid var(--pk-c-border) !important;
                border-right: 0 !important;
                overflow-y: auto !important;
                overflow-x: hidden !important;
            }
            #header > .navbar{
                position: static !important;
                width: 100% !important;
                height: 100% !important;
                background: transparent !important;
                box-shadow: none !important;
                z-index: 300000 !important;
            }
            #header .navbar > .container{
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding-left: 12px !important;
                padding-right: 12px !important;
            }
            #rb-float-actions{
                right: calc(var(--pk-nav-w, 200px) + 10px) !important;
            }
        }

        /* 再兜底一次：只对 Language 子菜单禁用过渡/动画（闪烁的根因通常来自 li 的 transition: all） */
        #menus ul li#menu-item-733 > a,
        #menus ul li#menu-item-733 .sub-menu li,
        #menus ul li#menu-item-733 .sub-menu li a,
        #header #menus ul li#menu-item-733 > a,
        #header #menus ul li#menu-item-733 .sub-menu li,
        #header #menus ul li#menu-item-733 .sub-menu li a {
            transition: none !important;
            animation: none !important;
        }

        /* 注：右侧竖排导航的语言子菜单选中态也遵循“浅色背景+黑字”，无需额外覆盖 */
        
        /* 确保第一个和最后一个项目的圆角 */
        #menus ul .sub-menu li:hover:first-child,
        #menus ul .sub-menu li.menu-current:first-child,
        #menus ul .sub-menu li.current-lang:first-child {
            border-top-left-radius: 6px;
            border-top-right-radius: 6px;
        }
        
        #menus ul .sub-menu li:hover:last-child,
        #menus ul .sub-menu li.menu-current:last-child,
        #menus ul .sub-menu li.current-lang:last-child {
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 6px;
        }

        /* 目录替代内容样式 - 当页面没有标题时显示 */
        .toc-fallback {
            padding: 15px;
        }
        
        .toc-fallback-content {
            padding-top: 10px;
        }
        
        .toc-fallback .info-item {
            display: flex;
            align-items: flex-start;
            padding: 12px 0;
            border-bottom: 1px solid var(--pk-c-border);
        }
        
        .toc-fallback .info-item:last-of-type {
            border-bottom: none;
        }
        
        .toc-fallback .info-item .pk-icon {
            color: var(--pk-c-primary);
            margin-top: 2px;
            flex-shrink: 0;
        }
        
        .toc-fallback .info-text {
            flex: 1;
        }
        
        .toc-fallback .info-label {
            font-size: 12px;
            color: var(--pk-c-sub);
            margin-bottom: 4px;
        }
        
        .toc-fallback .info-value {
            font-size: 14px;
            color: var(--pk-c-font);
            font-weight: 500;
        }

        /* 图片大小限制 - 防止图片过大 */
        .entry-content img,
        .content-main img,
        .post-content img,
        .page-content img,
        article img {
            max-width: 100% !important;
            height: auto !important;
            display: block;
            margin: 20px auto;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        /* 图片响应式处理 */
        @media (min-width: 768px) {
            .entry-content img,
            .content-main img,
            .post-content img,
            .page-content img,
            article img {
                max-width: 100%;
            }
        }

        /* 小图片不要拉伸 */
        .entry-content img[width],
        .content-main img[width] {
            max-width: 100%;
            width: auto;
        }

        /* 图片容器 */
        .entry-content p img,
        .content-main p img {
            margin: 20px auto;
        }

        /* 图片链接包裹时的处理 */
        .entry-content a img,
        .content-main a img {
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .entry-content a:hover img,
        .content-main a:hover img {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* WordPress图片对齐类 */
        .entry-content .alignleft,
        .content-main .alignleft {
            float: left;
            margin: 10px 20px 10px 0;
            max-width: 50%;
        }

        .entry-content .alignright,
        .content-main .alignright {
            float: right;
            margin: 10px 0 10px 20px;
            max-width: 50%;
        }

        .entry-content .aligncenter,
        .content-main .aligncenter {
            display: block;
            margin: 20px auto;
            clear: both;
        }

        /* 图片说明文字 */
        .entry-content .wp-caption,
        .content-main .wp-caption {
            max-width: 100% !important;
        }

        .entry-content .wp-caption-text,
        .content-main .wp-caption-text {
            font-size: 13px;
            color: var(--pk-c-sub);
            text-align: center;
            padding: 8px 0;
            margin-top: 8px;
        }

        /* 图库（多图）样式 */
        .entry-content .gallery,
        .content-main .gallery {
            margin: 20px 0;
        }

        .entry-content .gallery-item,
        .content-main .gallery-item {
            display: inline-block;
            text-align: center;
            vertical-align: top;
            width: 100%;
            padding: 5px;
        }

        /* 响应式图库 */
        @media (min-width: 768px) {
            .entry-content .gallery-columns-2 .gallery-item,
            .content-main .gallery-columns-2 .gallery-item {
                width: 50%;
            }
            
            .entry-content .gallery-columns-3 .gallery-item,
            .content-main .gallery-columns-3 .gallery-item {
                width: 33.33%;
            }
            
            .entry-content .gallery-columns-4 .gallery-item,
            .content-main .gallery-columns-4 .gallery-item {
                width: 25%;
            }
        }
    </style>
    <?php if (!empty(pk_get_option('tj_code_header', ''))): ?>
        <?php echo pk_get_option('tj_code_header', ''); ?>
    <?php endif; ?>
</head>
<body class="puock-<?php echo pk_theme_mode();
echo current_theme_supports('custom-background') ? ' custom-background' : ''; ?>">
<div>
    <?php if (is_single()): ?>
        <div class="progress" id="page-read-progress">
            <div class="progress-bar progress-bar-striped progress-bar-animated" aria-valuenow="0" aria-valuemin="0"
                 aria-valuemax="100" role="progressbar"></div>
        </div>
    <?php endif; ?>
    <div id="header-box" class="<?php pk_open_box_animated('animated fadeInDown') ?>"></div>
    <header id="header"
            class="<?php pk_open_box_animated('animated fadeInDown') ?> <?php if (pk_is_checked('nav_blur')) {
                echo 'blur';
            } ?>">
        <div class="navbar navbar-dark shadow-sm">
            <div class="container">
                <a href="<?php echo home_url() ?>" id="logo" class="navbar-brand <?php if(pk_is_checked('logo_loop_light')) echo 'logo-loop-light'; ?>">
                    <span class="puock-text txt-logo tech-logo"><span class="w1">Interview</span> <span class="w2">Show</span></span>
                </a>
                <div class="d-none d-lg-block puock-links">
                    <div id="menus" class="t-md ">
                        <?php echo pk_get_main_menu() ?>
                    </div>
                </div>
                <div class="mobile-menus d-block d-lg-none p-1 puock-text">
                    <?php pk_svg_icon('bars', 'pk-icon t-md mr-2 mobile-menu-s') ?>
                    <?php if (pk_is_checked('theme_mode_s')): ?>
                        <?php 
                            $theme_icon = (pk_theme_mode() === 'auto' ? 'circle-half-stroke' : (pk_theme_light() ? 'sun' : 'moon'));
                            pk_svg_icon($theme_icon, 'pk-icon colorMode t-md mr-2');
                        ?>
                    <?php endif; ?>
                    <?php pk_svg_icon('search', 'pk-icon search-modal-btn t-md position-relative') ?>
                </div>
            </div>
        </div>
    </header>
    <div id="search" class="d-none">
        <div class="w-100 d-flex justify-content-center">
            <div id="search-main" class="container p-block">
                <form class="global-search-form" action="<?php echo home_url() ?>">
                    <div class="search-layout">
                        <div class="search-input">
                            <input required type="text" name="s" class="form-control"
                                   placeholder="<?php _e('请输入搜索关键字', PUOCK) ?>">
                        </div>
                        <div class="search-start">
                            <button type="submit" class="btn-dark btn"><?php pk_svg_icon('search', 'pk-icon mr-1') ?><?php _e('搜索', PUOCK) ?></button>
                        </div>
                        <div class="search-close-btn">
                            <button type="button" class="btn-danger btn ml-1 search-modal-btn"><?php pk_svg_icon('close', 'pk-icon') ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="mobile-menu" class="d-none">
        <div class="menus">
            <div class="p-block">
                <div class="text-end"><?php pk_svg_icon('close', 'pk-icon t-xl puock-link mobile-menu-close ta3') ?></div>
                <nav>
                    <?php echo pk_get_main_menu(true) ?>
                </nav>
            </div>
        </div>
    </div>
    <div id="mobile-menu-backdrop" class="modal-backdrop d-none"></div>
    <div id="search-backdrop" class="modal-backdrop d-none"></div>
