<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="only light">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta http-equiv='content-language' content='<?php echo esc_attr( str_replace( '_', '-', get_locale() ) ) ?>'>
    <?php echo pk_icon_mate(); ?>
    <?php if (!current_theme_supports('title-tag')) echo pk_get_seo_title(); ?>
    <meta name="theme-color" content="#fcfaf4">
    <?php wp_head(); ?>
    <style>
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
                 aria-valuemax="100" role="progressbar" aria-label="<?php echo esc_attr(interviewshow_text('阅读进度')); ?>"></div>
        </div>
    <?php endif; ?>
    <div id="header-box" class="<?php pk_open_box_animated('animated fadeInDown') ?>"></div>
    <header id="header"
            class="<?php pk_open_box_animated('animated fadeInDown') ?> <?php if (pk_is_checked('nav_blur')) {
                echo 'blur';
            } ?>">
        <div class="navbar">
            <div class="container">
                <a href="<?php echo esc_url(interviewshow_home_url()); ?>" id="logo" class="navbar-brand <?php if(pk_is_checked('logo_loop_light')) echo 'logo-loop-light'; ?>">
                    <span class="show-mark" aria-hidden="true"></span>
                    <span class="puock-text txt-logo tech-logo"><span class="w1">Interview</span> <span class="w2">Show</span></span>
                </a>
                <div class="d-none d-lg-block puock-links">
                    <nav id="menus" class="t-md" aria-label="<?php echo esc_attr(interviewshow_text('主导航')); ?>">
                        <?php
                        $primary_menu = get_nav_menu_object('primary');
                        echo pk_get_main_menu(false, $primary_menu);
                        ?>
                    </nav>
                </div>
                <?php get_template_part('templates/show-languages'); ?>
                <div class="mobile-menus d-flex d-lg-none puock-text">
                    <button type="button" class="mobile-menu-s" aria-label="<?php echo esc_attr(interviewshow_text('打开菜单')); ?>" aria-controls="mobile-menu" aria-expanded="false">
                        <?php pk_svg_icon('bars', 'pk-icon t-md') ?>
                    </button>
                </div>
            </div>
        </div>
    </header>
    <div id="search" class="d-none">
        <div class="w-100 d-flex justify-content-center">
            <div id="search-main" class="container p-block">
                <form class="global-search-form" action="<?php echo esc_url(interviewshow_home_url()); ?>">
                    <div class="search-layout">
                        <div class="search-input">
                            <input required type="search" name="s" class="form-control" aria-label="<?php echo esc_attr(interviewshow_text('搜索')); ?>"
                                   placeholder="<?php echo esc_attr(interviewshow_text('搜索公司、岗位或关键词')); ?>">
                        </div>
                        <div class="search-start">
                            <button type="submit" class="btn-dark btn"><?php pk_svg_icon('search', 'pk-icon mr-1') ?><?php echo esc_html(interviewshow_text('搜索')); ?></button>
                        </div>
                        <div class="search-close-btn">
                            <button type="button" class="btn-danger btn ml-1 search-modal-btn" aria-label="<?php echo esc_attr(interviewshow_text('关闭搜索')); ?>"><?php pk_svg_icon('close', 'pk-icon') ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="mobile-menu" class="d-none" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr(interviewshow_text('手机导航')); ?>">
        <div class="menus">
            <div class="p-block">
                <div class="text-end">
                    <button class="mobile-menu-close" type="button" aria-label="<?php echo esc_attr(interviewshow_text('关闭菜单')); ?>"><?php pk_svg_icon('close', 'pk-icon t-xl') ?></button>
                </div>
                <nav aria-label="<?php echo esc_attr(interviewshow_text('手机导航')); ?>">
                    <?php echo pk_get_main_menu(true, $primary_menu) ?>
                </nav>
            </div>
        </div>
    </div>
    <div id="mobile-menu-backdrop" class="modal-backdrop d-none"></div>
    <div id="search-backdrop" class="modal-backdrop d-none"></div>
