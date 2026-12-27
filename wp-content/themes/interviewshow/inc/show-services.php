<?php
// Permalink Manager gives this page an English URL while WordPress keeps a Chinese post_name.
function interviewshow_service_layout() {
    if (!is_page() || is_front_page() || post_password_required() ||
        !interviewshow_is_page(get_queried_object_id(), 'services')) {
        return '';
    }

    // The alternate workbook has no public route and never changes the production URL.
    return wp_get_environment_type() === 'local' && ($_GET['layout'] ?? '') === 'b' ? 'b' : 'a';
}

// The old page has titles and rich text but no price lines. Seed these once in
// the editor and use the same values on the front end until the page is saved.
function interviewshow_service_defaults($id) {
    $defaults = [
        'vo'     => ['VO 面试辅导', '$300 起'],
        'senior' => ['高阶面试辅导', '$500 起'],
        'oa'     => ['OA 笔试辅导', '$300'],
        'offer'  => ['全套 Offer 服务', '详谈'],
        'single' => ['单项辅导', '$199 起'],
    ];
    $items = [];
    $locale = function_exists('pll_get_post_language') ? pll_get_post_language($id, 'locale') : '';
    foreach ($defaults as $key => [$name, $price]) {
        $name = interviewshow_text($name, $id);
        $price = interviewshow_text($price, $id);
        if (str_starts_with((string) $locale, 'en_') && str_ends_with($price, ' 起')) {
            $price = 'From ' . substr($price, 0, -strlen(' 起'));
        }
        $item = compact('name', 'price');
        foreach (['name', 'price', 'intro', 'body', 'terms'] as $field) {
            $value = get_post_meta($id, "show_{$key}_{$field}", true);
            if (is_string($value) && trim($value) !== '') {
                $item[$field] = trim($value);
            }
        }
        $items[] = $item;
    }
    return $items;
}

function interviewshow_service_copy($id) {
    $copy = [
        '页首小标题' => '北美技术面试',
        '英文标识' => 'INTERVIEW SHOW',
        '页首说明' => '从第一场笔试到系统设计面试，和导师一起拆解题目、比较方案，练习怎样回答追问。',
        '咨询按钮' => '咨询面试辅导',
        '价格按钮' => '查看价格',
        '服务区标题' => '服务与价格',
        '价格提示' => '价格以美元计。预约前请确认辅导内容和时长。',
        '展开全部' => '展开全部详情',
        '收起全部' => '收起全部详情',
        '展开单项' => '展开服务详情',
        '收起单项' => '收起详情',
        '单项咨询' => '咨询这项服务',
        '案例栏目' => '面试案例',
        '案例标题' => '看看目标公司都在考什么。',
        '案例按钮' => '浏览面经与题解',
        '页尾提示' => '辅导用于面试准备与复盘。请遵守招聘方的规则，独立完成正式笔试和面试。',
        '备用联系按钮' => '立即联系 Interview Show',
        '弹窗标题' => '咨询面试辅导',
        '弹窗说明' => '请告诉我们你的目标岗位、面试轮次和时间，以及最想练习的问题。',
        '微信标签' => '微信',
        '复制按钮' => '复制微信号',
        '联系方式按钮' => '更多联系方式',
    ];
    return array_map(static fn($label) => interviewshow_text($label, $id), $copy);
}

function interviewshow_service_links() {
    return ['https://short-url.cc/1AdtZ' => 'https://da.gd/4AJC4'];
}

add_action('enqueue_block_editor_assets', function () {
    global $post;
    if (!$post || $post->post_type !== 'page' ||
        !interviewshow_is_page($post->ID, 'services')) {
        return;
    }

    $file = '/assets/js/show-services-editor.js';
    if (!is_readable(get_template_directory() . $file)) {
        return;
    }
    wp_enqueue_script('show-services-editor', get_template_directory_uri() . $file,
        ['wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-dom-ready', 'wp-element', 'wp-editor', 'wp-notices'],
        filemtime(get_template_directory() . $file), true);
    $locale = function_exists('pll_get_post_language') ? pll_get_post_language($post->ID, 'locale') : '';
    wp_add_inline_script('show-services-editor', 'const showServicePage = ' . wp_json_encode([
        'id' => $post->ID,
        'prefixes' => ['zh_TW' => ['簡稱：', '價格：'], 'en_US' => ['Short name: ', 'Price: ']][$locale] ?? ['简称：', '价格：'],
        'focusPrefix' => ['zh_TW' => '情境：', 'en_US' => 'Focus: '][$locale] ?? '场景：',
        'defaults' => interviewshow_service_defaults($post->ID),
        'copy' => interviewshow_service_copy($post->ID),
        'links' => interviewshow_service_links(),
    ], JSON_HEX_TAG | JSON_HEX_AMP) . ';', 'before');
});

