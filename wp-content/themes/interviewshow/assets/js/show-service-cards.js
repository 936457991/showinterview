// Run before the cards are parsed so the first paint already has collapsed rows.
(() => {
    const grid = document.currentScript?.closest('.acards');
    if (!grid) return;

    const setOpen = (button, open) => {
        button.setAttribute('aria-expanded', String(open));
        document.getElementById(button.getAttribute('aria-controls')).classList.toggle('is-open', open);
    };
    const expanded = () => grid.querySelectorAll('.svcToggle[aria-expanded="true"]');
    const row = button => button.closest('.abox').offsetTop;

    grid.addEventListener('click', event => {
        const button = event.target.closest('.svcToggle');
        if (!button) return;
        const open = button.getAttribute('aria-expanded') !== 'true';
        if (open) {
            for (const other of expanded()) {
                if (row(other) === row(button)) setOpen(other, false);
            }
        }
        setOpen(button, open);
    });

    // Independent rows can merge when the screen gets wider.
    const reconcile = () => {
        const seen = new Set();
        for (const button of expanded()) {
            const top = row(button);
            if (seen.has(top)) setOpen(button, false);
            else seen.add(top);
        }
    };
    if ('ResizeObserver' in window) new ResizeObserver(reconcile).observe(grid);
    else window.addEventListener('resize', reconcile);
    grid.classList.add('interactive');
})();
