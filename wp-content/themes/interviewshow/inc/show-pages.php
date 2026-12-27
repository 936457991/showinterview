<?php
defined('ABSPATH') || exit;

function interviewshow_home_lead() {
    $id = get_queried_object_id();
    $lead = get_post_field('post_excerpt', $id);
    if (!$lead && preg_match('~<p\b[^>]*>(.*?)</p>~is', get_post_field('post_content', $id), $paragraph)) {
        $lead = wp_html_excerpt(wp_strip_all_tags(strip_shortcodes($paragraph[1])), 96, '…');
        $lead = preg_split('/(?<=。)/u', $lead, 2)[0];
    }
    return trim((string) $lead);
}

// Presentation only. Preserve the original blocks for editing, feeds and translations.
function interviewshow_home_content($html) {
    $lead = interviewshow_home_lead();
    if ($lead !== '' && !str_ends_with($lead, '…')) {
        $html = preg_replace_callback('~(<p\b[^>]*>)(.*?)</p>~is', static function ($match) use ($lead) {
            // Never discard links, formatting, or partially matching copy.
            if (str_contains($match[2], '<')) return $match[0];
            $text = trim(wp_specialchars_decode($match[2], ENT_QUOTES));
            if (!str_starts_with($text, $lead)) return $match[0];
            $rest = trim(substr($text, strlen($lead)));
            return $rest === '' ? '' : $match[1] . esc_html($rest) . '</p>';
        }, $html, 1);
    }

    // Only convert numbered, bold questions followed by a plain answer in
    // the FAQ section. A trailing italic note belongs to that answer.
    $parts = preg_split('~(<h[12]\b[^>]*>.*?</h[12]>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    for ($i = 1; $i < count($parts); $i += 2) {
        $heading = trim(wp_strip_all_tags($parts[$i]));
        if (!in_array($heading, ['常见问题', '常見問題', 'Frequently asked questions', 'FAQ'], true)) continue;
        $parts[$i+1] = preg_replace(
            '~<p\b[^>]*>\s*<strong>(\d+[.、]\s*[^<]+)</strong>\s*</p>\s*'
            . '(<p\b[^>]*>(?!\s*<strong>).*?</p>(?:\s*<p\b[^>]*><em>[^<]+</em></p>)?)~isu',
            '<details class="show-faq"><summary>$1</summary>$2</details>',
            $parts[$i+1]
        );
    }
    return implode('', $parts);
}

function interviewshow_privacy_content($html) {
    $html = str_replace('我们的网站地址是：https:/interviewshow.com/',
        '我们的网站地址是：<a href="https://interviewshow.com/">https://interviewshow.com/</a>', $html);
    // Only promote legacy headings followed by a line break, never ordinary Cookie text.
    return preg_replace(
        '~(<p\b[^>]*>)\s*(评论|媒体|Cookies（Cookie）|来自其他网站的嵌入内容|我们与谁共享您的数据|我们保留您数据的时间|您对数据拥有的权利)<br\s*/?>\s*~u',
        '<h2 class="wp-block-heading">$2</h2>$1', $html
    );
}