// A Page paragraph prefixed with 场景 / 情境 / Focus overrides these concise
// comparisons. Match names, not positions, so reordering sections is safe.
function interviewshow_service_focus($name) {
    $focus = [
        'VO 面试辅导' => '行为面试、编程与项目深挖，练习组织回答和应对追问。',
        '高阶面试辅助' => '面向 Senior / Staff 岗位，重点练习系统设计与技术决策。',
        'OA 笔试辅导' => '针对 HackerRank、CodeSignal 等平台，练习题型与时间分配。',
        '全套 Offer 服务' => '从笔试准备到面试练习与薪资谈判，按阶段安排。',
        '单项辅导' => '模拟面试、简历修改、算法训练或一对一答疑。',
        'VO 面試輔導' => '練習行為面試、程式設計與專案說明，熟悉如何回應追問。',
        '進階面試輔導' => '針對 Senior 與 Staff 職缺，練習系統設計與技術決策。',
        'OA 筆試輔導' => '熟悉 HackerRank、CodeSignal 的題型與時間分配。',
        '全套 Offer 服務' => '從線上測驗、各輪面試到薪資協商，分階段準備。',
        '單項輔導' => '模擬面試、履歷修改、演算法練習或一對一諮詢。',
        'VO coaching' => 'Practice coding, behavioral questions and project follow-ups.',
        'Advanced interview coaching' => 'Explain system design trade-offs in Senior and Staff interviews.',
        'OA coaching' => 'Practice timed problems on HackerRank and CodeSignal.',
        'Full package' => 'Prepare for each step from assessments to salary negotiation.',
        'Individual sessions' => 'Choose a mock interview, résumé review or coding session.',
    ];
    $alias = [
        '高阶面试辅导' => '高阶面试辅助', '高階面試輔導' => '進階面試輔導', '完整求職輔導' => '全套 Offer 服務',
        'Technical interviews' => 'VO coaching', 'Senior interviews' => 'Advanced interview coaching',
        'Online assessments' => 'OA coaching', 'Full coaching package' => 'Full package',
    ];
    return $focus[$alias[$name] ?? $name] ?? '';
}

// Normalize only the old calls to action while keeping the Page's URL and link attributes.
function interviewshow_service_link_labels($html) {
    $labels = [
        'Interview Show 服务介绍推荐直接查看' => '查看完整服务介绍与价格',
        '详细信息可点击这里查看' => '查看服务形式与价格',
        '想快速瞭解 Interview Show 的服務，建議直接查看' => '查看完整服務介紹與價格',
        'For a full overview of Interview Show services,' => 'View coaching options and pricing',
    ];
    return preg_replace_callback(
        '~(?:👉(?:&nbsp;|\s)*<strong>)?(Interview Show 服务介绍推荐直接查看|详细信息可点击这里查看|想快速瞭解 Interview Show 的服務，建議直接查看|For a full overview of Interview Show services,)(?:&nbsp;|\s)*(<a\b[^>]*>)(?:这里|這裡|start here)</a>[。.]?~u',
        static fn($m) => (str_starts_with($m[0], '👉') ? ' <strong>' : '') . $m[2] . $labels[$m[1]] . '</a>',
        $html
    );
}

