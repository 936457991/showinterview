<?php

namespace Puock\Theme\setting\options;

class OptionScript extends BaseOptionItem
{

    function get_fields(): array
    {
        return [
            'key' => 'script',
            'label' => __('脚本及样式', PUOCK),
            'icon' => 'dashicons-shortcode',
            'fields' => [
                [
                    'id' => 'style_color_primary',
                    'label' => __('站点主色调', PUOCK),
                    'type' => 'color',
                    'sdt' => '#1c60f3',
                ],
                [
                    'id' => 'style_colorful',
                    'label' => __('全站彩色点缀', PUOCK),
                    'type' => 'switch',
                    'sdt' => true,
                    'tips' => __('为按钮/标签/标题等增加轻量渐变与高亮点缀（偏简约，不会过度花哨）', PUOCK),
                ],
                [
                    'id' => 'style_fireworks',
                    'label' => __('点击烟花效果', PUOCK),
                    'type' => 'switch',
                    'sdt' => true,
                    'tips' => __('页面点击/轻触时显示烟花粒子效果；开启“减少动态效果”系统设置时会自动禁用', PUOCK),
                ],
                [
                    'id' => 'block_not_tran',
                    'label' => __('全站区块不透明度', PUOCK),
                    'type' => 'slider',
                    'sdt' => 100,
                    'step' => 1,
                    'max' => 100,
                    'tips' => "func:(function(args){
                        return args.h('div',[
                            args.h('span',null,'".__('小于100则会进行透明显示，部分浏览器可能不兼容', PUOCK)." '),
                            args.h(args.el.nTag,{type:'primary',size:'small',round:true},'".__("当前不透明度", PUOCK)."：'+args.data.block_not_tran+'%')
                        ])
                    })(args)"
                ],
                [
                    'id' => 'tj_code_header',
                    'label' => __('头部流量统计代码', PUOCK),
                    'type' => 'textarea',
                    'sdt' => '',
                    'tips' => __("用于在页头添加统计代码（PS：若开启无刷新加载，请在标签上加上<code>data-instant</code>属性）", PUOCK)
                ],
                [
                    'id' => 'css_code_header',
                    'label' => __('头部自定义全局CSS样式', PUOCK),
                    'type' => 'textarea',
                    'placeholder' => __('例如', PUOCK).'：#header{background-color:red !important}',
                    'sdt' => '',
                    'tips' => __('用于在页头添加统自定义CSS样式', PUOCK)
                ],
                [
                    'id' => 'tj_code_footer',
                    'label' => __('底部流量统计代码', PUOCK),
                    'type' => 'textarea',
                    'sdt' => '',
                ],
                [
                    'id' => 'footer_info',
                    'label' => __('底部页脚信息', PUOCK),
                    'type' => 'textarea',
                    'sdt' => 'Copyright Interview Show',
                ],
                [
                    'id' => '-',
                    'type' => 'panel',
                    'label' => __('底部关于我们', PUOCK),
                    'open' => pk_is_checked('footer_about_me_open'),
                    'children' => [
                        [
                            'id' => 'footer_about_me_open',
                            'label' => __('启用', PUOCK),
                            'type' => 'switch',
                            'sdt' => true,
                        ],
                        [
                            'id' => 'footer_about_me_title',
                            'label' => __('标题', PUOCK),
                            'sdt' => __('关于我们', PUOCK),
                        ],
                        [
                            'id' => 'footer_about_me',
                            'label' => __('内容', PUOCK),
                            'tips' => __('支持HTML代码', PUOCK),
                            'type' => 'textarea',
                            'sdt' => __('<strong>底部关于我们</strong>', PUOCK),
                        ],
                    ]
                ],
                [
                    'id' => '-',
                    'type' => 'panel',
                    'label' => __('底部版权说明', PUOCK),
                    'open' => pk_is_checked('footer_copyright_open'),
                    'children' => [
                        [
                            'id' => 'footer_copyright_open',
                            'label' => __('启用', PUOCK),
                            'type' => 'switch',
                            'sdt' => true,
                        ],
                        [
                            'id' => 'footer_copyright_title',
                            'label' => __('标题', PUOCK),
                            'sdt' => __('版权说明', PUOCK),
                            'tips' => __('若为空则不显示此栏目', PUOCK),
                        ],
                        [
                            'id' => 'footer_copyright',
                            'label' => __('内容', PUOCK),
                            'tips' => __('支持HTML代码', PUOCK),
                            'type' => 'textarea',
                            'sdt' => __('<strong>底部版权说明</strong>', PUOCK),
                        ],
                    ]
                ],
                [
                    'id' => 'down_tips',
                    'label' => __('下载说明', PUOCK),
                    'type' => 'textarea',
                    'sdt' => __('本站部分资源来自于网络收集，若侵犯了你的隐私或版权，请及时联系我们删除有关信息。', PUOCK),
                ],
            ],
        ];
    }
}
