(() => {
    const page = document.querySelector('.show-feedback');
    const dialog = page?.querySelector('dialog');
    if (!dialog?.showModal) return;

    const story = dialog.querySelector('.feedback-story');
    const head = dialog.querySelector('.feedback-head');
    const title = dialog.querySelector('#feedback-title span');
    const subtitle = dialog.querySelector('#feedback-title small');
    const controls = dialog.querySelector('.feedback-controls');
    const status = controls.querySelector('[role="status"]');
    let slides = [];
    let index = 0;

    function showSlide(step) {
        if (!slides.length) return;
        index = (index + step + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            slide.hidden = i !== index;
            const image = slide.querySelector('img');
            image.setAttribute('aria-pressed', 'false');
            if (!slide.hidden) {
                image.fetchPriority = 'high';
                image.loading = 'eager';
            }
        });
        story.scrollTo(0, 0);
        status.textContent = (index + 1) + ' / ' + slides.length;
    }

    controls.querySelectorAll('button').forEach(button => {
        button.addEventListener('click', () => showSlide(Number(button.dataset.step)));
    });
    dialog.addEventListener('keydown', event => {
        if (slides.length < 2) return;
        if (event.key === 'ArrowLeft') showSlide(-1);
        if (event.key === 'ArrowRight') showSlide(1);
    });

    page.querySelectorAll('.feedback-card details > summary').forEach(summary => {
        const card = summary.closest('.feedback-card');
        const company = card.querySelector('.feedback-company');
        const name = company?.querySelector('h2,h3')?.textContent.trim() || '';
        const label = summary.textContent.trim();
        summary.setAttribute('aria-label', [name, label].filter(Boolean).join(' · '));
        summary.setAttribute('aria-haspopup', 'dialog');
        summary.addEventListener('click', event => {
            event.preventDefault();
            const logo = company?.querySelector('img');
            if (logo) {
                const brand = new Image();
                brand.className = 'feedback-brand';
                brand.alt = '';
                brand.src = logo.currentSrc || logo.src;
                head.prepend(brand);
            }
            title.textContent = name;
            subtitle.textContent = [company?.querySelector('p')?.textContent.trim(), label].filter(Boolean).join(' · ');
            // The original details stay intact for readers without JavaScript.
            const copy = summary.parentElement.cloneNode(true);
            copy.querySelector('summary').remove();
            story.replaceChildren(...copy.childNodes);
            slides = [...story.querySelectorAll('figure.wp-block-image')].filter(figure => figure.querySelector('img'));
            controls.hidden = slides.length < 2;
            if (slides.length) story.querySelector('.feedback-placeholder')?.remove();
            slides.forEach(slide => {
                const image = slide.querySelector('img');
                if (image.parentElement.matches('a')) image.parentElement.replaceWith(image);
                image.tabIndex = 0;
                image.setAttribute('role', 'button');
                image.setAttribute('aria-label', [story.dataset.zoom, image.alt].filter(Boolean).join(' '));
                image.onclick = () => {
                    image.setAttribute('aria-pressed', String(image.getAttribute('aria-pressed') !== 'true'));
                    story.scrollTo(0, image.offsetTop - story.offsetTop);
                };
                image.onkeydown = e => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        image.click();
                    }
                };
            });
            index = 0;
            showSlide(0);
            dialog.showModal();
        });
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const box = dialog.getBoundingClientRect();
        if (event.clientX < box.left || event.clientX > box.right ||
            event.clientY < box.top || event.clientY > box.bottom) dialog.close();
    });
    dialog.addEventListener('close', () => {
        head.querySelector('.feedback-brand')?.remove();
        slides = [];
        story.replaceChildren();
    });
})();
