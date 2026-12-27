(() => {
    const page = document.querySelector('.show-services');
    if (!page) return;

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
