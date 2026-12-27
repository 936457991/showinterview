// Loaded in the editor for /services/ and its translations. All edits use the page's normal
// undo, preview, revisions and save controls. No request publishes on load.
(({ blocks, blockEditor, components, data, domReady, element }, page) => {
    const type = 'interviewshow/service-copy';
    const [namePrefix, pricePrefix] = page.prefixes;
    const el = element.createElement;
    blocks.registerBlockType(type, {
        apiVersion: 3,
        title: '页面文案与按钮',
        icon: 'editor-textcolor',
        category: 'design',
        supports: { multiple: false, html: false, inserter: false },
        attributes: { fields: { type: 'object', default: {} } },
        edit({ attributes, setAttributes }) {
            const fields = { ...page.copy, ...attributes.fields };
            return el('div', blockEditor.useBlockProps(),
                el(components.PanelBody, { title: '页面文案与按钮', initialOpen: false },
                    el('p', null, '每个二级标题对应一项服务。可在价格下新建一个段落，以“' + page.focusPrefix.trim() + '”开头，填写价格旁的简短说明。第一段正文是简介，后续内容是详情。页尾已有联系链接时，请直接修改该链接的文字。'),
                    ...Object.keys(page.copy).map(label => el(components.TextControl, {
                        key: label, label, value: fields[label],
                        onChange: value => setAttributes({ fields: { ...fields, [label]: value } }),
                        __next40pxDefaultSize: true, __nextHasNoMarginBottom: true
                    }))
                )
            );
        },
        save: () => null
    });

    const paragraph = text => {
        const node = document.createElement('div');
        node.textContent = text;
        return blocks.createBlock('core/paragraph', { content: node.innerHTML });
    };
    const isHeading = b => b.name === 'core/heading' && b.attributes.level === 2;
    const isParagraph = b => b.name === 'core/paragraph';

    domReady(() => {
        const editor = data.select('core/editor');
        const tree = data.select('core/block-editor');
        const actions = data.dispatch('core/block-editor');
        const prepare = () => {
            if (Number(editor.getCurrentPostId()) !== page.id || !tree.getBlockCount()) return;
            if (editor.__unstableIsEditorReady && !editor.__unstableIsEditorReady()) return;
            unsubscribe();
            const original = tree.getBlocks();
            if (original.some(b => b.name === type) || !original.some(isHeading)) return;
            const headings = original.map((b, i) => isHeading(b) ? i : -1).filter(i => i >= 0);
            const paragraphs = original.filter(isParagraph);
            // Let the editor finish its current store notification before adding blocks.
            queueMicrotask(() => {
                for (const b of paragraphs) {
                    const html = String(b.attributes.content || '');
                    const content = html.replace(/href="([^"]+)"/g, (attr, url) =>
                        Object.hasOwn(page.links, url) ? 'href="' + page.links[url] + '"' : attr);
                    if (content !== html) actions.updateBlockAttributes(b.clientId, { content });
                }
                // Insert from the end to keep the original heading offsets valid.
                for (let i = headings.length - 1; i >= 0; i--) {
                    const item = page.defaults[i];
                    if (!item || headings.length !== page.defaults.length) continue;
                    const start = headings[i] + 1;
                    const section = original.slice(start, headings[i + 1]).filter(isParagraph)
                        .map(b => String(b.attributes.content).replace(/<[^>]*>/g, '').trim());
                    const lines = [];
                    if (!section.some(s => /^(简称|簡稱|Short name)\s*[:：]/i.test(s))) lines.push(namePrefix + item.name);
                    if (!section.some(s => /^(价格|價格|Price)\s*[:：]/i.test(s))) lines.push(pricePrefix + item.price);
                    for (const key of ['intro', 'body', 'terms']) {
                        if (item[key] && !section.includes(item[key])) lines.push(item[key]);
                    }
                    if (lines.length) actions.insertBlocks(lines.map(paragraph), start, '', false);
                }
                actions.insertBlocks([blocks.createBlock(type, { fields: page.copy, lock: { remove: true } })], tree.getBlockCount(), '', false);
            });
            data.dispatch('core/notices').createInfoNotice(
                '已在编辑器中补入服务文案。保留“' + namePrefix.trim() + '”和“' + pricePrefix.trim() + '”前缀，第一段是简介，后续内容是详情。文末可修改按钮和提示语。确认后请保存页面。',
                { id: 'show-services-intro' }
            );
        };
        const unsubscribe = data.subscribe(prepare);
        prepare();
    });
})(window.wp, showServicePage);
