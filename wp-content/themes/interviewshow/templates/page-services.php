<?php
$source = $args['source'];
$workbook = $args['layout'] === 'b';
$items = interviewshow_service_offers(get_the_ID());
$icons = !$workbook && is_readable(__DIR__ . '/services-icons.php') ? include __DIR__ . '/services-icons.php' : [];
$contact_url = home_url('/contactus/');
$blog_url = get_permalink((int) get_option('page_for_posts')) ?: home_url('/blog/');
$wechat = interviewshow_contact_wechat();
?>
<main class="show-services" id="page-<?php the_ID(); ?>">
<div class="<?php echo $workbook ? 'svcB' : 'svcA'; ?>">
    <section class="<?php echo $workbook ? 'b-cover' : 'ahero'; ?>" aria-labelledby="post-title">
        <div class="<?php echo $workbook ? 'b-intro' : 'service-intro'; ?>">
            <?php if (!$workbook): ?>
                <div class="show-kicker">北美技术面试<span lang="en">INTERVIEW SHOW</span></div>
            <?php endif; ?>
            <h1 id="post-title"><span><?php the_title(); ?></span></h1>
            <?php echo $source['lead']; ?>
            <?php if ($workbook): ?>
                <p class="b-desc">下一轮面试，想重点练什么？<br>勾选需要的辅导，整理你的备考清单。</p>
            <?php else: ?>
                <p class="adesc">从第一场笔试到系统设计面试，和导师一起拆解题目、比较方案，练习怎样回答追问。</p>
                <div class="act">
                    <a href="<?php echo esc_url($contact_url); ?>" data-consult>咨询面试辅导 <span aria-hidden="true">↗</span></a>
                    <a href="#options">查看价格 <span aria-hidden="true">↓</span></a>
                </div>
            <?php endif; ?>
        </div>
        <?php if (!$workbook): ?><div class="aArt" aria-hidden="true"></div><?php endif; ?>
    </section>
    <?php if ($workbook): ?><div class="b-workbook"><?php endif; ?>
    <section class="<?php echo $workbook ? 'b-tasks' : 'agroup'; ?>" id="options" aria-label="服务与价格">
        <?php if ($workbook): ?>
            <div class="b-heading">
                <strong id="b-tasks">面试准备清单</strong>
                <a class="b-jump" href="#b-note">已选 <span data-qty>0</span> 项 ↓</a>
                <span class="b-hint">可多选</span>
            </div>
        <?php else: ?>
            <div class="asub">
                <strong>服务与价格</strong>
                <button type="button" class="toggleAll" aria-expanded="false" aria-controls="service-list" hidden>展开全部详情</button>
            </div>
        <?php endif; ?>
        <p class="priceNote">价格以美元计。预约前请确认辅导内容和时长。</p>
        <div id="service-list" class="<?php echo $workbook ? 'b-list' : 'acards'; ?>">
            <?php foreach ($items as $i => $item):
                $price = $item['price'];
                $from = str_ends_with($price, ' 起');
                $title = esc_html($source['titles'][$i]);
                if ($i === 0 || $i === 4) {
                    $parts = $i === 0 ? preg_split('/(?<=？)/u', $title, 2) : explode(' | ', $title);
                    $title = '<span class="phrase">' . implode('</span><span class="phrase">' . ($i === 4 ? ' | ' : ''), $parts) . '</span>';
                } elseif ($i === 1) {
                    $title = str_replace(['面试辅助的区别', ' | 帮助您脱颖而出'],
                        ['<span class="nowrap">面试辅助的区别</span>', '<span class="nowrap"> | 帮助您脱颖而出</span>'], $title);
                }
            ?>
                <article class="<?php echo $workbook ? 'b-row' : 'abox'; ?>">
                    <?php if ($workbook): ?>
                        <input id="choose<?php echo $i; ?>" type="checkbox" value="<?php echo esc_attr($item['name']); ?>" data-price="<?php echo esc_attr($price); ?>">
                        <div class="b-text">
                    <?php endif; ?>
                    <div class="<?php echo $workbook ? 'b-price' : 'atop'; ?>">
                        <?php echo $icons[$i] ?? ''; ?>
                        <span class="cost<?php echo $price === '详谈' ? ' nonum' : ''; ?>">
                            <?php if ($i === 4): ?><small>单项辅导</small><?php endif; ?>
                            <b><?php echo esc_html($from ? substr($price, 0, -strlen(' 起')) : $price); ?><?php if ($from): ?> <i>起</i><?php endif; ?></b>
                        </span>
                    </div>
                    <h2 class="wp-block-heading"><?php if ($workbook): ?><label for="choose<?php echo $i; ?>"><?php echo $title; ?></label><?php else: echo $title; endif; ?></h2>
                    <p><?php echo esc_html($item['intro']); ?></p>
                    <details class="svcMore">
                        <summary>
                            <span class="see-more">展开服务详情</span><span class="see-less">收起详情</span>
                            <span class="detail-name">，<?php echo esc_html($item['name']); ?></span>
                            <svg aria-hidden="true" viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m4.5 7.5 5.5 5.5 5.5-5.5"/></svg>
                        </summary>
                        <div class="svcCopy">
                            <div class="svcDescription">
                                <?php if ($i === 0): ?>
                                    <?php echo $source['subtitles'][0]; ?>
                                <?php elseif (!$workbook): ?>
                                    <span class="svcName"><?php echo esc_html($item['name']); ?></span>
                                <?php endif; ?>
                                <p><?php echo esc_html($item['body']); ?></p>
                            </div>
                            <?php if (isset($item['terms'])): ?>
                                <div class="svcTerms">
                                    <?php echo $source['subtitles'][$i + 1]; ?>
                                    <p><?php echo esc_html($item['terms']); ?></p>
                                </div>
                            <?php endif; ?>
                            <div class="svcActions">
                                <?php if (isset($item['terms'])): ?>
                                    <a class="how" href="<?php echo esc_url($source['links'][$i + 1]); ?>" target="_blank" rel="noopener">查看服务说明 ↗</a>
                                <?php endif; ?>
                                <?php if (!$workbook): ?>
                                    <a class="service-ask" href="<?php echo esc_url($contact_url); ?>" data-consult="<?php echo esc_attr($item['name']); ?>">咨询这项服务 ↗</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </details>
                    <?php if ($workbook): ?></div><?php endif; ?>
                </article>
            <?php endforeach; ?>
            <?php if (!$workbook): ?>
                <a href="<?php echo esc_url($blog_url); ?>" class="abox aread"><span>面试案例 ↗</span><strong>看看目标公司<br>都在考什么。</strong><span>浏览面经与题解 →</span></a>
            <?php endif; ?>
        </div>
        <div class="endnote">
            <p>辅导用于面试准备与复盘。请遵守招聘方的规则，独立完成正式笔试和面试。</p>
            <p><a href="<?php echo esc_url($contact_url); ?>">立即联系 Interview Show ↗</a></p>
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
<dialog id="svcContact" aria-labelledby="svcHeading">
    <button class="svcX" type="button" aria-label="关闭">×</button>
    <div id="svcHeading">咨询面试辅导</div>
    <p id="svcSubject"></p>
    <p>请告诉我们你的目标岗位、面试轮次和时间，以及最想练习的问题。</p>
    <?php if ($wechat): ?>
        <div class="svcWx"><strong>微信　<span><?php echo esc_html($wechat); ?></span></strong><button type="button" id="svcCopy" aria-live="polite">复制微信号</button></div>
    <?php endif; ?>
    <a href="<?php echo esc_url($contact_url); ?>">更多联系方式 →</a>
</dialog>
<?php edit_post_link('编辑服务页'); ?>
<?php do_action('pk_page_content_footer'); ?>
</main>
