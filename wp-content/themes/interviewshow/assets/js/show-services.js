(() => {
    const page = document.querySelector('.show-services');
    if (!page) return;

    const toggle = page.querySelector('.toggleAll');
    const buttons = [...page.querySelectorAll('.svcToggle')];
    if (toggle && buttons.length) {
        const grid = page.querySelector('.acards');
        const expanded = button => button.getAttribute('aria-expanded') === 'true';
        const update = (button, open) => {
            document.getElementById(button.getAttribute('aria-controls')).hidden = !open;
            button.setAttribute('aria-expanded', String(open));
        };
        const sync = () => {
            const count = buttons.filter(expanded).length;
            const open = count === buttons.length;
            grid.classList.toggle('single-open', count === 1);
            toggle.textContent = open ? toggle.dataset.collapse : toggle.dataset.expand;
            toggle.setAttribute('aria-expanded', String(open));
        };
        for (const button of buttons) {
            update(button, false);
            button.hidden = false;
            button.addEventListener('click', () => {
                update(button, !expanded(button));
                sync();
            });
        }
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const open = !buttons.every(expanded);
            buttons.forEach(button => update(button, open));
            sync();
        });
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
