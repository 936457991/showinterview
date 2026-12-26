(() => {
    // Progressive enhancement. Keep the editor's contact values selectable without JS.
    function enhanceContacts() {
        const list = document.querySelector('#post-main .entry-content > ul.wp-block-list');
        if (!list) return;

        for (const row of list.children) {
            const label = row.querySelector('strong');
            if (!label || row.querySelector('button')) continue;
            const name = label.textContent.trim().replace(/[:：]\s*$/, '').toLowerCase();
            if (!['wechat', '微信', 'email'].includes(name)) continue;
            const value = row.textContent.slice(row.textContent.indexOf(label.textContent) + label.textContent.length)
                .replace(/^[\s:：]+/, '').trim();
            if (!value) continue;

            // The unproxied editor markup contains plain text after the email label.
            if (name === 'email') {
                // Cloudflare may restore the address as a separate adjacent text node.
                row.normalize();
                const text = label.nextSibling;
                if (text?.nodeType === Node.TEXT_NODE && !row.querySelector('a')
                    && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) && text.textContent.includes(value)) {
                    const link = document.createElement('a');
                    link.href = 'mailto:' + value;
                    link.textContent = value;
                    text.replaceWith(text.textContent.slice(0, text.textContent.indexOf(value)), link);
                }
                continue;
            }

            if (!/^[a-zA-Z0-9_-]{4,32}$/.test(value) || !navigator.clipboard?.writeText) continue;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'is-copy-wechat';
            button.setAttribute('aria-live', 'polite');
            button.textContent = '复制微信号';
            let reset;
            button.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(value);
                    button.textContent = '已复制';
                } catch {
                    button.textContent = '请手动复制';
                }
                clearTimeout(reset);
                reset = setTimeout(() => { button.textContent = '复制微信号'; }, 2500);
            });
            row.append(button);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', enhanceContacts, { once: true });
    } else {
        enhanceContacts();
    }
})();
