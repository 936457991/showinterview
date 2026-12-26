# 🚀 Prism.js 快速启用指南

## ⚡ 3 步启用 Prism.js

### 1️⃣ 替换 JS 文件 (1 分钟)

```bash
cd /Users/a1-6/Downloads/pub/wp-content/themes/wordpress-theme-puock-2.8.11/assets/dist/js
cp libs-with-prism.min.js libs.min.js
```

### 2️⃣ 添加 CSS (2 分钟)

在 `header.php` 的 `</head>` 标签前添加：

```html
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/dist/style/prism-combined.min.css">
```

### 3️⃣ 清除缓存

- 清除 WordPress 缓存
- 清除浏览器缓存 (Ctrl+Shift+R)

---

## ✅ 完成！

访问您的网站，代码块应该正常高亮了。

---

## 📊 优化效果

```
原文件: 260KB
新文件: 218KB
节省:   42KB (-16%) 🎉
```

---

## 🐛 遇到问题？

查看 `PRISM_MIGRATION_GUIDE.md` 获取详细帮助。

### 快速回滚

```bash
cd assets/dist/js/
cp libs.min.js.backup-hljs.* libs.min.js
```

---

## 📚 支持的语言

✅ HTML, CSS, JavaScript, TypeScript  
✅ PHP, Python, Bash  
✅ JSON, YAML, Markdown, SQL  

---

**更多信息**: 查看 `PRISM_MIGRATION_GUIDE.md`

