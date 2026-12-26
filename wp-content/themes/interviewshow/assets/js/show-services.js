(() => {
    const page = document.querySelector('.show-services');
    if (!page) return;

    const toggle = page.querySelector('.toggleAll');
    const details = [...page.querySelectorAll('details.svcMore')];
    const grid = page.querySelector('.acards');
    if (grid && window.ResizeObserver) {
        const cards = [...grid.children];
        // Keep every disclosure in its original article for reading and tab order.
        // A partial selection fills the space below its row. Full rows stay inline.
        const layout = () => {
            const rows = new Map();
            const allOpen = details.every(item => item.open);
            for (const card of cards) {
                const top = card.offsetTop;
                if (!rows.has(top)) rows.set(top, []);
                rows.get(top).push(card);
            }
            for (const row of rows.values()) {
                const offers = row.filter(card => card.matches('article'));
                const open = offers.filter(card => card.querySelector('.svcMore[open]'));
                const panels = !allOpen && row.length > 1 && (open.length === 1 || open.length < offers.length)
                    ? open : [];
                for (const card of offers) {
                    card.classList.toggle('has-panel', panels.includes(card));
                    card.classList.toggle('paired', panels.length === 2 && panels.includes(card));
                }
                for (const tag of ['h2', 'p']) {
                    const cells = offers.map(card => card.querySelector(':scope > ' + tag));
                    const heights = cells.map(cell => cell.getBoundingClientRect().height);
                    const tallest = Math.max(...heights);
                    cells.forEach((cell, i) => cell.style.setProperty('--row-space', (tallest - heights[i]) + 'px'));
                }
                let height = 0;
                for (const card of panels) {
                    const panel = card.querySelector('.svcCopy');
                    const center = card.offsetLeft + card.offsetWidth / 2;
                    panel.style.setProperty('--pointer', (center - panel.offsetLeft) + 'px');
                    height = Math.max(height, panel.getBoundingClientRect().height);
                }
                for (const card of row) {
                    if (height) card.style.setProperty('--after-card', 'calc(' + height + 'px + var(--panel-gap))');
                    else card.style.removeProperty('--after-card');
                }
            }
        };
        const observer = new ResizeObserver(layout);
        grid.querySelectorAll('article > h2, article > p, .svcCopy').forEach(cell => observer.observe(cell));
        grid.addEventListener('toggle', event => {
            const item = event.target;
            if (!details.includes(item)) return;
            if (item.open && !details.every(other => other.open)) {
                const top = item.parentElement.offsetTop;
                for (const other of details) {
                    if (other !== item && other.open && other.parentElement.offsetTop === top) other.open = false;
                }
            }
            layout();
        }, true);
    }
    if (toggle && details.length) {
        const sync = () => {
            const allOpen = details.every(item => item.open);
            toggle.textContent = allOpen ? toggle.dataset.collapse : toggle.dataset.expand;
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
    page.querySelectorAll('[data-consult]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            dialog.querySelector('#svcSubject').textContent = link.dataset.consult ||
                selected().map(box => box.value).join('、');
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
})();
