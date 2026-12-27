(() => {
	const labels = window.interviewShowCode;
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

	// Preserve one native table and its links at every width. Never guess the
	// column labels of merged cells, nested tables or rows without headers.
	function prepareTable(table) {
		const [head, ...rows] = table.rows;
		if (!head || head.cells.length < 4 || !rows.length || table.querySelector('table, tfoot')) return;
		const headers = [...head.cells];
		if (headers.some(cell => cell.tagName !== 'TH' || !cell.textContent.trim() || cell.colSpan !== 1 || cell.rowSpan !== 1)) return;
		if (rows.some(row => row.cells.length !== headers.length || [...row.cells].some(cell =>
			cell.tagName !== 'TD' || cell.colSpan !== 1 || cell.rowSpan !== 1))) return;

		table.classList.add('article-wide-table');
		table.setAttribute('role', 'table');
		for (const section of table.children) {
			if (section.matches('thead, tbody')) section.setAttribute('role', 'rowgroup');
		}
		head.classList.add('article-column-labels');
		head.setAttribute('role', 'row');
		for (const header of headers) {
			header.scope = 'col';
			header.setAttribute('role', 'columnheader');
		}
		for (const row of rows) {
			row.setAttribute('role', 'row');
			[...row.cells].forEach((cell, index) => {
				const label = document.createElement('span');
				label.className = 'article-cell-label';
				label.setAttribute('aria-hidden', 'true');
				label.textContent = headers[index].textContent.trim();
				cell.setAttribute('role', 'cell');
				const value = document.createElement('div');
				value.append(...cell.childNodes);
				cell.append(label, value);
			});
		}
	}

	function groupOutline(outline, list) {
		const items = [...list.children];
		const lang = document.documentElement.lang;
		const [back, group, count] = /^en/i.test(lang) ? ['Contents', 'Subsections of ', '%d sections']
			: /^zh-(TW|HK|Hant)/i.test(lang) ? ['返回目錄', '子章節・', '%d 節'] : ['返回目录', '子章节・', '%d 节'];
		outline.querySelector('.outline-count').textContent = count.replace('%d', items.length);
		if (items.length < 20) return;
		const major = items.some(item => item.matches('.toc-h1,.toc-h2')) ? '.toc-h1,.toc-h2' : '.toc-h3';
		const parents = items.filter(item => item.matches(major));
		// The theme moves this same list between the sidebar and mobile outline.
		// Keep the original anchors so their IDs and scroll highlighting survive.
		parents.forEach((parent, index) => {
			const link = parent.querySelector('a');
			if (index > 0) {
				const button = document.createElement('button');
				button.type = 'button';
				button.className = 'outline-return';
				button.textContent = '↑ ' + back;
				button.addEventListener('click', () => {
					outline.open = true;
					outline.querySelector('summary').focus({preventScroll: true});
					outline.scrollIntoView({block: 'start', behavior: 'instant'});
				});
				document.getElementById(decodeURIComponent(link.hash.slice(1)))?.before(button);
			}
			if (!parent.nextElementSibling || parent.nextElementSibling.matches(major)) return;
			const sub = document.createElement('ul');
			sub.id = 'article-subsections-' + index;
			while (parent.nextElementSibling && !parent.nextElementSibling.matches(major)) {
				sub.append(parent.nextElementSibling);
			}
			const toggle = document.createElement('button');
			toggle.className = 'outline-toggle';
			toggle.type = 'button';
			toggle.setAttribute('aria-label', group + link.textContent);
			toggle.setAttribute('aria-expanded', 'false');
			toggle.setAttribute('aria-controls', sub.id);
			toggle.addEventListener('click', () => {
				toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true'));
			});
			parent.classList.add('outline-group');
			parent.append(toggle, sub);
		});
	}

	function init() {
		if (labels) document.querySelectorAll('#post-main .content-main pre').forEach(enhance);
		document.querySelectorAll('#post-main .wp-block-table > table').forEach(prepareTable);
		const outline = document.querySelector('#post-main .article-outline');
		if (!outline) return;
		// The footer builds the list on DOMContentLoaded, sometimes after this script.
		const setup = () => {
			const list = document.querySelector('#post-toc-content > ul, .article-outline nav > ul');
			if (list) groupOutline(outline, list);
		};
		if (outline.hidden) {
			const observer = new MutationObserver(() => {
				observer.disconnect();
				setup();
			});
			observer.observe(outline, {attributes: true, attributeFilter: ['hidden']});
		} else setup();
	}
	if (window.jQuery) window.jQuery(init);
	else if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
	else init();
})();
