<!--轮播图-->
<?php

use Puock\Theme\setting\options\OptionCarousel;

if (pk_is_checked('index_carousel')):
    $index_carousel_list = pk_get_option('index_carousel_list', []);
    if (is_array($index_carousel_list) && count($index_carousel_list) > 0):
        ?>
        <div id="index-banners" class="mb15">
            <?php
            $index_carousel_hide_title = pk_is_checked('index_carousel_hide_title');
            $first_item = true;
            foreach ($index_carousel_list as $item):
                if (($item['hide'] ?? false) || empty($item['img'])) continue;
                if (!$first_item) continue; // 只显示第一张图片
                ?>
                <div class="banner-item">
                    <a data-no-instant href="<?php echo $item['link'] ?? 'javascript:void(0);' ?>"
                        <?php if (isset($item['blank']) && $item['blank']) {
                            echo ' target="_blank"';
                        } ?>>
                        <img class="w-100 rounded" src="<?php echo $item['img']; ?>"
                             alt="<?php echo $item['title'] ?? ''; ?>">

                        <?php if (!$index_carousel_hide_title && isset($item['title']) && !empty($item['title'])): ?>
                            <div class="banner-title">
                                <div class="banner-title-text"><?php echo $item['title'] ?></div>
                            </div>
                        <?php endif; ?>
                    </a>
                </div>
            <?php
                $first_item = false;
            endforeach;
            ?>
        </div>
    <?php endif;endif; ?>
