(() => {
    const page = document.querySelector('.show-services');
    if (!page) return;

    const toggle = page.querySelector('.toggleAll');
    const details = [...page.querySelectorAll('details.svcMore')];
    if (toggle && details.length) {
        const sync = () => {
            const allOpen = details.every(item => item.open);
            toggle.textContent = allOpen ? '收起全部详情' : '展开全部详情';
            toggle.setAttribute('aria-expanded', String(allOpen));
        };
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const open = details.some(item => !item.open);
            details.forEach(item => { item.open = open; });
            sync();
        });
        details.forEach(item => item.addEventListener('toggle', sync));
        sync();
    }

    const boxes = [...page.querySelectorAll('.b-list input')];
    const selected = () => boxes.filter(box => box.checked);
    if (boxes.length) {
        const reset = page.querySelector('[data-reset]');
        const picked = page.querySelector('.b-picked');
        const render = () => {
            const checked = selected();
            page.querySelectorAll('[data-qty]').forEach(el => { el.textContent = checked.length; });
            reset.disabled = !checked.length;
            page.querySelector('.b-empty').hidden = !!checked.length;
            picked.hidden = !checked.length;
            picked.replaceChildren(...checked.map(box => {
                const li = document.createElement('li');
                const price = document.createElement('span');
                price.textContent = box.dataset.price;
                li.append(box.value, price);
                return li;
            }));
        };
        boxes.forEach(box => box.addEventListener('change', render));
        reset.addEventListener('click', () => {
            boxes.forEach(box => { box.checked = false; });
            render();
            // Reset becomes disabled. Keep focus beside the result, even on narrow screens.
            page.querySelector('#b-note-title').focus();
        });
        window.addEventListener('pageshow', render);
        render();
    }

    const dialog = page.querySelector('#svcContact');
    if (!dialog?.showModal) return; // The links still lead to the contact page.
    const tip = dialog.querySelector('#svcTip');
    page.querySelectorAll('[data-consult]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            dialog.querySelector('#svcSubject').textContent = link.dataset.consult ||
                selected().map(box => box.value).join('、');
            if (tip) tip.textContent = '';
            dialog.showModal();
        });
    });
    dialog.querySelector('.svcX').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });
    dialog.querySelector('#svcCopy')?.addEventListener('click', async () => {
        const text = dialog.querySelector('.svcWx span');
        try {
            await navigator.clipboard.writeText(text.textContent);
            tip.textContent = '已复制微信号';
        } catch {
            window.getSelection()?.selectAllChildren(text);
            tip.textContent = '请手动复制选中的微信号';
        }
    });
})();
