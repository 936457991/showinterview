(() => {
	const labels = window.interviewShowCode;
	if (!labels) return;
	// Run after the theme's highlighting pass so Prism keeps its own IDs and line numbers.
	function enhance(pre, index) {
		if (pre.closest('.article-code') || pre.matches('.wp-block-verse, .wp-block-preformatted')) return;
		const code = pre.querySelector('code') || pre;
		if (code.matches('.katex, .latex, .flowchart, .math')) return;
		const original = code.cloneNode(true);
		original.querySelectorAll('.line-numbers-rows, .line-highlight').forEach(el => el.remove());
		const text = original.textContent;
		if (!text.trim()) return;
		const lines = text.trimEnd().split(/\r\n?|\n/).length;
		const foldable = lines > 12 && !pre.closest('details');
		const language = /\blang(?:uage)?-([\w+#-]+)/i.exec(code.className + ' ' + pre.className)?.[1];
		const box = document.createElement('div');
		box.className = 'article-code';
		const toolbar = pre.previousElementSibling;
		if (toolbar?.matches('.pk-code-tools')) toolbar.remove();
		pre.before(box);
		const bar = document.createElement('div');
		bar.className = 'article-code-bar';
		const label = document.createElement('span');
		label.textContent = (language && !/^(?:default|none|plain|plaintext)$/.test(language)
			? language.toUpperCase() : labels.code) + ' · ' + labels.lines.replace('%d', lines);
		const copy = document.createElement('button');
		copy.type = 'button';
		copy.textContent = labels.copy;
		copy.setAttribute('aria-live', 'polite');
		bar.append(label, copy);
		box.append(bar, pre);
		if (!pre.id) pre.id = 'article-code-' + index;
		pre.tabIndex = 0;

		function expand(open) {
			pre.classList.toggle('interviewshow-folded', !open);
			toggle.setAttribute('aria-expanded', String(open));
			toggle.textContent = open ? labels.collapse : labels.expand.replace('%d', lines);
		}
		const toggle = document.createElement('button');
		if (foldable) {
			toggle.type = 'button';
			toggle.className = 'interviewshow-toggle';
			toggle.setAttribute('aria-controls', pre.id);
			toggle.addEventListener('click', () => {
				const open = toggle.getAttribute('aria-expanded') === 'false';
				expand(open);
				if (!open && box.getBoundingClientRect().top < 0) box.scrollIntoView();
			});
			box.append(toggle);
			expand(false);
		}

		let timer;
		copy.addEventListener('click', async () => {
			clearTimeout(timer);
			try {
				await navigator.clipboard.writeText(text);
				copy.textContent = labels.copied;
			} catch {
				if (foldable) expand(true);
				const range = document.createRange();
				range.selectNodeContents(code);
				const selection = window.getSelection();
				selection.removeAllRanges();
				selection.addRange(range);
				copy.textContent = labels.manual;
			}
			timer = setTimeout(() => { copy.textContent = labels.copy; }, 3000);
		});
	}

	function init() {
		document.querySelectorAll('#post-main .content-main pre').forEach(enhance);
	}
	if (window.jQuery) window.jQuery(init);
	else if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
	else init();
})();
