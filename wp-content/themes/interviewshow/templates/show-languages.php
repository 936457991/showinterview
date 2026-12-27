<?php
// Ask Polylang for the corresponding page, never synthesize language prefixes.
if (!function_exists('pll_the_languages') || !pll_current_language() || is_404()) return;
$languages = pll_the_languages([
    'raw' => true, 'hide_if_no_translation' => true, 'hide_if_empty' => false,
]);
$current = pll_current_language();
if (!isset($languages[$current]) || count($languages) < 2) return;
$short = ['zh-CN' => '简体', 'zh-TW' => '繁體', 'en-US' => 'EN'];
$locale = str_replace('_', '-', $languages[$current]['locale']);
?>
<details class="show-languages">
    <summary aria-label="<?php echo esc_attr(interviewshow_text('切换语言') . ' · ' . $languages[$current]['name']); ?>">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
            <circle cx="12" cy="12" r="9.5"/><ellipse cx="12" cy="12" rx="4.2" ry="9.5"/><path d="M2.5 12h19"/>
        </svg>
        <?php echo esc_html($short[$locale] ?? strtoupper($current)); ?>
    </summary>
    <div>
        <?php foreach ($languages as $lang):
            $tag = str_replace('_', '-', $lang['locale']);
            if ($lang['current_lang']): ?>
                <span lang="<?php echo esc_attr($tag); ?>" aria-current="true"><?php echo esc_html($lang['name']); ?></span>
            <?php elseif (!empty($lang['url']) && empty($lang['no_translation'])): ?>
                <a lang="<?php echo esc_attr($tag); ?>" hreflang="<?php echo esc_attr($tag); ?>" href="<?php echo esc_url($lang['url']); ?>" data-no-instant><?php echo esc_html($lang['name']); ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</details>
