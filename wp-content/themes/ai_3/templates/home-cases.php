<?php
$pk_home_case_groups = [
    'reviews' => [
        'label' => '用户评价',
        'active' => true,
        'images' => [
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/review1.jpg', 'alt' => 'Interview Aid 用户评价截图 1'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/review2.jpg', 'alt' => 'Interview Aid 用户评价截图 2'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/review3.jpg', 'alt' => 'Interview Aid 用户评价截图 3'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/review4.jpg', 'alt' => 'Interview Aid 用户评价截图 4'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/review5.jpg', 'alt' => 'Interview Aid 用户评价截图 5'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/review6.jpg', 'alt' => 'Interview Aid 用户评价截图 6'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/review7.jpg', 'alt' => 'Interview Aid 用户评价截图 7'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/review8.jpg', 'alt' => 'Interview Aid 用户评价截图 8'],
        ],
    ],
    'real' => [
        'label' => 'Offer 案例',
        'active' => false,
        'images' => [
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/google-offer.jpg', 'alt' => 'Google offer 真实案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/microsoft-offer.jpg', 'alt' => 'Microsoft offer 真实案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/openai-offer.jpg', 'alt' => 'OpenAI offer 真实案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/tiktok-offer.jpg', 'alt' => 'TikTok offer 真实案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/amazon-offer.jpg', 'alt' => 'Amazon offer 真实案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/amazon-sde2.jpg', 'alt' => 'Amazon SDE2 offer 真实案例截图'],
        ],
    ],
    'oa' => [
        'label' => 'OA 案例',
        'active' => false,
        'images' => [
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/amazon-oa.jpg', 'alt' => 'Amazon OA 在线测评案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/amazon-oa2.jpg', 'alt' => 'Amazon OA 在线测评案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/amazon-oa3.jpg', 'alt' => 'Amazon OA 第三套在线测评案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/amazon-sde-oa.jpg', 'alt' => 'Amazon SDE OA 编程题案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/intuit-oa.jpg', 'alt' => 'Intuit OA 在线测评案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/stripe-oa1.jpg', 'alt' => 'Stripe OA 在线测评案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/tiktok-oa.jpg', 'alt' => 'TikTok OA 在线测评案例截图'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/two-sigma-oa.jpg', 'alt' => 'Two Sigma OA 在线测评案例截图'],
        ],
    ],
    'vo' => [
        'label' => 'VO 案例',
        'active' => false,
        'images' => [
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/vo1.jpg', 'alt' => 'VO 面试案例截图 1'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/vo2.jpg', 'alt' => 'VO 面试案例截图 2'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/vo3.jpg', 'alt' => 'VO 面试案例截图 3'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/vo4.jpg', 'alt' => 'VO 面试案例截图 4'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/vo5-scaled.jpg', 'alt' => 'VO 面试案例截图 5'],
            ['url' => 'http://interview-aid.com/wp-content/uploads/2026/06/vo6.jpg', 'alt' => 'VO 面试案例截图 6'],
        ],
    ],
];
?>

<section class="home-cases-section" aria-label="面试案例">
    <div class="home-cases-tabs" role="tablist" aria-label="案例分类">
        <?php foreach ($pk_home_case_groups as $key => $group): ?>
            <button
                    class="home-cases-tab<?php echo $group['active'] ? ' is-active' : ''; ?>"
                    type="button"
                    role="tab"
                    aria-selected="<?php echo $group['active'] ? 'true' : 'false'; ?>"
                    aria-controls="home-cases-panel-<?php echo esc_attr($key); ?>"
                    data-home-cases-tab="<?php echo esc_attr($key); ?>">
                <?php echo esc_html($group['label']); ?>
            </button>
        <?php endforeach; ?>
    </div>

    <?php foreach ($pk_home_case_groups as $key => $group): ?>
        <div
                id="home-cases-panel-<?php echo esc_attr($key); ?>"
                class="home-cases-panel"
                role="tabpanel"
                data-home-cases-panel="<?php echo esc_attr($key); ?>"
                <?php echo $group['active'] ? '' : 'hidden'; ?>>
            <div class="home-cases-grid">
                <?php foreach ($group['images'] as $index => $image): ?>
                    <?php
                    $image_url = $image['url'];
                    $image_alt = $image['alt'];
                    $image_original = pk_normalize_imagekit_thumbnail_url($image_url);
                    $image_thumb = pk_get_img_thumbnail_src($image_url, 560, 720);
                    ?>
                    <article class="home-case-card">
                        <img
                                class="home-case-image"
                                src="<?php echo esc_url($image_thumb); ?>"
                                data-src="<?php echo esc_url($image_original); ?>"
                                data-original="<?php echo esc_url($image_original); ?>"
                                alt="<?php echo esc_attr($image_alt); ?>"
                                width="560"
                                height="720"
                                loading="lazy"
                                decoding="async">
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>
