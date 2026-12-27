# Interview Show 第一批文章译稿

按抓取时网站公开的发布时间倒序选取 10 篇简体原文，9 篇 OA、1 篇 Guide。每篇各有英文和台湾繁体中文译稿，包含标题、摘要、正文、图片替代文字与原文关联信息。所有译稿为本地草稿，未写入线上。

站内服务及联系链接已本地化，配图、特色图与其他文章引用保留原站地址。图片中的文字保持原样。

## 审校备注

- BCG Summer Intern 第 3 题的原文将 2023 年 3 月 16 日至 4 月 15 日写成最近 30 天，含首尾共 31 天。译稿以原题指定日期表述，发布前建议对照试题确认统计区间。
- Databricks 第 4 题将按秩合并与 Union by Size 并列。译文按英文术语说明为依集合大小合并。
- 原文来自考生经验，未向各公司独立核实当前招聘流程。繁体转换采用 OpenCC 台湾词汇并做了技术术语及上下文修订。

## WordPress 草稿

drafts.php 首行用于阻止直接访问，其余内容为 JSON 格式的 20 份译稿。导入脚本只读取数据。主题输出 H1，正文从 H2 开始。

import-posts.php 是可选 WP-CLI 导入脚本。需使用已启用 Polylang、默认语言为 zh、另有 en 和 zh-tw 的同源 WordPress 站点。使用具有编辑文章和管理分类权限的账户。先备份数据库并在测试站核对。在当前目录运行。以下命令中的路径和账户请按实际环境设置。

仅检查，不写入

    wp --path=/path/to/wordpress --user=EDITOR eval-file "$PWD/import-posts.php" "$PWD/drafts.php"

仅在确认导入后执行

    wp --path=/path/to/wordpress --user=EDITOR eval-file "$PWD/import-posts.php" "$PWD/drafts.php" apply

脚本检查原文 ID、标题、修改时间、分类和特色图，跳过已关联译文。执行 apply 时会按需建立并关联 OA 和 Guide 的译文分类，拟用 oa-en、oa-tw、guide-en、guide-tw，分类可能在前台可见。脚本同时建立文章语言关联，仅将译文保存为草稿。若有同名分类冲突，请先核对分类翻译。脚本不做原子回滚，出现错误后先检查已建立的记录。

在隔离的 WordPress、Polylang 环境中使用映射后的原文 ID、时间、标题、分类和媒体 ID 模拟 WP-CLI 入口，已检查预检、首次导入、重复导入、译文内容、摘要、分类、特色图和语言关联。线上数据库未执行导入或预检。发布前需核对站点实际生成的固定链接、canonical、hreflang、图片与列表显示。
