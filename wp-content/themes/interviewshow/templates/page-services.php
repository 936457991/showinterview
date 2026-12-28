<?php
$source = $args['source'];
$workbook = $args['layout'] === 'b';
$homeHero = !$workbook && str_starts_with(get_locale(), 'zh');
$heroClass = $workbook ? 'b-cover' : ($homeHero ? 'show-hero' : 'ahero');
$introClass = $workbook ? 'b-intro' : ($homeHero ? 'show-copy' : 'service-intro');
$items = $source['items'];
$copy = array_map('esc_html', $source['copy']);
$icons = $workbook ? [] : include __DIR__ . '/services-icons.php';
$contact_url = interviewshow_page_url('contactus');
$blog_url = get_permalink((int) get_option('page_for_posts')) ?: interviewshow_page_url('blog');
$wechat = interviewshow_contact_wechat();
?>
<main class="show-services" id="page-<?php the_ID(); ?>">
<div class="<?php echo $workbook ? 'svcB' : 'svcA'; ?>">
    <section class="<?php echo $heroClass; ?>" aria-labelledby="post-title">
        <?php if ($homeHero): ?><div class="show-wrap"><?php endif; ?>
        <div class="<?php echo $introClass; ?>">
            <?php if (!$workbook): ?>
                <div class="show-kicker"><?php echo $copy['页首小标题']; ?><span lang="en"><?php echo $copy['英文标识']; ?></span></div>
            <?php endif; ?>
            <h1 id="post-title"><span><?php the_title(); ?></span></h1>
            <?php if ($workbook): ?>
                <?php echo $source['lead']; ?>
                <p class="b-desc">下一轮面试，想重点练什么？<br>勾选需要的辅导，整理你的备考清单。</p>
            <?php else: ?>
                <p class="adesc"><?php echo preg_replace('/拆解[题題]目(?:、方案)?/u', '<span>$0</span>', $copy['页首说明']); ?></p>
                <div class="<?php echo $homeHero ? 'act show-actions' : 'act'; ?>">
                    <a class="show-primary" href="<?php echo esc_url($contact_url); ?>" data-consult>
                        <?php echo $copy['咨询按钮']; ?>
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24"><path d="M5 19 19 5M6 5h13v13"/></svg>
                    </a>
                    <a href="#options">
                        <?php echo $copy['价格按钮']; ?>
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24"><path d="M12 3v18m-7-7 7 7 7-7"/></svg>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <?php if (!$workbook):
            $art = esc_url(get_template_directory_uri() . '/assets/img/coaching-board');
            $sizes = $homeHero
                ? '(max-width: 467px) 90vw, (max-width: 767.98px) 420px, (max-width: 1153px) 46.8vw, 540px'
                : '(max-width: 740px) 200px, (max-width: 959px) 43vw, 400px';
            ?>
            <?php if ($homeHero): ?><div class="show-art"><?php endif; ?>
            <img class="aArt" alt="" src="<?php echo $art; ?>.webp" width="1448" height="1086"
                 srcset="<?php echo $art; ?>-480.webp 480w, <?php echo $art; ?>-704.webp 704w, <?php echo $art; ?>-960.webp 960w, <?php echo $art; ?>.webp 1448w"
                 sizes="<?php echo esc_attr($sizes); ?>"
                 fetchpriority="high" loading="eager" data-no-lazy="1">
            <?php if ($homeHero): ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if ($homeHero): ?></div><?php endif; ?>
    </section>
    <?php if ($workbook): ?><div class="b-workbook"><?php endif; ?>
    <section class="<?php echo $workbook ? 'b-tasks' : 'agroup'; ?>" id="options" aria-label="<?php echo esc_attr($source['copy']['服务区标题']); ?>">
        <?php if ($workbook): ?>
            <div class="b-heading">
                <strong id="b-tasks">面试准备清单</strong>
                <a class="b-jump" href="#b-note">已选 <span data-qty>0</span> 项 ↓</a>
                <span class="b-hint">可多选</span>
            </div>
            <p class="priceNote"><?php echo $copy['价格提示']; ?></p>
        <?php else: ?>
            <div class="asub">
                <p class="priceNote"><?php echo $copy['价格提示']; ?></p>
                <?php echo $source['lead']; ?>
            </div>
        <?php endif; ?>
        <div id="service-list" class="<?php echo $workbook ? 'b-list' : 'acards'; ?>">
            <?php if (!$workbook):
                // Bind the accordion before first paint. Without JS the full text stays readable.
                wp_print_inline_script_tag(file_get_contents(__DIR__ . '/../assets/js/show-service-cards.js'), ['data-no-optimize' => '1']);
            endif; ?>
            <?php foreach ($items as $i => $item):
                $price = $item['price'];
                $from = str_ends_with($price, ' 起');
                $name = $item['name'] ?: $item['title'];
                if (!$workbook):
                    $focus = $item['focus'] ?? '';
                    $hasDetails = interviewshow_has_service_details(($focus ? $item['intro'] : '') . $item['body']);
                    if (!$focus && $hasDetails) {
                        $focus = interviewshow_service_excerpt($item['intro']);
                    }
                    $details = ($focus ? $item['intro'] : '') . $item['body'];
                    $panel = 'service-info-' . $i;
                    ?>
                    <article class="abox" aria-labelledby="service-name-<?php echo $i; ?>">
                        <div class="svcCard">
                            <div class="atop">
                                <?php echo $icons[$i] ?? ''; ?>
                                <?php if ($price !== ''): ?>
                                    <span class="cost<?php echo $price === interviewshow_text('详谈') ? ' nonum' : ''; ?>">
                                        <b><?php echo esc_html($from ? substr($price, 0, -strlen(' 起')) : $price); ?><?php if ($from): ?> <i>起</i><?php endif; ?></b>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h2 id="service-name-<?php echo $i; ?>"><?php echo esc_html($name); ?></h2>
                            <?php echo $focus ? '<p>' . esc_html($focus) . '</p>' : $item['intro']; ?>
                            <div class="svcLinks">
                                <?php if ($hasDetails): ?>
                                    <button type="button" class="svcToggle" aria-controls="<?php echo esc_attr($panel); ?>" aria-expanded="false">
                                        <span class="see-more"><?php echo $copy['展开单项']; ?></span><span class="see-less"><?php echo $copy['收起单项']; ?></span>
                                        <span class="detail-name"><?php echo esc_html($name); ?></span>
                                        <svg aria-hidden="true" viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m4.5 7.5 5.5 5.5 5.5-5.5"/></svg>
                                    </button>
                                <?php endif; ?>
                                <a class="service-ask" href="<?php echo esc_url($contact_url); ?>" data-consult="<?php echo esc_attr($name); ?>"><?php echo $copy['单项咨询']; ?><span class="detail-name"><?php echo esc_html($name); ?></span><span aria-hidden="true">↗</span></a>
                            </div>
                        </div>
                        <?php if ($hasDetails): ?>
                            <div class="svcCopy" id="<?php echo esc_attr($panel); ?>">
                                <div class="svcDescription"><?php echo $details; ?></div>
                            </div>
                        <?php endif; ?>
                    </article>
                    <?php continue;
                endif;
                $title = esc_html($item['title']);
                if ($i === 0 || $i === 4) {
                    $parts = $i === 0 ? preg_split('/(?<=？)/u', $title, 2) : explode(' | ', $title);
                    $title = '<span class="phrase">' . implode('</span><span class="phrase">' . ($i === 4 ? ' | ' : ''), $parts) . '</span>';
                } elseif ($i === 1) {
                    $title = str_replace(['面试辅助的区别', ' | 帮助您脱颖而出'],
                        ['<span class="nowrap">面试辅助的区别</span>', '<span class="nowrap"> | 帮助您脱颖而出</span>'], $title);
                }
            ?>
                <article class="b-row">
                    <input id="choose<?php echo $i; ?>" type="checkbox" value="<?php echo esc_attr($item['name']); ?>" data-price="<?php echo esc_attr($price); ?>">
                    <div class="b-text">
                        <div class="b-price">
                            <span class="cost<?php echo $price === interviewshow_text('详谈') ? ' nonum' : ''; ?>">
                                <?php if ($i === 4): ?><small><?php echo esc_html($item['name']); ?></small><?php endif; ?>
                                <b><?php echo esc_html($from ? substr($price, 0, -strlen(' 起')) : $price); ?><?php if ($from): ?> <i>起</i><?php endif; ?></b>
                            </span>
                        </div>
                        <h2 class="wp-block-heading"><label for="choose<?php echo $i; ?>"><?php echo $title; ?></label></h2>
                        <?php echo $item['intro'] ?: '<p></p>'; ?>
                        <?php if (interviewshow_has_service_details($item['body'])): ?>
                            <details class="svcMore">
                                <summary>
                                    <span class="see-more"><?php echo $copy['展开单项']; ?></span><span class="see-less"><?php echo $copy['收起单项']; ?></span>
                                    <span class="detail-name">，<?php echo esc_html($item['name']); ?></span>
                                    <svg aria-hidden="true" viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m4.5 7.5 5.5 5.5 5.5-5.5"/></svg>
                                </summary>
                                <div class="svcCopy">
                                    <div class="svcDescription"><?php echo $item['body']; ?></div>
                                </div>
                            </details>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$workbook): ?>
                <div class="abox">
                    <a href="<?php echo esc_url($blog_url); ?>" class="svcCard aread"><span><?php echo $copy['案例栏目']; ?> ↗</span><strong><?php echo $copy['案例标题']; ?></strong><span><?php echo $copy['案例按钮']; ?> →</span></a>
                </div>
            <?php endif; ?>
        </div>
        <div class="endnote">
            <p><?php echo $copy['页尾提示']; ?></p>
            <?php if ($source['footer']): ?>
                <?php echo $source['footer']; ?>
            <?php else: ?>
                <p><a href="<?php echo esc_url($contact_url); ?>"><?php echo $copy['备用联系按钮']; ?> ↗</a></p>
            <?php endif; ?>
        </div>
    </section>
    <?php if ($workbook): ?>
        <aside id="b-note" aria-labelledby="b-note-title">
            <div class="b-notetop"><strong id="b-note-title" tabindex="-1">我的备考计划</strong><button data-reset type="button" disabled>清空</button></div>
            <div aria-live="polite" aria-atomic="true">
                <p class="b-count">已选 <b data-qty>0</b> 项</p>
                <p class="b-empty">还没选好？可以先从下一轮面试开始，也可以直接咨询。</p>
                <ul class="b-picked" hidden></ul>
            </div>
            <p class="b-prompt">咨询时请注明目标岗位、面试轮次和时间。</p>
            <a class="b-consult" href="<?php echo esc_url($contact_url); ?>" data-consult>咨询辅导方案 <span aria-hidden="true">↗</span></a>
        </aside>
    </div>
    <?php endif; ?>
</div>
<dialog id="svcContact" aria-labelledby="svcHeading" aria-describedby="svcSubject svcInstructions">
    <button class="svcX" type="button" aria-label="<?php echo esc_attr(interviewshow_text('关闭')); ?>">×</button>
    <div id="svcHeading"><?php echo $copy['弹窗标题']; ?></div>
    <p id="svcSubject"></p>
    <p id="svcInstructions"><?php echo $copy['弹窗说明']; ?></p>
    <?php if ($wechat): ?>
        <div class="svcWx"><strong><?php echo $copy['微信标签']; ?>　<span><?php echo esc_html($wechat); ?></span></strong><button type="button" id="svcCopy" aria-live="polite"><?php echo $copy['复制按钮']; ?></button></div>
    <?php endif; ?>
    <a href="<?php echo esc_url($contact_url); ?>"><?php echo $copy['联系方式按钮']; ?> →</a>
</dialog>
<?php edit_post_link('编辑服务页'); ?>
<?php do_action('pk_page_content_footer'); ?>
</main>
