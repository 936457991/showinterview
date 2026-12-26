(() => {
    const head = document.querySelector('.show-blog-head');
    const posts = document.querySelector('#posts.show-blog');
    const picker = document.querySelector('.edition-picker');
    const field = head?.querySelector('.show-search input[name="s"]');
    if (!field || !posts || !picker) return;
    const data = JSON.parse(document.querySelector('#case-index').textContent);
    const element = (tag, name, text) => {
        const el = document.createElement(tag);
        if (name) el.className = name;
        if (text) el.textContent = text;
        return el;
    };
    const shell = element('div', 'case-layout');
    const rail = element('aside', 'case-rail');
    const result = element('div', 'case-matches');
    result.setAttribute('aria-live', 'polite');
    const filters = element('div','case-companies');
    const select = element('select','case-select');
    select.setAttribute('aria-label','按公司浏览');
    const count = element('span','case-count', data.length + ' 篇');
    const links = [...document.querySelectorAll('.show-blog-categories a, #posts .pagination a[href]:not([href="#"]), #posts .info-footer a')];
    let selected = '';
    let started = false;

    // Count actual titles in this archive, keeping multi-word company names together.
    const groups = new Map();
    for (const [title] of data) {
        const match = title.match(/^(Capital One|Goldman Sachs|Two Sigma|Jane Street|Akuna Capital|Scale AI|Pure Storage|[A-Za-z][A-Za-z0-9.&-]+)(?=[^a-zA-Z0-9]|$)/i);
        if (!match) continue;
        const company = match[1];
        groups.set(company, (groups.get(company) || 0) + 1);
    }
    const companies = [['',data.length], ...[...groups].sort((a,b)=>b[1]-a[1]||a[0].localeCompare(b[0])).slice(0,9)];
    function renderResults() {
        const keyword = field.value.trim().toLowerCase();
        const rows = data.filter(([title]) => {
            const lower = title.toLowerCase();
            return selected ? title.startsWith(selected) && !/[a-z0-9]/i.test(title.charAt(selected.length)) : lower.includes(keyword);
        });
        const filtering = !!(selected || keyword);
        select.value = selected;
        filters.querySelectorAll('button').forEach(btn=>btn.setAttribute('aria-pressed', String(btn.value===selected && !keyword)));
        posts.hidden = filtering;
        result.hidden = !filtering;
        result.replaceChildren();
        count.textContent = rows.length + ' 篇';
        if (!filtering) return;
        if (!rows.length) {
            result.append(element('p', 'case-none', '没有匹配的面经，换个公司或岗位试试。'));
            return;
        }
        for (const [title, href, date] of rows) {
            const link = element('a','case-hit');
            link.href = href;
            const meta = element('span', 'case-hit-meta', date);
            link.append(meta, element('strong', '', title));
            result.append(link);
        }
    }
    function choose(company) {
        selected = company;
        field.value = '';
        renderResults();
    }
    function start() {
        head.querySelector('.show-blog-title').after(count);
        posts.before(shell);
        rail.setAttribute('aria-label','按公司浏览');
        rail.append(element('strong','','按公司浏览'), filters, select);
        shell.append(rail,posts,result);
        for (const [key,num] of companies) {
            const title = key || '全部公司';
            const btn = element('button', '', title);
            btn.type = 'button';
            btn.value = key;
            btn.append(element('span', '', String(num)));
            btn.addEventListener('click',()=>choose(key));
            filters.append(btn);
            select.add(new Option(title+' · '+num,key));
        }
        select.addEventListener('change',()=>choose(select.value));
        // Only B and C filter the local preview. The shared form still submits
        // to WordPress on Enter or a click of its search button in all editions.
        field.addEventListener('input', () => {
            const mode = document.documentElement.dataset.edition;
            if (mode !== 'b' && mode !== 'c') return;
            selected = '';
            renderResults();
        });
        const first = posts.querySelector('.post-item .info-title .a-link');
        if (first) {
            const read = element('a','case-read','阅读案例');
            read.href = first.href;
            first.closest('.post-info').append(read);
        }
        started = true;
    }
    function update() {
        const mode = location.hash.slice(1).toLowerCase();
        const valid = ['a','b','c','original'].includes(mode);
        picker.hidden = !valid;
        if (!started && !valid) return;
        if (!started) start();
        for (const link of picker.querySelectorAll('a')) {
            if (link.hash === '#'+mode) link.setAttribute('aria-current','page');
            else link.removeAttribute('aria-current');
        }
        for (const link of links) link.hash = valid ? mode : '';
        if (valid) document.documentElement.dataset.edition = mode;
        else delete document.documentElement.dataset.edition;
        choose('');
    }
    window.addEventListener('hashchange',update);
    update();
})();
