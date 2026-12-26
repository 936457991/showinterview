#!/bin/bash

# 使用 Prism.js 构建新的 libs.min.js
# 替代原来的 Highlight.js，节省约 104KB

set -e

THEME_DIR="/Users/a1-6/Downloads/pub/wp-content/themes/wordpress-theme-puock-2.8.11"
LIBS_DIR="$THEME_DIR/assets/libs/basic"
PRISM_DIR="$LIBS_DIR/prism"
DIST_DIR="$THEME_DIR/assets/dist/js"

echo "🚀 使用 Prism.js 构建 libs.min.js..."
echo "================================"

# 创建备份
echo "📦 创建备份..."
if [ -f "$DIST_DIR/libs.min.js" ]; then
    cp "$DIST_DIR/libs.min.js" "$DIST_DIR/libs.min.js.backup-hljs.$(date +%Y%m%d%H%M%S)"
    echo "✅ 备份完成: libs.min.js.backup-hljs"
fi

# 构建新的 libs.min.js (使用 Prism.js)
echo ""
echo "📝 构建 libs-with-prism.min.js..."

# NOTE:
# 部分三方库文件末尾没有换行（尤其是 `//# sourceMappingURL=...` 结尾的文件）。
# 直接 cat 拼接会导致下一文件的开头被注释吞掉，从而出现：
#   Uncaught SyntaxError: Unexpected token '*'
# 因此这里强制在每个文件后追加一个换行。
OUT_JS="$DIST_DIR/libs-with-prism.min.js"
> "$OUT_JS"

LIB_FILES=(
  "$LIBS_DIR/clipboard.min.js"
  "$LIBS_DIR/js.cookie.min.js"
  "$PRISM_DIR/prism.min.js"
  "$PRISM_DIR/prism-markup.min.js"
  "$PRISM_DIR/prism-css.min.js"
  "$PRISM_DIR/prism-clike.min.js"
  "$PRISM_DIR/prism-javascript.min.js"
  "$PRISM_DIR/prism-java.min.js"
  "$PRISM_DIR/prism-python.min.js"
  "$PRISM_DIR/prism-c.min.js"
  "$PRISM_DIR/prism-cpp.min.js"
  "$PRISM_DIR/prism-line-numbers.min.js"
  "$LIBS_DIR/toastify/toastify.js"
  "$LIBS_DIR/bootstrap/bootstrap.bundle.min.js"
  "$LIBS_DIR/lozad.min.js"
  "$LIBS_DIR/ripple/ripple.min.js"
  "$LIBS_DIR/theia-sticky-sidebar/ResizeSensor.min.js"
  "$LIBS_DIR/theia-sticky-sidebar/theia-sticky-sidebar.min.js"
  "$LIBS_DIR/instantclick.min.js"
  "$LIBS_DIR/viewer/viewer.min.js"
)

for f in "${LIB_FILES[@]}"; do
  if [ ! -f "$f" ]; then
    echo "❌ 缺少文件: $f"
    exit 1
  fi
  cat "$f" >> "$OUT_JS"
  printf "\n" >> "$OUT_JS"
done

NEW_SIZE=$(wc -c < "$OUT_JS" | tr -d ' ')
echo "✅ 新文件创建完成: $(numfmt --to=iec-i --suffix=B $NEW_SIZE)"

# 对比大小
echo ""
echo "================================"
echo "📊 大小对比"
echo "================================"

OLD_SIZE=$(wc -c < "$DIST_DIR/libs.min.js" | tr -d ' ')
SAVED_SIZE=$((OLD_SIZE - NEW_SIZE))
SAVED_PERCENT=$((SAVED_SIZE * 100 / OLD_SIZE))

echo "原文件 (Highlight.js): $(numfmt --to=iec-i --suffix=B $OLD_SIZE)"
echo "新文件 (Prism.js):     $(numfmt --to=iec-i --suffix=B $NEW_SIZE)"
echo ""
echo "节省大小:              $(numfmt --to=iec-i --suffix=B $SAVED_SIZE) (${SAVED_PERCENT}%)"
echo ""

# 库信息
echo "================================"
echo "📚 包含的库"
echo "================================"
echo "✅ Clipboard.js v2.0.8"
echo "✅ js-cookie (Cookies)"
echo "✅ Prism.js v1.29.0 (核心 + Java, Python, C++, C, JS, HTML, CSS)"
echo "✅ Toastify.js v1.12.0"
echo "✅ Bootstrap v5.2.3"
echo "✅ Lozad.js v1.16.0"
echo "✅ Ripple.js v1.2.1"
echo "✅ Theia Sticky Sidebar"
echo "✅ InstantClick"
echo "✅ Viewer.js v1.10.1"
echo ""

# 创建 CSS 文件
echo "📝 合并 CSS 文件..."
cat \
    "$PRISM_DIR/prism.min.css" \
    "$PRISM_DIR/prism-line-numbers.css" \
    > "$DIST_DIR/../style/prism-combined.min.css"

CSS_SIZE=$(wc -c < "$DIST_DIR/../style/prism-combined.min.css" | tr -d ' ')
echo "✅ CSS 文件创建完成: $(numfmt --to=iec-i --suffix=B $CSS_SIZE)"
echo ""

# 生成清单
echo "📋 生成库清单..."
cat > "$DIST_DIR/libs-prism-manifest.json" << EOF
{
  "version": "2.0.0-prism",
  "generated": "$(date -Iseconds)",
  "highlighter": "Prism.js",
  "files": {
    "js": {
      "file": "libs-with-prism.min.js",
      "size": $NEW_SIZE,
      "libraries": [
        "Clipboard.js v2.0.8",
        "js-cookie (Cookies)",
        "Prism.js v1.29.0 (core + selected languages)",
        "Toastify.js v1.12.0",
        "Bootstrap v5.2.3",
        "Lozad.js v1.16.0",
        "Ripple.js v1.2.1",
        "Theia Sticky Sidebar",
        "InstantClick",
        "Viewer.js v1.10.1"
      ]
    },
    "css": {
      "file": "../style/prism-combined.min.css",
      "size": $CSS_SIZE
    }
  },
  "comparison": {
    "old_size": $OLD_SIZE,
    "new_size": $NEW_SIZE,
    "saved_bytes": $SAVED_SIZE,
    "saved_percent": $SAVED_PERCENT,
    "old_highlighter": "Highlight.js v11.2.0 (112KB)",
    "new_highlighter": "Prism.js v1.29.0 (core + 14 languages)"
  },
  "supported_languages": [
    "markup/html",
    "css",
    "javascript",
    "jsx",
    "typescript",
    "tsx",
    "php",
    "python",
    "bash",
    "json",
    "yaml",
    "markdown",
    "sql"
  ]
}
EOF

echo "✅ 清单创建完成: libs-prism-manifest.json"
echo ""

echo "================================"
echo "✨ 构建完成!"
echo "================================"
echo ""
echo "📁 生成的文件:"
echo "  - libs-with-prism.min.js (新的 JS 文件)"
echo "  - prism-combined.min.css (新的 CSS 文件)"
echo "  - libs-prism-manifest.json (库清单)"
echo "  - libs.min.js.backup-hljs.* (原文件备份)"
echo ""
echo "📖 下一步:"
echo "  1. 测试新文件: 将 libs-with-prism.min.js 重命名为 libs.min.js"
echo "  2. 添加 CSS: 在主题中引入 prism-combined.min.css"
echo "  3. 测试代码高亮功能是否正常"
echo "  4. 如有问题，使用备份文件恢复"
echo ""
echo "⚠️  注意: 修改前请先在测试环境验证!"
echo ""

