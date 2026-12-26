<?php
// Cards show a small, uncropped image. Keep the full attachment in the article.
$title = wp_strip_all_tags(get_the_title());
$position = (int) $GLOBALS['wp_query']->current_post;
$loading = $position < 3 ? 'eager' : 'lazy';
$sizes = '(max-width: 767px) 80px, (max-width: 1023px) 36vw, (max-width: 1279px) 23vw, 300px';
$cover_id = get_post_thumbnail_id();
// Some older articles use the first editor image as their cover. Resolve its
// media-library sizes only if the attachment still matches the image in use.
if (!$cover_id) {
    $first = new WP_HTML_Tag_Processor(get_post_field('post_content', get_the_ID(), 'raw'));
    if ($first->next_tag('img') && preg_match('/\bwp-image-(\d+)\b/', (string) $first->get_attribute('class'), $match)) {
        $candidate = (int) $match[1];
        $meta = wp_get_attachment_metadata($candidate);
        if ($meta && wp_image_file_matches_image_meta(rawurldecode(get_post_images()), $meta, $candidate)) {
            $cover_id = $candidate;
        }
    }
}
if ($cover_id && wp_get_attachment_metadata($cover_id)) {
    $image = wp_get_attachment_image($cover_id, 'medium', false, [
        'title' => $title,
        'alt' => $title,
        'sizes' => $sizes,
        'loading' => $loading,
        // Let the browser handle loading instead of a second LiteSpeed placeholder.
        'data-no-lazy' => '1',
        'decoding' => 'async',
        'fetchpriority' => $position === 0 ? 'high' : 'auto',
    ]);
    if ($image) {
        echo $image;
        return;
    }
}

// Two old editor images have no usable attachment. Use the bundled sizes
// only after trying WordPress, and keep other production URLs intact.
$source = get_post_images();
$legacy = array_search($source, INTERVIEWSHOW_LEGACY_COVERS, true);
if ($legacy === false && wp_get_environment_type() !== 'local') {
    ?>
    <img title="<?php echo esc_attr($title); ?>" alt="<?php echo esc_attr($title); ?>"
         src="<?php echo esc_url($source); ?>" loading="<?php echo $loading; ?>" decoding="async" data-no-lazy="1">
    <?php
    return;
}
$variants = [];
foreach ([160, 300, 600] as $width) {
    $variants[$width] = $legacy !== false
        ? get_theme_file_uri("assets/img/{$legacy}-{$width}.webp")
        : add_query_arg('tr', "w-{$width},f-webp", $source);
}
?>
<img title="<?php echo esc_attr($title); ?>" alt="<?php echo esc_attr($title); ?>"
     src="<?php echo esc_url($variants[300]); ?>"
     srcset="<?php echo esc_url($variants[160]); ?> 160w, <?php echo esc_url($variants[300]); ?> 300w, <?php echo esc_url($variants[600]); ?> 600w"
     sizes="<?php echo esc_attr($sizes); ?>" loading="<?php echo $loading; ?>" decoding="async" data-no-lazy="1"<?php if ($position === 0) echo ' fetchpriority="high"'; ?>>
