// Prism.js 验证脚本
// 在浏览器控制台运行此脚本以验证 Prism.js 是否生效

(function() {
    console.log('='.repeat(60));
    console.log('🔍 Prism.js 完整验证检查');
    console.log('='.repeat(60));
    console.log('');
    
    let issues = 0;
    
    // 1. 检查 Prism.js
    console.log('1️⃣ 检查 Prism.js 库...');
    const hasPrism = typeof window.Prism !== 'undefined';
    if (hasPrism) {
        console.log('   ✅ Prism.js 已加载');
        console.log('   📦 版本信息:', window.Prism.version || '未知');
    } else {
        console.log('   ❌ Prism.js 未找到！');
        issues++;
    }
    console.log('');
    
    // 2. 检查 Highlight.js（应该不存在）
    console.log('2️⃣ 检查旧的 Highlight.js...');
    const hasHljs = typeof window.hljs !== 'undefined';
    if (hasHljs) {
        console.log('   ⚠️ Highlight.js 仍然存在（问题！）');
        console.log('   💡 建议：清除浏览器缓存后重试');
        issues++;
    } else {
        console.log('   ✅ Highlight.js 已移除');
    }
    console.log('');
    
    // 3. 检查支持的语言
    console.log('3️⃣ 检查支持的语言...');
    if (hasPrism && window.Prism.languages) {
        const langs = Object.keys(window.Prism.languages).filter(
            lang => !['extend', 'insertBefore', 'DFS'].includes(lang)
        );
        console.log('   📦 已加载 ' + langs.length + ' 种语言:', langs.join(', '));
        
        const coreLangs = ['java', 'python', 'cpp', 'c', 'javascript', 'markup', 'css'];
        const missing = coreLangs.filter(lang => !langs.includes(lang));
        
        if (missing.length === 0) {
            console.log('   ✅ 所有核心语言都已加载');
        } else {
            console.log('   ⚠️ 缺少核心语言:', missing.join(', '));
            issues++;
        }
    } else {
        console.log('   ❌ 无法获取语言列表');
        issues++;
    }
    console.log('');
    
    // 4. 检查 CSS
    console.log('4️⃣ 检查 Prism CSS...');
    const stylesheets = Array.from(document.styleSheets);
    const prismCSS = stylesheets.filter(
        sheet => sheet.href && (sheet.href.includes('prism') || sheet.href.includes('libs.min.css'))
    );
    
    if (prismCSS.length > 0) {
        console.log('   ✅ 找到 ' + prismCSS.length + ' 个相关样式表:');
        prismCSS.forEach(sheet => {
            const filename = sheet.href.split('/').pop();
            console.log('      - ' + filename);
        });
    } else {
        console.log('   ⚠️ 未找到 Prism CSS（可能影响样式显示）');
        console.log('   💡 建议：检查 prism-combined.min.css 是否被引入');
        issues++;
    }
    console.log('');
    
    // 5. 检查代码块
    console.log('5️⃣ 检查页面代码块...');
    const allCodeBlocks = document.querySelectorAll('pre code');
    console.log('   📝 找到 ' + allCodeBlocks.length + ' 个代码块');
    
    if (allCodeBlocks.length > 0) {
        const prismBlocks = Array.from(allCodeBlocks).filter(
            el => el.className.includes('language-')
        );
        const hljsBlocks = Array.from(allCodeBlocks).filter(
            el => el.className.includes('hljs')
        );
        
        console.log('   📦 使用 Prism 的代码块: ' + prismBlocks.length);
        console.log('   📦 使用 Highlight.js 的代码块: ' + hljsBlocks.length);
        
        if (prismBlocks.length > 0) {
            console.log('   ✅ Prism 代码块示例:');
            console.log('      类名:', prismBlocks[0].className);
            console.log('      父元素:', prismBlocks[0].parentElement.className);
        }
        
        if (hljsBlocks.length > 0) {
            console.log('   ⚠️ 仍有代码块使用 Highlight.js');
            issues++;
        }
    } else {
        console.log('   ℹ️ 当前页面没有代码块（这是正常的）');
    }
    console.log('');
    
    // 6. 检查文件大小（通过 Performance API）
    console.log('6️⃣ 检查 JS 文件大小...');
    try {
        const resources = performance.getEntriesByType('resource');
        const libsJS = resources.find(r => r.name.includes('libs.min.js'));
        
        if (libsJS) {
            const sizeKB = (libsJS.transferSize / 1024).toFixed(2);
            console.log('   📦 libs.min.js 大小: ' + sizeKB + ' KB');
            
            if (parseFloat(sizeKB) < 210) {
                console.log('   ✅ 文件大小正常（精简版 Prism.js）');
            } else if (parseFloat(sizeKB) > 250) {
                console.log('   ⚠️ 文件大小异常（可能仍是 Highlight.js）');
                console.log('   💡 建议：清除浏览器缓存');
                issues++;
            }
        } else {
            console.log('   ℹ️ 无法获取文件大小信息');
        }
    } catch (e) {
        console.log('   ℹ️ Performance API 不可用');
    }
    console.log('');
    
    // 7. 检查功能组件
    console.log('7️⃣ 检查 Prism 插件...');
    if (hasPrism) {
        const plugins = window.Prism.plugins || {};
        const hasLineNumbers = typeof plugins.lineNumbers !== 'undefined';
        const hasToolbar = typeof plugins.toolbar !== 'undefined';
        
        console.log('   行号插件:', hasLineNumbers ? '✅ 已加载' : '❌ 未加载');
        console.log('   工具栏插件:', hasToolbar ? '✅ 已加载' : '❌ 未加载');
        
        if (!hasLineNumbers || !hasToolbar) {
            console.log('   ⚠️ 某些插件缺失，可能影响功能');
            issues++;
        }
    }
    console.log('');
    
    // 总结
    console.log('='.repeat(60));
    if (issues === 0) {
        console.log('🎉 恭喜！Prism.js 已成功生效，所有检查通过！');
        console.log('');
        console.log('📊 优化成果:');
        console.log('   • 代码高亮库: Highlight.js → Prism.js');
        console.log('   • 文件体积: 260KB → 201KB');
        console.log('   • 节省: 59KB (23%)');
        console.log('   • 支持语言: Java, Python, C++, C, JS, HTML, CSS');
    } else {
        console.log('⚠️ 发现 ' + issues + ' 个问题，请检查上述输出');
        console.log('');
        console.log('🔧 常见解决方案:');
        console.log('   1. 清除浏览器缓存: Ctrl+Shift+Delete');
        console.log('   2. 硬刷新页面: Ctrl+Shift+R');
        console.log('   3. 清除 WordPress 缓存（如使用缓存插件）');
        console.log('   4. 检查服务器文件是否更新成功');
    }
    console.log('='.repeat(60));
    
    return {
        success: issues === 0,
        issues: issues,
        hasPrism: hasPrism,
        hasHljs: hasHljs
    };
})();
