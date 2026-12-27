(() => {
    const labels = window.interviewShowContact;
    // A single, stable live region for both the contact card and service dialog.
    function bindCopy(button, text) {
        const label = button.textContent;
        let timer, request = 0;
        function reset() {
            request++;
            clearTimeout(timer);
            delete button.dataset.copyState;
            button.textContent = label;
        }
        button.closest('dialog')?.addEventListener('close', reset);
        button.addEventListener('click', async () => {
            const current = ++request;
            clearTimeout(timer);
            try {
                await navigator.clipboard.writeText(text.textContent.trim());
                if (request !== current) return;
                button.dataset.copyState = 'done';
                button.textContent = '✓ ' + labels.copied;
            } catch {
                if (request !== current) return;
                window.getSelection()?.selectAllChildren(text);
                button.dataset.copyState = 'manual';
                button.textContent = labels.manual;
            }
            timer = setTimeout(reset, 2400);
        });
    }

    const copy = document.getElementById('svcCopy');
    const code = document.querySelector('#svcContact .svcWx span');
    if (copy && code) bindCopy(copy, code);

    const list = document.querySelector('#post-main .entry-content > ul.wp-block-list');
    if (!list || copy) return;
    const paths = {
        chat: 'M15 12a6 6 0 1 0-12 0c0 1.6.6 2.8 1.5 3.8L4 19l3-1.3c.6.2 1.2.3 2 .3M21.5 15.5a5.5 5.5 0 1 0-5.5 5.3q1.2 0 2.2-.5L21 21.5l-.4-3q.9-1.4.9-3Z',
        mail: 'M4 5h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm-1 1 9 7 9-7',
        site: 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM2 12h20M12 2c-6 5-6 15 0 20 6-5 6-15 0-20Z'
    };
    function decorate(row, kind, title) {
        row.dataset.method = kind;
        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('aria-hidden', 'true');
        const line = document.createElementNS(icon.namespaceURI, 'path');
        line.setAttribute('d', paths[kind]);
        icon.append(line);
        row.querySelector('strong').replaceChildren(icon, title);
    }

    for (const row of Array.from(list.children)) {
        const label = row.querySelector('strong');
        if (!label || row.querySelector('button')) continue;
        const name = label.textContent.replace(/[:：]\s*$/, '').trim().toLowerCase();
        const value = row.textContent.slice(row.textContent.indexOf(label.textContent) + label.textContent.length)
            .replace(/^[\s:：]+/, '').trim();
        if (['wechat', 'wechat id', '微信', '微信号', '微信帳號'].includes(name) && /^[a-zA-Z0-9_-]{4,32}$/.test(value) && !row.querySelector('a')) {
            const text = document.createElement('span');
            text.textContent = value;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('aria-live', 'polite');
            btn.className = 'is-copy-wechat';
            btn.textContent = labels.copy;
            bindCopy(btn, text);
            row.replaceChildren(label, text, btn);
            decorate(row, 'chat', labels.id);
            list.prepend(row);
        } else if (['email', '邮箱', '電子郵件'].includes(name)) {
            // Leave any protected email markup intact until the CDN restores it.
            if (row.querySelector('[data-cfemail]')) continue;
            let link = row.querySelector('a[href^="mailto:"]');
            if (!link && !row.querySelector('a') && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                link = document.createElement('a');
                link.href = 'mailto:' + value;
                link.textContent = value;
            }
            if (link && link.textContent.trim() === value) {
                row.replaceChildren(label, link);
                decorate(row, 'mail', labels.email);
            }
        } else if (['website', '官网', '官網', '网站', '網站'].includes(name) && row.querySelector('a')) {
            const link = row.querySelector('a');
            const home = /^https?:\/\/(www\.)?interviewshow\.com\/?$/i;
            const isDefault = home.test(link.href) && home.test(value);
            if (isDefault) {
                link.href = labels.pricingUrl;
                link.textContent = labels.pricing;
                link.removeAttribute('target');
                link.removeAttribute('title');
                row.replaceChildren(label, link);
            }
            decorate(row, 'site', isDefault ? labels.services : labels.website);
            list.append(row);
        }
    }
    // Only replace the original prompts. Custom Page instructions take precedence.
    const hint = list.nextElementSibling;
    if (hint?.matches('p') && !hint.children.length && [
        '为了保证我们尽快联系和评估您的需求，添加时请注明您的面试、笔试具体要求',
        '聯絡時請註明面試或筆試的具體要求，方便我們儘快評估需求並回覆你。',
        'When you contact us, include the requirements for your interview or assessment. That helps us understand what you need and respond promptly.'
    ].includes(hint.textContent.trim())) {
        hint.textContent = labels.contactHint;
        const chat = list.querySelector('[data-method="chat"]');
        if (chat) {
            hint.classList.add('contact-hint');
            chat.append(hint);
        }
    }
})();
