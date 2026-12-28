<?php
defined('ABSPATH') || exit;

// Built-in UI defaults. Editors can override these under Languages → Translations.
// Page titles, article bodies, navigation menus and prices stay in WordPress.
function interviewshow_labels() {
    return [
        // Simplified Chinese => [Traditional Chinese, English].
        '切换语言' => ['切換語言', 'Change language'],
        '主导航' => ['主導覽', 'Main navigation'],
        '手机导航' => ['行動版導覽', 'Mobile navigation'],
        '打开菜单' => ['開啟選單', 'Open menu'],
        '关闭菜单' => ['關閉選單', 'Close menu'],
        '关闭' => ['關閉', 'Close'],
        '页脚链接' => ['頁尾連結', 'Footer links'],
        '隐私政策' => ['隱私權政策', 'Privacy policy'],
        '首页' => ['首頁', 'Home'],
        '返回首页' => ['返回首頁', 'Back home'],
        '找不到这个页面' => ['找不到這個頁面', 'Page not found'],
        '试试搜索公司或岗位，或浏览面试案例。' => ['試試搜尋公司或職缺，或瀏覽面試案例。', 'Search for a company or role, or browse interview guides.'],
        '公司或岗位' => ['公司或職缺', 'Company or role'],
        '在简体中文案例中搜索' => ['搜尋簡體中文案例', 'Search guides in Simplified Chinese'],
        '搜索简体中文案例' => ['搜尋簡體中文面試案例', 'Search Chinese guides'],
        '目前的面试案例以简体中文发布。可按公司名或岗位搜索。' => ['目前的面試案例以簡體中文刊登。可用公司名或職缺搜尋。', 'Our interview guides are in Simplified Chinese. Search by company or role.'],
        '浏览简体中文面试案例' => ['瀏覽簡體中文面試案例', 'Browse guides in Simplified Chinese'],
        '你在准备哪一轮？' => ['你在準備哪一關？', 'What are you preparing for?'],
        'OA 在线笔试' => ['OA 線上筆試', 'Online assessment (OA)'],
        'VO 技术面试' => ['VO 技術面試', 'Virtual onsite (VO)'],
        '看笔试题型和解题思路' => ['看筆試題型和解題思路', 'Online assessments and solutions'],
        '看面试流程和技术追问' => ['看面試流程和技術追問', 'Interview rounds and follow-up questions'],
        '从投简历到谈薪' => ['從投履歷到談薪', 'From résumés to salary negotiations'],
        '暂无译文的案例将以简体中文展示。' => ['尚未翻譯的案例會以簡體中文顯示。', 'Guides without a translation open in Simplified Chinese.'],
        '按公司找面经' => ['依公司找面試經驗', 'Browse by company'],
        '查看服务与价格' => ['查看服務與價格', 'View services and pricing'],
        '添加时请注明目标岗位、面试轮次和时间。' => ['聯絡時請註明目標職缺、面試階段與時間。', 'Include your target role, interview stage and date.'],
        '正文' => ['內文', 'Article'],
        '目录' => ['目錄', 'Contents'],
        '近一天内' => ['近一天內', 'Within 24 hours'],
        '近两天内' => ['近兩天內', 'Within 2 days'],
        '近三天内' => ['近三天內', 'Within 3 days'],
        '三天前' => ['三天前', '3 days ago'],
        '四天前' => ['四天前', '4 days ago'],
        '五天前' => ['五天前', '5 days ago'],
        '正文完' => ['內文結束', 'End of article'],
        '发表至：' => ['發表於：', 'Posted in'],
        '上一篇' => ['上一篇', 'Previous article'],
        '下一篇' => ['下一篇', 'Next article'],
        '已是最早的文章' => ['已是最早的文章', 'No earlier articles'],
        '已是最新的文章' => ['已是最新的文章', 'No newer articles'],
        '阅读进度' => ['閱讀進度', 'Reading progress'],
        '文章目录' => ['文章目錄', 'In this article'],
        '正在加载目录...' => ['正在載入目錄…', 'Loading contents…'],
        '页面信息' => ['頁面資訊', 'Page details'],
        '更新时间' => ['更新時間', 'Updated'],
        '字数统计' => ['字數統計', 'Length'],
        '字' => ['字', 'words'],
        '团队经验与辅导方式' => ['團隊經驗與輔導方式', 'How we coach'],
        '上一张' => ['上一張', 'Previous image'],
        '下一张' => ['下一張', 'Next image'],
        '放大截图' => ['放大截圖', 'Zoom screenshot'],
        '从笔试到终面，听听他们怎么说。' => ['從筆試到終面，聽聽他們怎麼說。', 'Hear how students prepared for assessments and interviews.'],
        '下一轮面试，想重点练什么？' => ['下一輪面試，想重點練什麼？', 'What would you like to practice next?'],
        '北美技术面试' => ['北美技術面試', 'Tech interviews'],
        '服务介绍' => ['服務介紹', 'Coaching'],
        '面试案例' => ['面試案例', 'Interview guides'],
        '按公司浏览北美技术面试经验、笔试题解和求职指南。' => ['依公司瀏覽北美技術面試經驗、筆試題解與求職指南。', 'Explore technical interview experiences, coding assessments and career advice by company.'],
        '面试分类' => ['面試分類', 'Interview categories'],
        '全部' => ['全部', 'All'],
        'OA 笔试' => ['OA 筆試', 'OA'],
        'VO 面试' => ['VO 面試', 'VO'],
        '求职指南' => ['求職指南', 'Career tips'],
        '搜索结果' => ['搜尋結果', 'Search results'],
        '搜索公司、岗位或关键词' => ['搜尋公司、職缺或關鍵字', 'Search companies, roles or keywords'],
        '搜索' => ['搜尋', 'Search'],
        '关闭搜索' => ['關閉搜尋', 'Close search'],
        '没有找到匹配的内容，换个公司名或关键词试试。' => ['找不到相符的內容，請試試其他公司名稱或關鍵字。', 'No matches. Try another company or keyword.'],
        '浏览全部面试案例' => ['瀏覽所有面試案例', 'Browse all interview guides'],
        '延伸阅读' => ['延伸閱讀', 'Related articles'],
        '代码' => ['程式碼', 'Code'],
        '%d 行' => ['%d 行', '%d lines'],
        '复制代码' => ['複製程式碼', 'Copy code'],
        '收起代码' => ['收合程式碼', 'Collapse code'],
        '展开全部 %d 行' => ['展開全部 %d 行', 'Show all %d lines'],
        '已选中，请手动复制' => ['已選取，請手動複製', 'Selected. Copy manually.'],
        '微信' => ['微信', 'WeChat'],
        '微信号' => ['微信帳號', 'WeChat ID'],
        '电子邮箱' => ['電子郵件', 'Email'],
        '官方网站' => ['官方網站', 'Website'],
        '复制微信号' => ['複製微信帳號', 'Copy WeChat ID'],
        '已复制' => ['已複製', 'Copied'],
        '请手动复制' => ['請手動複製', 'Copy manually'],
        'VO 面试辅导' => ['VO 面試輔導', 'Technical interviews'],
        '高阶面试辅导' => ['高階面試輔導', 'Senior interviews'],
        'OA 笔试辅导' => ['OA 筆試輔導', 'Online assessments'],
        '全套 Offer 服务' => ['完整求職輔導', 'Full coaching package'],
        '单项辅导' => ['單項輔導', 'Individual sessions'],
        '详谈' => ['洽詢報價', 'Ask for a quote'],
        '从第一场笔试到系统设计面试，和导师一起拆解题目、比较方案，练习怎样回答追问。' =>
            ['從第一場筆試到系統設計面試，和導師一起拆解題目、比較方案，練習如何回答追問。', 'Work through coding and system design questions with a coach. Compare solutions and practice answering follow-up questions.'],
        '咨询面试辅导' => ['諮詢面試輔導', 'Talk to a coach'],
        '查看价格' => ['查看價格', 'View prices'],
        '服务与价格' => ['服務與價格', 'Services and pricing'],
        '价格以美元计。预约前请确认辅导内容和时长。' => ['價格以美元計。預約前請確認輔導內容與時長。', 'Prices are in USD. Confirm the topics and session length before booking.'],
        '展开全部详情' => ['展開全部詳情', 'Expand all'],
        '收起全部详情' => ['收合全部詳情', 'Collapse all'],
        '展开服务详情' => ['展開服務詳情', 'Show details'],
        '收起详情' => ['收合詳情', 'Hide details'],
        '咨询这项服务' => ['諮詢這項服務', 'Ask about this service'],
        '看看目标公司都在考什么。' => ['看看目標公司都考些什麼。', 'What does your target company ask?'],
        '浏览面经与题解' => ['瀏覽面試經驗與題解', 'Explore interview guides'],
        '辅导用于面试准备与复盘。请遵守招聘方的规则，独立完成正式笔试和面试。' =>
            ['輔導用於面試準備與回顧。請遵守招募方的規定，獨立完成正式筆試與面試。', 'Coaching is for preparation and review. Follow the employer’s rules and complete assessments and interviews independently.'],
        '立即联系 Interview Show' => ['立即聯絡 Interview Show', 'Contact Interview Show'],
        '请告诉我们你的目标岗位、面试轮次和时间，以及最想练习的问题。' =>
            ['請告訴我們你的目標職缺、面試階段和時間，以及最想練習的問題。', 'Tell us your target role, interview stage, date and what you would like to practice.'],
        '更多联系方式' => ['更多聯絡方式', 'More ways to reach us'],
    ];
}

