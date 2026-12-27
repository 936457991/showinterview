jQuery(function () {
	const list = document.getElementById('the-list');
	if (!list?.querySelector('.is-translations')) return;

	const groups = new Map();
	const translations = new Map();
	const languages = new Map();
	// Hidden rows still count for nth-child. Keep the source's original stripe.
	const striped = new Set(Array.from(list.querySelectorAll(':scope > tr:nth-child(odd)'), row => row.id));
	list.classList.add('is-grouped');
	for (const row of list.children) row.classList.toggle('is-striped', striped.has(row.id));

	function decorate(row) {
		const title = row.querySelector(':scope > .column-title');
		const heading = title?.querySelector('strong');
		if (!heading) return;
		row.classList.toggle('is-striped', striped.has(row.id));

		// A change of language can unlink translations and change page boundaries.
		const language = row.querySelector('[id^="lang_"]')?.textContent;
		if (language && languages.has(row.id) && languages.get(row.id) !== language) {
			window.location.reload();
			return;
		}
		if (language) languages.set(row.id, language);

		const details = groups.get(row.id);
		if (details) {
			const actions = title.querySelector(':scope > .row-actions');
			(actions || heading).after(details);
		}

		const translation = translations.get(row.id);
		if (!translation || heading.querySelector('.is-translation-language')) return;
		row.classList.add('is-translation');
		row.hidden = !translation.details.open;
		for (const cell of row.querySelectorAll(':scope > :not(.check-column, .column-title)')) {
			cell.setAttribute('aria-hidden', 'true');
		}
		const badge = document.createElement('span');
		badge.className = 'is-translation-language';
		badge.textContent = translation.label;
		heading.prepend(badge);
	}

	for (const table of list.querySelectorAll('.is-translations > table')) {
		const details = table.parentElement;
		const parent = details.closest('tr');
		const labels = JSON.parse(table.dataset.languages);
		const rows = Array.from(table.rows);
		const ids = rows.map(row => row.id);
		groups.set(parent.id, details);
		details.querySelector('summary').setAttribute('aria-controls', ids.join(' '));
		for (const row of rows) {
			if (striped.has(parent.id)) striped.add(row.id);
			translations.set(row.id, { details, label: labels[row.id.slice(5)] });
			decorate(row);
		}

		// Keep one tbody so Quick Edit, shift-click and bulk actions work as in core.
		parent.after(...rows);
		table.remove();
		decorate(parent);
		details.addEventListener('toggle', function () {
			for (const id of ids) {
				const row = document.getElementById(id);
				if (!row) continue;
				row.hidden = !details.open;
				// A collapsed translation must never be submitted by a bulk action.
				const input = row.querySelector('.check-column input[name="post[]"]');
				if (input && row.hidden) input.checked = false;
			}
			const allChecked = !list.querySelector('tr.iedit:not([hidden]) > .check-column input:enabled:not(:checked)');
			for (const control of list.closest('table').querySelectorAll('thead .check-column input, tfoot .check-column input')) {
				control.checked = allChecked;
			}
		});
		// Leave unsaved edits and the visible bulk selection intact.
		details.querySelector('summary').addEventListener('click', function (event) {
			if (list.querySelector('#bulk-edit') || ids.some(id => document.getElementById(id.replace('post-', 'edit-')))) {
				event.preventDefault();
			}
		});
	}

	// WordPress and Polylang replace entire rows after an AJAX save.
	new MutationObserver(function (changes) {
		for (const change of changes) {
			for (const row of change.addedNodes) {
				if (!row.id?.startsWith('post-')) continue;
				decorate(row);
			}
		}
	}).observe(list, { childList: true });
});
