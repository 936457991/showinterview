<?php get_header() ?>

    <div id="content" class="mt15 container-fluid min-height-container">
        <?php get_template_part('templates/box', 'global-top') ?>
        <?php echo pk_breadcrumbs() ?>

        <div class="row row-cols-1">
            <div class="col-lg-12 col-md-12 <?php pk_open_box_animated('animated fadeInLeft') ?> ">

                <?php if(have_posts()): ?>

                <?php get_template_part('templates/module','posts') ?>

                <?php else:?>

                    <?php get_template_part('templates/content','none') ?>

                <?php endif;?>


            </div>
        </div>

        <?php get_template_part('templates/box', 'global-bottom') ?>


    </div>



<?php get_footer() ?>