add_action('admin_init', static function () {
    if (function_exists('pll_register_string')) {
        foreach (interviewshow_labels() as $source => $labels) {
            pll_register_string($labels[1], $source, 'Interview Show');
        }
    }
});

function interviewshow_text($source, $post_id = 0) {
    if (!function_exists('pll_current_language')) return $source;
    $target = is_admin() && $post_id ? pll_get_post_language($post_id) : pll_current_language();
    if (!$target) return $source;
    $translated = pll_translate_string($source, $target);
    if ($translated !== $source) return $translated;
    $locale = is_admin() && $post_id ? pll_get_post_language($post_id, 'locale') : pll_current_language('locale');
    $labels = interviewshow_labels()[$source] ?? null;
    if (!$labels) return $source;
    if (in_array($locale, ['zh_TW', 'zh_HK', 'zh_Hant'], true)) return $labels[0];
    return str_starts_with((string) $locale, 'en_') ? $labels[1] : $source;
}

function interviewshow_home_url() {
    return function_exists('pll_home_url') && pll_current_language() ? pll_home_url() : home_url('/');
}

// The translated homepage often mentions the company but is never an interview case.
add_action('pre_get_posts', static function ($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_search() || $query->is_feed()
        || $query->get('post_type') || $query->get('post__in') || wp_is_json_request()) return;
    $front = (int) get_option('page_on_front');
    if ($front) $query->set('post__not_in', array_merge((array) $query->get('post__not_in'), [$front]));
});

