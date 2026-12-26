<?php
// Permalink Manager gives this page an English URL while WordPress keeps a Chinese post_name.
function interviewshow_service_layout() {
    if (!is_page() || is_front_page() || post_password_required() ||
        untrailingslashit(get_permalink(get_queried_object_id())) !== untrailingslashit(home_url('/services/'))) {
        return '';
    }

    // The alternate workbook has no public route and never changes the production URL.
    return wp_get_environment_type() === 'local' && ($_GET['layout'] ?? '') === 'b' ? 'b' : 'a';
}

/** Keep the original Gutenberg lead, heading sequence and links as the source of truth. */
function interviewshow_service_content($id) {
    $blocks = parse_blocks(get_post_field('post_content', $id, 'raw'));
    $lead = '';
    $titles = [];
    $subtitles = [];
    $links = [];
    $order = [];
    foreach ($blocks as $block) {
        if ($block['blockName'] === 'core/heading') {
            $level = (int) ($block['attrs']['level'] ?? 2);
            $order[] = $level;
            if ($level === 2) {
                $titles[] = trim(wp_strip_all_tags($block['innerHTML']));
            } elseif ($level === 4) {
                $subtitles[] = wp_kses_post($block['innerHTML']);
            }
        }
        if ($block['blockName'] === 'core/paragraph') {
            $tags = new WP_HTML_Tag_Processor($block['innerHTML']);
            $is_lead = !$lead && $tags->next_tag('p');
            if ($is_lead) {
                $tags->add_class('origin');
            }
            while ($tags->next_tag('a')) {
                $href = $tags->get_attribute('href');
                if ($href === 'https://short-url.cc/1AdtZ') {
                    $href = 'https://da.gd/4AJC4';
                    $tags->set_attribute('href', $href);
                }
                $links[] = $href;
            }
            if ($is_lead) {
                $lead = wp_kses_post($tags->get_updated_html());
            }
        }
    }
    // Fall back to the full editor content if a future edit changes the structure.
    if (!$lead || $order !== [2, 4, 4, 2, 4, 2, 4, 2, 2] || count($links) !== 5) {
        return null;
    }
    return compact('lead', 'titles', 'subtitles', 'links');
}

/** Per-page custom fields allow price and introduction updates without editing the theme. */
function interviewshow_service_offers($id) {
    $items = [
        'vo' => [
            'name' => 'VO 面试辅导', 'price' => '$300 起',
            'intro' => '用一道编程题或一段项目经历，练习边解题边讲思路，再回答面试官的追问。',
            'body' => '适合准备技术面、行为面或 HR 面试，尤其是会做题却说不清过程的同学。可以练习澄清需求、解释代码，也可以从真实项目中梳理自己的贡献。',
            'terms' => '通过模拟问答和复盘练习表达。预约时请说明面试轮次和希望练习的时长。',
        ],
        'senior' => [
            'name' => '高阶面试辅导', 'price' => '$500 起',
            'intro' => '面向 Senior、Staff 和 L6+ 岗位，重点练习系统设计、架构取舍和复杂项目深挖。',
            'body' => '从一个真实项目开始，模拟面试官追问流量增长、局部故障和替代方案。你需要解释当时的约束、自己的决策和最终结果。',
            'terms' => '根据目标岗位和职级安排模拟面试。预约前可以带上职位描述和项目背景，确认本次练习的重点和时长。',
        ],
        'oa' => [
            'name' => 'OA 笔试辅导', 'price' => '$300',
            'intro' => '针对 HackerRank、CodeSignal 等平台做限时模拟，找出没通过的用例，复盘解法和复杂度。',
            'body' => '先按目标公司的题型做一次模拟，再逐题检查时间分配、边界条件和代码实现。也可以专练一类薄弱题型。',
            'terms' => '咨询时请说明笔试平台、考试日期和需要练习的题型，以便安排辅导。',
        ],
        'offer' => [
            'name' => '全套 Offer 服务', 'price' => '详谈',
            'intro' => '从 OA 笔试、技术面试到薪资谈判，根据每轮反馈调整下一步的练习重点。',
            'body' => '先说明目标公司、岗位和目前进度，再和导师商定每个阶段的练习内容、课时与报价。',
        ],
        'single' => [
            'name' => '单项辅导', 'price' => '$199 起',
            'intro' => '带上简历、一道算法题或上次面试的反馈，选一个具体问题，和导师一对一练习。',
            'body' => '可以预约一次完整的模拟面试，也可以只练简历中的一个项目、复盘面经或讨论算法题。预约前请确认时长和费用。',
        ],
    ];
    foreach ($items as $key => $item) {
        foreach (array_keys($item) as $field) {
            $value = get_post_meta($id, "show_{$key}_{$field}", true);
            if (is_string($value) && trim($value) !== '') {
                $items[$key][$field] = trim($value);
            }
        }
    }
    return array_values($items);
}

// Read the public WeChat ID from the contact page. Never copy the contact page's private content.
function interviewshow_contact_wechat() {
    $contact = get_page_by_path('联系我们');
    if (!$contact || $contact->post_status !== 'publish' || $contact->post_password !== '') {
        return '';
    }
    $text = html_entity_decode(wp_strip_all_tags($contact->post_content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return preg_match('/(?:Wechat|微信)\s*[:：]\s*([a-zA-Z0-9_-]{4,32})/iu', $text, $match) ? $match[1] : '';
}
