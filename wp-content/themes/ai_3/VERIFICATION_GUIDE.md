# ✅ Prism.js 生效验证指南

## 🔍 快速检查清单

### 1️⃣ 文件验证（本地）

```bash
# 检查新文件是否存在且体积正确
cd /Users/a1-6/Downloads/pub/wp-content/themes/wordpress-theme-puock-2.8.11/assets/dist

# libs.min.js 应该是 201KB
ls -lh js/libs.min.js

# prism-combined.min.css 应该是 2.5KB
ls -lh style/prism-combined.min.css

# 检查备份文件是否存在（保险起见）
ls -lh js/libs.min.js.backup-final
```

**预期输出：**
```
js/libs.min.js              201K
style/prism-combined.min.css  2.5K
js/libs.min.js.backup-final 260K (原始 Highlight.js 版本)
```

---

## 🌐 浏览器验证

### 2️⃣ 检查 JavaScript 库加载

#### 方法 A：浏览器开发者工具

1. **打开网站** → 按 `F12` 打开开发者工具
2. **切换到 Console 标签**
3. **输入以下命令并回车：**

```javascript
// 检查 Prism.js 是否存在
console.log('Prism.js:', typeof window.Prism);
// 应该输出: "object"

// 检查 Highlight.js 是否存在（应该不存在）
console.log('Highlight.js:', typeof window.hljs);
// 应该输出: "undefined"

// 查看 Prism 支持的语言
console.log('Supported Languages:', Object.keys(Prism.languages));
// 应该输出: ["markup", "css", "javascript", "java", "python", "cpp", "c", ...]
```

**预期结果：**
- ✅ `window.Prism` → `object` （存在）
- ✅ `window.hljs` → `undefined` （不存在）
- ✅ 支持的语言包含：`java`, `python`, `cpp`, `c`, `javascript`, `markup`, `css`

---

#### 方法 B：网络请求检查

1. **开发者工具** → **Network 标签**
2. **刷新页面** (Ctrl+R / Cmd+R)
3. **过滤**: 输入 `libs.min.js`
4. **检查文件大小**

**预期结果：**
- ✅ `libs.min.js` 大小约 **201KB** (如果看到 260KB 说明未生效)
- ✅ 请求状态：**200** 或 **304 (缓存)**

**如果看到 260KB：**
```bash
# 清除浏览器缓存
- Chrome: Ctrl+Shift+Delete → 清除缓存
- 或使用硬刷新: Ctrl+Shift+R (Chrome/Firefox)
```

---

### 3️⃣ 检查 CSS 是否加载

**开发者工具 → Network → 过滤 `css`**

查找是否有以下文件：
- ✅ `prism-combined.min.css` (2.5KB)
- 或者 `prism*.css`

**如果没有找到：**

需要在主题中手动添加 CSS 引用。检查以下文件：

```bash
# 查找 CSS 引用位置
grep -r "libs.min.css" wp-content/themes/wordpress-theme-puock-2.8.11/
```

---

## 🎨 代码高亮功能测试

### 4️⃣ 前端代码块检查

1. **访问包含代码块的页面**（文章/技术文档）
2. **右键点击代码块** → **检查元素**

#### 检查 HTML 结构

**Prism.js 特征（新版）：**
```html
<pre class="line-numbers" id="hljs-item-0">
    <code class="language-java">
        <!-- 代码内容 -->
    </code>
</pre>

<!-- 应该有 Prism 生成的行号容器 -->
<div class="line-numbers-rows">
    <span></span>
    <span></span>
    ...
</div>
```

**Highlight.js 特征（旧版，不应该存在）：**
```html
<pre>
    <code class="hljs language-java">
        <!-- 代码内容 -->
    </code>
</pre>
```

**关键区别：**
- ✅ Prism: `class="language-xxx"` + `line-numbers`
- ❌ Highlight.js: `class="hljs language-xxx"`

---

### 5️⃣ 功能测试

测试以下功能是否正常：

#### ✅ 代码高亮
- [ ] Java 代码有语法高亮
- [ ] Python 代码有语法高亮
- [ ] C++ 代码有语法高亮
- [ ] JavaScript 代码有语法高亮

