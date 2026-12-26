<?php
/**
 * 文章/页面左侧目录栏
 */
?>

<?php if(is_single() || is_page()):?>
    <div id="post-toc-sidebar" class="post-toc-sidebar">
        <!-- 目录区域 -->
        <div class="toc-wrapper p-block" id="toc-section">
            <div class="toc-header">
                <h5 class="toc-title">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M3 5h1m4 0h13M3 12h1m4 0h13M3 19h1m4 0h13"/>
                    </svg>
                    <span><?php _e('目录', PUOCK) ?></span>
                </h5>
            </div>
            <div class="toc-content" id="post-toc-content">
                <div class="toc-loading"><?php _e('正在加载目录...', PUOCK) ?></div>
            </div>
        </div>

        <!-- 当没有目录时显示的替代内容 -->
        <div class="toc-fallback p-block" id="toc-fallback" style="display: none;">
            <div class="toc-header">
                <h5 class="toc-title">
                    <?php pk_svg_icon('circle-info', 'pk-icon mr-2') ?>
                    <span><?php _e('页面信息', PUOCK) ?></span>
                </h5>
            </div>
            <div class="toc-fallback-content">
                <!-- 更新时间 -->
                <div class="info-item">
                    <?php pk_svg_icon('clock', 'pk-icon mr-2') ?>
                    <div class="info-text">
                        <div class="info-label"><?php _e('更新时间', PUOCK) ?></div>
                        <div class="info-value"><?php echo get_the_modified_date('Y-m-d') ?></div>
                    </div>
                </div>

                <!-- 阅读次数 -->
                <!-- 阅读次数（已移除） -->

                <!-- 字数统计 -->
                <?php if(function_exists('count_words')): ?>
                <div class="info-item">
                    <?php pk_svg_icon('file-lines', 'pk-icon mr-2') ?>
                    <div class="info-text">
                        <div class="info-label"><?php _e('字数统计', PUOCK) ?></div>
                        <div class="info-value"><?php echo count_words() ?> <?php _e('字', PUOCK) ?></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

