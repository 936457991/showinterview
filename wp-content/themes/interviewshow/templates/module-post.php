<!--文章ID：<?php the_ID() ?> -->
<?php if (pk_post_style_list()): ?>
    <article class="block card-plain post-item p-block post-item-list">
        <?php $pk_fixed_excerpt = pk_get_fixed_excerpt(get_the_ID()); ?>
        <div class="thumbnail">
            <a class="t-sm  ww" <?php pk_link_target() ?> href="<?php the_permalink() ?>">
                <img title="<?php the_title() ?>"
                     alt="<?php the_title() ?>" <?php echo pk_get_lazy_img_info(get_post_images(), '', 280, 160) ?> />
            </a>
        </div>
        <div class="post-info">
            <div class="info-top">
                <h2 class="info-title">
                    <?php if (is_sticky()): ?><span class="badge bg-danger"><?php pk_svg_icon('bolt-lightning', 'pk-icon') ?>置顶</span><?php endif; ?>
                    <?php echo get_post_category_link('badge d-none d-md-inline-block bg-' . pk_get_color_tag(['danger', 'warning', 'dark']) . ' ahfff') ?>
                    <a class="a-link" title="<?php the_title() ?>" <?php pk_link_target() ?>
                       href="<?php the_permalink() ?>"><?php the_title() ?></a>
                </h2>
                <?php if ($pk_fixed_excerpt !== ''): ?>
                    <div class="info-meta c-sub text-2line d-none d-md-block">
                        <?php echo $pk_fixed_excerpt; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="info-footer w-100">
                <div>
                    <span class="t-sm c-sub">
                    </span>
                </div>
                <div>
                    <?php echo get_post_category_link('c-sub-a t-sm ml-md-2 line-h-20 d-inline-block d-md-none') ?>
                    <span class="t-sm ml-md-2 c-sub line-h-20 d-none d-md-inline-block"><?php pk_svg_icon('clock', 'pk-icon') ?> <?php pk_get_post_date() ?></span>
                </div>
            </div>
        </div>
        <span class="title-l-c bg-primary"></span>
    </article>
<?php else: ?>
    <article class="block card-plain post-item col-lg-3 col-md-6 col-12 post-item-card">
        <?php $pk_fixed_excerpt = pk_get_fixed_excerpt(get_the_ID()); ?>
        <div class="p-block post-item-block">
            <div class="thumbnail">
                <a class="t-sm ww" <?php pk_link_target() ?> href="<?php the_permalink() ?>">
                    <img title="<?php the_title() ?>"
                         alt="<?php the_title() ?>" <?php echo pk_get_lazy_img_info(get_post_images(), '', 200, 150) ?> />
                </a>
            </div>
            <div class="post-info">
                <h2 class="info-title">
                    <?php if (is_sticky()): ?><span class="badge bg-danger"><?php pk_svg_icon('bolt-lightning', 'pk-icon') ?>置顶</span><?php endif; ?>
                    <?php echo get_post_category_link('badge d-none d-md-inline-block bg-' . pk_get_color_tag(['danger', 'warning', 'dark']) . ' ahfff') ?>
                    <a class="a-link puock-text" title="<?php the_title() ?>" <?php pk_link_target() ?>
                       href="<?php the_permalink() ?>"><?php the_title() ?></a>
                </h2>
                <?php if ($pk_fixed_excerpt !== ''): ?>
                    <div class="info-meta c-sub">
                        <div class="text-2line">
                            <?php echo $pk_fixed_excerpt; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="info-footer w-100">
                    <div>
                   <span class="t-sm c-sub">
                    </span>
                    </div>
                    <div>
                        <?php echo get_post_category_link('c-sub-a t-sm ml-md-2 line-h-20 d-inline-block d-md-none') ?>
                        <span class="t-sm ml-md-2 c-sub line-h-20 d-none d-md-inline-block"><?php pk_svg_icon('clock', 'pk-icon') ?> <?php pk_get_post_date() ?></span>
                    </div>
                </div>
            </div>
        </div>
    </article>
<?php endif; ?>
