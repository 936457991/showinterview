<?php get_header() ?>

    <div id="content" role="main" class="mt15 container-fluid">
        <?php $cats = get_category_child($cat); ?>
        <?php if ($cats): ?>
            <div class="cat-top-info">
                <div class="mt10 row pl-3 child-cat">
                    <?php foreach ($cats as $catItem): ?>
                        <div class="col-lg-2 col-md-3 col-sm-4 col-6 pl-0 text-center">
                            <a href="<?php echo esc_url($catItem['url']); ?>" class="a-link t-md ta3 p-block pt-2 pb-2 d-inline-block w-100 abhl ww">
                                <span><?php echo esc_html($catItem['item']->name); ?></span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php get_template_part('templates/box', 'global-top') ?>
        <div class="row row-cols-1">
            <div class="col-lg-12 col-md-12 <?php pk_open_box_animated('animated fadeInLeft') ?> ">
                <?php get_template_part('templates/module', 'posts') ?>
            </div>
        </div>
        <?php get_template_part('templates/box', 'global-bottom') ?>
    </div>

<?php get_footer() ?>