#### ✅ 行号显示
- [ ] 代码块左侧显示行号
- [ ] 行号对齐正确

#### ✅ 复制功能
- [ ] 代码块右上角有复制按钮（SVG 图标）
- [ ] 点击复制按钮可以复制代码
- [ ] 复制后显示提示信息

#### ✅ 装饰元素
- [ ] 代码块顶部有三个点装饰（macOS 风格）

---

## 🐛 常见问题排查

### 问题 1: 代码块没有高亮

**原因：** CSS 文件未加载

**解决方案：**

检查主题的 `functions.php` 或头部模板文件，确保引入了 CSS：

```bash
# 查找 CSS 引用位置
cd /Users/a1-6/Downloads/pub/wp-content/themes/wordpress-theme-puock-2.8.11
grep -rn "libs.min.css" inc/ *.php
```

**如果找到引用位置，添加 Prism CSS：**

```php
// 在 libs.min.css 后面添加
wp_enqueue_style(
    'prism-combined',
    get_template_directory_uri() . '/assets/dist/style/prism-combined.min.css',
    array(),
    '1.29.0'
);
```

---

### 问题 2: 浏览器控制台报错

#### 错误：`Prism is not defined`

**原因：** libs.min.js 加载失败或缓存问题

**解决方案：**
```bash
# 1. 清除浏览器缓存（硬刷新）
Ctrl+Shift+R (Chrome/Firefox)

# 2. 检查文件路径
cd /Users/a1-6/Downloads/pub/wp-content/themes/wordpress-theme-puock-2.8.11/assets/dist/js
ls -lh libs.min.js

# 3. 检查文件内容
head -c 100 libs.min.js
# 应该看到 Prism 相关的代码
```

---

### 问题 3: 仍然看到 Highlight.js 相关代码

**原因：** CDN 缓存或服务器缓存

**解决方案：**
```bash
# 1. 清除 WordPress 缓存
# 如果使用了缓存插件（WP Rocket, W3 Total Cache 等）
# 进入 WordPress 管理后台 → 缓存设置 → 清除所有缓存

# 2. 检查 CDN 配置
# 如果使用了 CDN（Cloudflare 等），清除 CDN 缓存

# 3. 验证服务器文件
ssh your-server
cd /path/to/wordpress/wp-content/themes/wordpress-theme-puock-2.8.11/assets/dist/js
ls -lh libs.min.js
# 确认是 201KB 而不是 260KB
```

---

### 问题 4: 不支持某种语言的高亮

**原因：** 该语言未包含在精简版中

**当前支持的语言：**
- ✅ Java
- ✅ Python
- ✅ C++
- ✅ C
- ✅ JavaScript
- ✅ HTML (markup)
- ✅ CSS

**如需添加其他语言（如 PHP、TypeScript）：**

1. 编辑下载脚本：
```bash
nano assets/libs/basic/prism/download-prism.sh
```

2. 在 `languages=()` 数组中添加语言：
```bash
languages=(
    "java"
    "python"
    "cpp"
    "c"
    "javascript"
    "markup"
    "css"
    "php"        # 添加 PHP
    "typescript" # 添加 TypeScript
)
```

3. 重新下载和构建：
```bash
cd assets/libs/basic/prism && bash download-prism.sh
cd ../../../../ && bash build-libs-prism.sh
```

4. 提交变更：
```bash
git add -A wp-content/themes/wordpress-theme-puock-2.8.11/
git commit -m "添加 PHP 和 TypeScript 语言支持"
```

---

## 🧪 完整测试脚本

将以下代码粘贴到浏览器控制台，一键检测：