// Native page slugs differ from the public Permalink Manager URLs.
function interviewshow_source_page($route) {
    $slugs = ['services' => '服务介绍', 'contactus' => '联系我们', 'privacypolicy' => '隐私政策'];
    return get_page_by_path($slugs[$route] ?? $route, OBJECT, ['page']);
}

function interviewshow_is_page($id, $route) {
    if (!$id) return false;
    if (function_exists('pll_get_post') && pll_default_language()) {
        $source = interviewshow_source_page($route);
        if ($source && (int) pll_get_post($id, pll_default_language()) === $source->ID) return true;
    }
    return untrailingslashit(get_permalink($id)) === untrailingslashit(home_url("/{$route}/"));
}

function interviewshow_page_url($route) {
    if (function_exists('pll_get_post') && pll_current_language()) {
        $source = interviewshow_source_page($route);
        $id = $source ? pll_get_post($source->ID) : 0;
        if ($id && get_post_status($id) === 'publish') return get_permalink($id);
        // Keep the existing public destination available while translations are drafted.
        if ($source && $source->post_status === 'publish') return get_permalink($source);
    }
    return home_url("/{$route}/");
}

function interviewshow_case_sources() {
    // Find the original terms even when the current language filters term queries.
    $terms = get_terms([
        'taxonomy' => 'category',
        'slug' => ['oa', 'vo', 'guide'],
        'lang' => '',
        'get' => 'all',
        'orderby' => 'none',
        'update_term_meta_cache' => false,
        'suppress_filter' => true,
    ]);
    if (is_wp_error($terms)) return [];
    return wp_list_pluck($terms, 'term_id', 'slug');
}

function interviewshow_case_terms() {
    $labels = ['oa' => 'OA 笔试', 'vo' => 'VO 面试', 'guide' => '求职指南'];
    $sources = interviewshow_case_sources();
    $categories = [];
    foreach ($labels as $slug => $label) {
        if (empty($sources[$slug])) continue;
        $id = function_exists('pll_get_term') && pll_current_language() ? pll_get_term($sources[$slug]) : $sources[$slug];
        if ($id) $categories[$id] = interviewshow_text($label);
    }
    return $categories;
}
