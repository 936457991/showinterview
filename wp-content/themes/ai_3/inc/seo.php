<?php
/**
 * SEO tags (lightweight, theme-level)
 * - Does NOT advance the loop (avoid `the_post()` in <head>)
 * - Adds canonical + Open Graph/Twitter + JSON-LD for posts
 */

$site_name = get_bloginfo('name');
$site_desc = get_bloginfo('description');
$locale = get_locale();

$canonical = '';
if (function_exists('wp_get_canonical_url')) {
    $canonical = (string) wp_get_canonical_url();
}

// Helpers
$pk_trim = function ($text, $max_chars = 160) {
    $text = wp_strip_all_tags((string) $text);
    $text = preg_replace('/\s+/u', ' ', $text);
    $text = trim($text);
    if ($text === '') return '';
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text, 'UTF-8') > $max_chars) {
            return mb_substr($text, 0, $max_chars, 'UTF-8') . '...';
        }
        return $text;
    }
    if (strlen($text) > $max_chars) {
        return substr($text, 0, $max_chars) . '...';
    }
    return $text;
};

$title = '';
$desc = '';
$keywords = '';
$og_type = 'website';
$og_image = '';
$url = '';

if (is_singular()) {
    $post_id = get_queried_object_id();
    $url = get_permalink($post_id);
    if (empty($canonical)) $canonical = $url;

    $og_type = 'article';
    $title = get_the_title($post_id);

    $seo_desc = get_post_meta($post_id, 'seo_desc', true);
    if (!empty(trim((string) $seo_desc))) {
        $desc = $pk_trim($seo_desc);
    } else {
        $post_obj = get_post($post_id);
        $raw = '';
        if ($post_obj) {
            $raw = $post_obj->post_excerpt ?: $post_obj->post_content;
        }
        $raw = strip_shortcodes((string) $raw);
        $desc = $pk_trim($raw, 180);
    }

    $seo_keywords = get_post_meta($post_id, 'seo_keywords', true);
    if (!empty(trim((string) $seo_keywords))) {
        $keywords = trim((string) $seo_keywords);
    } else {
        $tags = get_the_tags($post_id);
        if (!empty($tags) && is_array($tags)) {
            $names = array_map(function ($t) { return $t->name; }, $tags);
            $keywords = implode(',', array_filter($names));
        }
    }

    $thumb = get_the_post_thumbnail_url($post_id, 'full');
    if (!empty($thumb)) {
        $og_image = $thumb;
    }
} elseif (is_home() || is_front_page()) {
    $url = home_url('/');
    if (empty($canonical)) $canonical = $url;
    $title = $site_name;
    $keywords = (string) pk_get_option('keyword');
    $desc_opt = (string) pk_get_option('description');
    $desc = $pk_trim($desc_opt ?: $site_desc, 180);
} elseif (is_category() || is_tag() || is_tax()) {
    $term = get_queried_object();
    if ($term && !is_wp_error($term)) {
        $url = get_term_link($term);
        if (empty($canonical) && !is_wp_error($url)) $canonical = $url;
        $title = single_term_title('', false);
        $term_desc = term_description($term);
        $desc = $pk_trim($term_desc ?: $title, 180);
        $keywords = $title;
        // Keep backward-compatible per-category options if present:
        if (is_category() && isset($term->term_id)) {
            $cat_id = (int) $term->term_id;
            $k = get_option("seo-cat-keywords-" . $cat_id);
            $d = get_option("seo-cat-desc-" . $cat_id);
            if (!empty(trim((string) $k))) $keywords = trim((string) $k);
            if (!empty(trim((string) $d))) $desc = $pk_trim($d, 180);
        }
    }
} elseif (is_search()) {
    $url = get_search_link();
    if (empty($canonical)) $canonical = $url;
    $title = sprintf(__('Search results for: %s'), get_search_query());
    $desc = $pk_trim($title . ' - ' . $site_name, 180);
} else {
    $url = home_url(add_query_arg([], $GLOBALS['wp']->request ?? ''));
    if (empty($canonical)) $canonical = $url;
    $title = $site_name;
    $desc = $pk_trim($site_desc, 180);
}

// Basic meta (keywords is optional/legacy, but harmless)
if (!empty($keywords)) {
    echo '<meta name="keywords" content="' . esc_attr($keywords) . "\"/>\n";
}
if (!empty($desc)) {
    echo '<meta name="description" content="' . esc_attr($desc) . "\"/>\n";
}

// Theme color for address bars (uses primary color setting when present)
$theme_color = pk_get_option('style_color_primary', '#1c60f3');
if (!empty($theme_color)) {
    echo '<meta name="theme-color" content="' . esc_attr($theme_color) . "\"/>\n";
}

// Open Graph + Twitter (helps sharing + SERP richness)
$og_title = $title ?: $site_name;
$og_desc = $desc ?: $site_desc;
$og_url = $canonical ?: $url;
echo '<meta property="og:locale" content="' . esc_attr($locale) . "\"/>\n";
echo '<meta property="og:site_name" content="' . esc_attr($site_name) . "\"/>\n";
echo '<meta property="og:type" content="' . esc_attr($og_type) . "\"/>\n";
echo '<meta property="og:title" content="' . esc_attr($og_title) . "\"/>\n";
echo '<meta property="og:description" content="' . esc_attr($og_desc) . "\"/>\n";
if (!empty($og_url)) {
    echo '<meta property="og:url" content="' . esc_url($og_url) . "\"/>\n";
}
if (!empty($og_image)) {
    echo '<meta property="og:image" content="' . esc_url($og_image) . "\"/>\n";
}

$tw_card = !empty($og_image) ? 'summary_large_image' : 'summary';
echo '<meta name="twitter:card" content="' . esc_attr($tw_card) . "\"/>\n";
echo '<meta name="twitter:title" content="' . esc_attr($og_title) . "\"/>\n";
echo '<meta name="twitter:description" content="' . esc_attr($og_desc) . "\"/>\n";
if (!empty($og_image)) {
    echo '<meta name="twitter:image" content="' . esc_url($og_image) . "\"/>\n";
}

// JSON-LD Article (single posts/pages)
if (is_singular()) {
    $post_id = get_queried_object_id();
    $post_obj = get_post($post_id);
    if ($post_obj) {
        $publisher_logo = '';
        $site_icon_id = get_option('site_icon');
        if (!empty($site_icon_id)) {
            $publisher_logo = wp_get_attachment_image_url((int) $site_icon_id, 'full') ?: '';
        }
        $author_name = get_the_author_meta('display_name', (int) $post_obj->post_author);
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => $og_type === 'article' ? 'Article' : 'WebPage',
            'headline' => $og_title,
            'description' => $og_desc,
            'inLanguage' => $locale,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $og_url,
            ],
            'datePublished' => get_the_date(DATE_W3C, $post_id),
            'dateModified' => get_the_modified_date(DATE_W3C, $post_id),
            'author' => [
                '@type' => 'Person',
                'name' => $author_name ?: $site_name,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $site_name,
            ],
        ];
        if (!empty($og_image)) {
            $schema['image'] = [$og_image];
        }
        if (!empty($publisher_logo)) {
            $schema['publisher']['logo'] = [
                '@type' => 'ImageObject',
                'url' => $publisher_logo,
            ];
        }
        echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }
}
?>