```javascript
(function() {
    console.log('='.repeat(50));
    console.log('🔍 Prism.js 验证检查');
    console.log('='.repeat(50));
    
    // 1. 检查 Prism.js
    const hasPrism = typeof window.Prism !== 'undefined';
    console.log(hasPrism ? '✅' : '❌', 'Prism.js:', hasPrism ? 'LOADED' : 'NOT FOUND');
    
    // 2. 检查 Highlight.js（应该不存在）
    const hasHljs = typeof window.hljs !== 'undefined';
    console.log(hasHljs ? '⚠️' : '✅', 'Highlight.js:', hasHljs ? 'STILL EXISTS (问题!)' : 'REMOVED');
    
    // 3. 检查支持的语言
    if (hasPrism && window.Prism.languages) {
        const langs = Object.keys(window.Prism.languages);
        console.log('📦 支持的语言 (' + langs.length + '):', langs.join(', '));
        
        // 检查核心语言
        const coreLangs = ['java', 'python', 'cpp', 'c', 'javascript', 'markup', 'css'];
        const missing = coreLangs.filter(lang => !langs.includes(lang));
        if (missing.length === 0) {
            console.log('✅ 所有核心语言都已加载');
        } else {
            console.log('⚠️ 缺少语言:', missing.join(', '));
        }
    }
    
    // 4. 检查 CSS
    const prismCSS = Array.from(document.styleSheets).some(
        sheet => sheet.href && sheet.href.includes('prism')
    );
    console.log(prismCSS ? '✅' : '❌', 'Prism CSS:', prismCSS ? 'LOADED' : 'NOT FOUND');
    
    // 5. 检查代码块
    const codeBlocks = document.querySelectorAll('pre code');
    console.log('📝 页面代码块数量:', codeBlocks.length);
    
    if (codeBlocks.length > 0) {
        const prismBlocks = Array.from(codeBlocks).filter(
            el => el.className.includes('language-')
        );
        console.log('📦 使用 Prism 的代码块:', prismBlocks.length);
        
        if (prismBlocks.length > 0) {
            console.log('✅ 代码块示例:', prismBlocks[0].className);
        }
    }
    
    console.log('='.repeat(50));
    
    // 总结
    if (hasPrism && !hasHljs && prismCSS) {
        console.log('🎉 Prism.js 已成功生效！');
    } else {
        console.log('⚠️ 存在问题，请检查上述输出');
    }
    
    console.log('='.repeat(50));
})();
```

**预期输出：**
```
==================================================
🔍 Prism.js 验证检查
==================================================
✅ Prism.js: LOADED
✅ Highlight.js: REMOVED
📦 支持的语言 (7): markup, css, javascript, java, python, cpp, c
✅ 所有核心语言都已加载
✅ Prism CSS: LOADED
📝 页面代码块数量: 5
📦 使用 Prism 的代码块: 5
✅ 代码块示例: language-java
==================================================
🎉 Prism.js 已成功生效！
==================================================
```

---

## 📊 性能对比测试

### 使用 PageSpeed Insights

1. 访问：https://pagespeed.web.dev/
2. 输入您的网站 URL
3. 对比优化前后的指标

**关注指标：**
- **FCP** (首次内容绘制)：应该更快
- **LCP** (最大内容绘制)：应该提升
- **Total Blocking Time**：应该减少
- **Speed Index**：应该提升

**预期提升：**
- JS 体积减少：59KB
- 加载时间：提升 5-8%

---

## ✅ 最终验证清单

- [ ] `libs.min.js` 文件大小为 201KB
- [ ] 浏览器控制台 `window.Prism` 存在
- [ ] 浏览器控制台 `window.hljs` 不存在
- [ ] 支持 Java, Python, C++, C 等核心语言
- [ ] 代码块有语法高亮
- [ ] 代码块有行号显示
- [ ] 复制按钮可用
- [ ] CSS 样式正确加载
- [ ] 无 JavaScript 错误
- [ ] 页面加载速度提升

**全部通过 = Prism.js 已成功生效！** 🎉

---

## 🆘 需要帮助？

如果遇到问题，请提供以下信息：
1. 浏览器控制台的截图
2. Network 标签中 `libs.min.js` 的大小
3. 测试脚本的输出结果
4. 代码块的 HTML 结构（右键 → 检查元素）

---

**文档版本**: 1.0  
**最后更新**: 2026-01-02  
**相关文档**: `OPTIMIZATION_SUMMARY.md`, `PRISM_QUICK_START.md`

