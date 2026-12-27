# 文章加载与 LiteSpeed 缓存

## 发布前检查

从项目根目录运行以下命令。主题已包含构建后的文件，修改第三方库清单时才需要重新生成。

```sh
php tools/check-deploy.php
python3 -B tools/test_warm_article_cache.py
(cd wp-content/themes/interviewshow && node node_modules/gulp/bin/gulp.js lib_script)
```

部署时一同更新主题、MU 插件和静态文件。通用包 `libs.min.js` 不再包含 Prism。高亮依赖单独的
`prism-bundle.min.js`，请勿用旧的合包脚本覆盖。同步更新自定义静态源，检查两个包的版本。
普通文章的小样式交由 WordPress 在内联预算内处理。自定义外部资源和超出预算的样式仍走外链。

## 页面缓存未命中时的回归检查

在隔离副本用同一份数据、插件设置和固定链接分别渲染变更前后的页面。让请求进入 WordPress，
记录 `get_num_queries()`，单独测量真实服务器的首字节时间。比较时保持对象缓存状态一致。
列表模板在 `local` 环境会额外加载预览数据，模拟线上列表时可在离线副本使用 `staging`。

| 页面 | 检查内容 |
| --- | --- |
| 案例列表、分类和搜索 | 封面附件及其元数据按页批量读取。检查分类顺序、当前项、分页总数、空结果和各页文章是否重复或遗漏 |
| 文章详情 | 核对延伸阅读的标题、链接、顺序和 LiteSpeed 关联标签。覆盖同公司文章充足、需按分类补齐以及含 `%category%` 的固定链接 |
| 桌面与手机菜单 | 检查当前项、子菜单、登录入口和未配置主菜单的页面。两种菜单复用当前请求的菜单树 |
| 旧图片 | 检查 Apple SWE Intern 的列表封面、正文和分享图。编辑器换图后应使用新地址，其他域名的同名图片应保持原样 |
| 后台编辑器 | 确认页面设置中的链接和书籍分类选项仍可用。前台不应为这些选项查询链接分类 |

## 在隔离站逐项对照

用与生产相同版本的 LiteSpeed Cache 和主题。先备份站点与插件设置，停用测试站的邮件、外部统计与生产 CDN 同步。
脚本只在 WordPress 的 local 或 staging 单站点上运行。它通过插件保存接口更新设置与相关文件，保留页面缓存。
同一时间只做一个试验，每次都用新进程检查设置。

```sh
wp eval-file tools/litespeed-trial.php check
wp eval-file tools/litespeed-trial.php guest-off
wp eval-file tools/litespeed-trial.php check
# 采样后恢复原设置
wp eval-file tools/litespeed-trial.php restore
wp eval-file tools/litespeed-trial.php check
```

将 `guest-off` 换成下表中的另一项即可独立测试。脚本只把原先开启的选项改为关闭，并记录试验名。
如果保存中断，先检查当前状态，再用 `restore` 还原该项。勿在试验期间手工改变同一项。

| 试验 | 仅改动的选项 | 重点验证 |
| --- | --- | --- |
| `guest-off` | `guest` | 访客检测与二次导航消失。Guest Optimization 在此期间也不会生效 |
| `guest-optm-off` | `guest_optm` | 保留访客模式，单测附加优化对 CSS 和脚本顺序的影响 |
| `narrow-purge` | `purge-post_p` | 取消每次发文时清理所有固定页面，保留首页、文章列表、近期文章组件和分类清理规则 |

在每轮切换及恢复后，清理测试站相应网址的旧页面缓存，预热并确认命中。每页每组用相同地区、设备和浏览器
做 5 次独立匿名访问，另记冷缓存。保留网络日志，从最初进入到正文稳定可读计时，避免整页刷新重置计时。
比较 Meta VO、TikTok OA、Coinbase OA、Apple VO 与 Meta 指南的中位数，区分 HIT 和 MISS。

准备在正式站关闭访客模式前，建议先确认每次只请求一份 HTML，两篇慢文的正文稳定时间中位数各改善至少
10%，其他样文无超过 10% 的持续退化。检查菜单、目录、代码高亮与复制、语言、规范链接、登录及预览隔离。
测试站默认不加载生产 Google Ads，正式站需另核验事件队列与咨询转化，避免重复计数。

调整清理规则前，先在测试站修改被推荐文章的标题或可见性。引用它的页面和列表应更新，无关固定页应保持命中。
另测新文章能否进入推荐，以及直接修改固定页面后是否更新。发现旧内容、语言混用或显著退化时恢复设置，清理受影响页面并重新预热。

## 按需预热公开文章

根据实际流量挑选常用入口。命令默认只列出计划，添加 `--execute` 才会向正式站发出请求。

```sh
python3 tools/warm-article-cache.py /vo/meta-interview-experience/ /oa/coinbase-swe-intern-oa/
python3 tools/warm-article-cache.py --execute /vo/meta-interview-experience/ /oa/coinbase-swe-intern-oa/
```

每批最多 10 条，串行访问两轮，间隔至少 1 秒。工具不跟随跳转，不带登录信息，校验公开文章标记、语言和规范链接。
第二轮未命中会返回非零状态。若访客模式开启，仅验证无 Cookie 首访版本。重复 MISS 时检查响应头与清理日志，
避免持续重试。多语言上线后按各语言真实网址分别预热。工具不会设置定时任务或清理缓存。
