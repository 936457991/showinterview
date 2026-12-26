(() => {
	function init() {
		document.querySelectorAll('#post-main .content-main pre').forEach(pre => {
			if (pre.closest('details') || pre.matches('.wp-block-verse, .wp-block-preformatted')) return;
			if (pre.nextElementSibling?.classList.contains('interviewshow-toggle')) return;
			const lines = pre.textContent.trimEnd().split(/\r\n?|\n/).length;
			if (lines <= 12) return;

			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'interviewshow-toggle';
			// The theme assigns IDs to highlighted code blocks and uses them for copying.
			if (pre.id) button.setAttribute('aria-controls', pre.id);

			function setExpanded(expanded) {
				pre.classList.toggle('interviewshow-folded', !expanded);
				button.setAttribute('aria-expanded', String(expanded));
				button.textContent = expanded ? '收起代码' : '展开代码（共 ' + lines + ' 行）';
			}

			button.addEventListener('click', () => {
				const expand = button.getAttribute('aria-expanded') === 'false';
				setExpanded(expand);
				if (!expand && pre.getBoundingClientRect().top < 0) pre.scrollIntoView({ block: 'start' });
			});
			pre.after(button);
			setExpanded(false);
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
	else init();
})();
