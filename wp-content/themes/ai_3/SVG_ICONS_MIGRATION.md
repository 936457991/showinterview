# Font Awesome 到 SVG 图标迁移说明

## 已完成的更改

### 1. 创建了 SVG 图标系统
- 新增文件：`inc/fun/svg-icons.php` - 包含所有 SVG 图标的 PHP 函数
- 新增文件：`assets/css/svg-icons.css` - SVG 图标的样式文件

### 2. 替换了所有 Font Awesome 图标
已将以下文件中的 Font Awesome 图标替换为 SVG：
- `404.php`
- `error.php`
- `comments.php`
- `header.php`
- `functions.php`
- `inc/fun/core.php`
- `inc/fun/widget.php`
- `inc/fun/short-code.php`
- `inc/fun/comment.php`
- `inc/fun/comment-ajax.php`
- `inc/ajax/dialog-reward.php`
- `inc/ajax/page-poster.php`
- `inc/ajax/page-front-login.php`
- `inc/ajax/dialog-post-share.php`
- `pages/template-chatgpt.php`
- `pages/thmplate-sitemap.php`
- `pages/template-moments.php`
- `templates/post-actions.php`
- `templates/module-links.php`
- `templates/module-post.php`

### 3. 删除了 Font Awesome 文件
- 删除：`assets/libs/basic/fontawesome/` 整个文件夹
- 删除：`assets/dist/webfonts/` 中的所有 Font Awesome 字体文件

### 4. 更新了资源加载
- 修改：`inc/init.php` - 添加了 SVG 图标 CSS 的加载
- 修改：`inc/fun/core.php` - 引入了 `svg-icons.php`

## 需要手动完成的步骤

### 重新构建 libs.min.css

由于 `assets/dist/style/libs.min.css` 是一个合并的 CSS 文件，包含了 Font Awesome 的样式，需要重新构建以移除 Font Awesome 的引用。

**步骤：**

1. 确保已安装 Node.js 和 npm

2. 在主题根目录安装依赖：
```bash
cd /Users/a1-6/Downloads/pub/wp-content/themes/wordpress-theme-puock-2.8.11
npm install
```

3. 重新构建 CSS 和 JS 文件：
```bash
npm run build
```

这将重新生成 `assets/dist/style/libs.min.css`，不再包含 Font Awesome 的样式。

## 使用 SVG 图标

### PHP 中使用

```php
// 输出 SVG 图标
pk_svg_icon('home', 'pk-icon mr-1');

// 获取 SVG 图标字符串（不直接输出）
$icon = pk_get_svg_icon('search', 'pk-icon');
```

### 可用的图标名称

**Regular 图标：**
- comments, face-smile, paper-plane, gem, folder-open
- thumbs-up, images, clock, eye, comment

**Solid 图标：**
- tag, qrcode, broom, bolt-lightning

**标准图标：**
- home, right-to-bracket, bars, sun, moon, circle-half-stroke
- search, close, lock, share-from-square, warning, sack-dollar
- link, chevron-down, angle-right, angle-up, copy, download

**品牌图标：**
- alipay, weixin, qq, twitter, facebook, weibo

## 样式说明

SVG 图标使用 `pk-icon` 类，支持以下辅助类：
- 大小：`t-sm`, `t-md`, `t-lg`, `t-xl`
- 间距：`mr-1`, `mr-2`, `ml-1`, `ml-2`, `me-1`, `me-2`
- 颜色：继承父元素的 `color` 属性

## 优势

1. **性能提升**：不需要加载字体文件，减少 HTTP 请求
2. **更小的文件大小**：只包含实际使用的图标
3. **更好的可访问性**：SVG 可以被屏幕阅读器更好地识别
4. **更灵活的样式控制**：可以使用 CSS 直接控制图标的颜色和大小

## 注意事项

- 如果需要添加新图标，请在 `inc/fun/svg-icons.php` 中的 `$icons` 数组中添加
- SVG 路径数据可以从 [Font Awesome 官网](https://fontawesome.com/icons) 获取
- 确保新图标的 `viewBox` 属性正确设置