// Each H2 starts a service. Keep lists, quotes and their inner blocks intact.
function interviewshow_service_content($id) {
    $blocks = parse_blocks(get_post_field('post_content', $id, 'raw'));
    $copy = interviewshow_service_copy($id);
    $links = interviewshow_service_links();
    $migrated = false;
    $headings = 0;
    $last = null;
    foreach ($blocks as $index => $block) {
        if ($block['blockName'] === 'interviewshow/service-copy') {
            $values = $block['attrs']['fields'] ?? [];
            if (is_array($values)) {
                $copy = array_replace($copy, array_intersect_key(array_filter($values, 'is_string'), $copy));
            }
            // Once migrated, removing a price line must not restore an old price.
            $migrated = true;
        } elseif ($block['blockName'] === 'core/heading' && (int) ($block['attrs']['level'] ?? 2) === 2) {
            ++$headings;
        }
        if ($block['blockName'] !== 'interviewshow/service-copy' && trim($block['innerHTML']) !== '') {
            $last = $index;
        }
    }
    if (!$headings) {
        return null;
    }
    $defaults = $migrated ? [] : interviewshow_service_defaults($id);
    if ($headings !== count($defaults)) {
        $defaults = [];
    }

    $lead = $footer = '';
    $items = [];
    $i = -1;
    foreach ($blocks as $index => $block) {
        $type = $block['blockName'];
        if ($type === 'interviewshow/service-copy' || (!$type && trim($block['innerHTML']) === '')) {
            continue;
        }
        $text = trim(html_entity_decode(wp_strip_all_tags($block['innerHTML']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($type === 'core/heading' && (int) ($block['attrs']['level'] ?? 2) === 2) {
            ++$i;
            $items[] = [
                'title' => $text, 'name' => $defaults[$i]['name'] ?? $text,
                'price' => $defaults[$i]['price'] ?? '', 'intro' => '', 'body' => '',
            ];
            continue;
        }

        $paragraph = $type === 'core/paragraph';
        if ($paragraph && $i >= 0 && preg_match('/^(?:(价格|價格|Price)|简称|簡稱|Short name)\s*[:：]\s*(.*)$/ius', $text, $match)) {
            $items[$i][$match[1] !== '' ? 'price' : 'name'] = trim($match[2]);
            continue;
        }
        if ($paragraph && $i >= 0 && preg_match('/^(?:场景|情境|Focus)\s*[:：]\s*(.*)$/ius', $text, $match)) {
            $items[$i]['focus'] = trim($match[1]);
            continue;
        }
        if ($paragraph && $text === '' && !str_contains($block['innerHTML'], '<img')) {
            continue;
        }

        $tags = new WP_HTML_Tag_Processor(render_block($block));
        if ($i < 0 && $paragraph && !$lead && $tags->next_tag('p')) {
            $tags->add_class('origin');
        }
        $contact = false;
        while ($tags->next_tag('a')) {
            $href = $tags->get_attribute('href');
            if (!$migrated && is_string($href) && isset($links[$href])) {
                $tags->set_attribute('href', $links[$href]);
            }
            if ($index === $last && $paragraph && in_array($href, [home_url('/contact_us/'), home_url('/contactus/'), interviewshow_page_url('contactus')], true)) {
                $contact = true;
            }
        }
        $html = wp_kses_post($tags->get_updated_html());
        if ($paragraph) $html = interviewshow_service_link_labels($html);
        if ($i < 0) {
            $lead .= $html;
        } elseif ($contact && $items[$i]['intro']) {
            $footer = $html;
        } elseif ($paragraph && !$items[$i]['intro'] && !$items[$i]['body']) {
            $items[$i]['intro'] = $html;
        } else {
            $items[$i]['body'] .= $html;
        }
    }
    return compact('lead', 'items', 'copy', 'footer');
}

// Read the public WeChat ID from the contact page. Never copy the contact page's private content.
function interviewshow_contact_wechat() {
    $contact = interviewshow_source_page('contactus');
    if ($contact && function_exists('pll_get_post') && pll_current_language()) {
        $translated_id = pll_get_post($contact->ID);
        if ($translated_id && get_post_status($translated_id) === 'publish') {
            $contact = get_post($translated_id);
        }
    }
    if (!$contact || $contact->post_status !== 'publish' || $contact->post_password !== '') {
        return '';
    }
    // Adjacent blocks may have no whitespace. Keep the following paragraph
    // from becoming part of the clipboard value on English contact pages.
    $content = preg_replace('~</(?:li|p|div)>|<br\s*/?>~i', ' ', $contact->post_content);
    $text = html_entity_decode(wp_strip_all_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return preg_match('/(?:WeChat(?: ID)?|微信(?:号|帳號)?)\s*[:：]\s*([a-zA-Z0-9_-]{4,32})/iu', $text, $match) ? $match[1] : '';
}
