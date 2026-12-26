#!/bin/bash

# Prism.js 下载脚本
# 用于下载 Prism.js 核心文件和常用语言包

set -e

PRISM_VERSION="1.29.0"
BASE_URL="https://cdn.jsdelivr.net/npm/prismjs@${PRISM_VERSION}"
CURRENT_DIR=$(pwd)

echo "🎨 开始下载 Prism.js v${PRISM_VERSION}"
echo "目标目录: $CURRENT_DIR"
echo "================================"

# 下载核心文件
echo "📦 下载核心文件..."
curl -Lk "${BASE_URL}/prism.min.js" -o prism.min.js
curl -Lk "${BASE_URL}/themes/prism.min.css" -o prism.min.css
echo "✅ 核心文件下载完成"

# 下载常用语言包
echo ""
echo "📦 下载语言包..."

languages=(
    "clike"
    "java"
    "python"
    "cpp"
    "c"
    "javascript"
    "markup"
    "css"
)

for lang in "${languages[@]}"; do
    echo "  - 下载 ${lang}..."
    curl -Lk "${BASE_URL}/components/prism-${lang}.min.js" -o "prism-${lang}.min.js" 2>/dev/null || echo "    ⚠️  ${lang} 下载失败（可能不存在）"
done

echo "✅ 语言包下载完成"

# 下载插件
echo ""
echo "📦 下载插件..."

# 行号插件
echo "  - 下载 line-numbers..."
curl -Lk "${BASE_URL}/plugins/line-numbers/prism-line-numbers.min.js" -o prism-line-numbers.min.js
curl -Lk "${BASE_URL}/plugins/line-numbers/prism-line-numbers.css" -o prism-line-numbers.css

# 工具栏插件
echo "  - 下载 toolbar..."
curl -Lk "${BASE_URL}/plugins/toolbar/prism-toolbar.min.js" -o prism-toolbar.min.js
curl -Lk "${BASE_URL}/plugins/toolbar/prism-toolbar.css" -o prism-toolbar.css

# 复制到剪贴板插件
echo "  - 下载 copy-to-clipboard..."
curl -Lk "${BASE_URL}/plugins/copy-to-clipboard/prism-copy-to-clipboard.min.js" -o prism-copy-to-clipboard.min.js

echo "✅ 插件下载完成"

# 统计信息
echo ""
echo "================================"
echo "📊 下载统计"
echo "================================"

total_size=$(du -sh . | awk '{print $1}')
file_count=$(ls -1 | wc -l | tr -d ' ')

echo "文件数量: ${file_count}"
echo "总大小: ${total_size}"
echo ""

# 列出文件
echo "📁 下载的文件:"
ls -lh *.js *.css 2>/dev/null | awk '{print "  - " $9 " (" $5 ")"}'

echo ""
echo "================================"
echo "✅ 下载完成！"
echo "================================"
echo ""
echo "下一步:"
echo "1. 运行 ./migrate-to-prism.sh 进行迁移"
echo "2. 或手动配置 Prism.js"
echo ""

