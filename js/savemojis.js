/*
 * SavEmojis Color page: every emoji of the font, by Unicode group, drawn as the SVG pictures of the site.
 * Data: /emojis/data/unicode.json ({emoji: [official name, emoji version, group, subgroup, code points]}).
 * The groups are drawn when they come near the screen; the search filters by name, code point or the emoji itself;
 * a click opens the emoji with its data, copy and the SVG to download.
 */
(() => {
    const gallery = document.querySelector('[data-font-gallery]');
    if (!gallery) return;
    const S = JSON.parse(document.getElementById('ea-data')?.textContent || '{}');
    const field = document.querySelector('[data-font-search]');
    const size = document.querySelector('[data-font-size]');
    const counter = document.querySelector('[data-font-count]');
    const dialog = document.querySelector('[data-font-dialog]');
    const detail = document.querySelector('[data-font-detail]');
    // the file names have no leading zeros: "00A9 FE0F" is a9.svg, "0030 FE0F 20E3" is 30-20e3.svg
    const file = (cps) => cps.split(' ').map((c) => parseInt(c, 16).toString(16)).filter((c) => c !== 'fe0f').join('-');
    const Q = S.svgQuery || ''; // "?v=1.3", so a new version of the set is not hidden by the cache
    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
    let items = [];

    const cell = (it) => `<button type="button" class="font-cell" data-i="${it.i}" title="${esc(it.name)}">`
        + `<img src="/emojis/svg/${file(it.cps)}.svg${Q}" alt="${esc(it.emoji)}" loading="lazy" decoding="async" width="44" height="44"></button>`;

    function render(list) {
        const groups = new Map();
        for (const it of list) {
            if (!groups.has(it.group)) groups.set(it.group, []);
            groups.get(it.group).push(it);
        }
        gallery.replaceChildren();
        const observer = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                const box = entry.target;
                box.innerHTML = box._items.map(cell).join('');
                box.style.minHeight = '';
                observer.unobserve(box);
            }
        }, {rootMargin: '800px 0px'});
        for (const [group, its] of groups) {
            const section = document.createElement('section');
            section.className = 'font-group';
            section.innerHTML = `<h3>${esc(group)} <small>${its.length}</small></h3>`;
            const box = document.createElement('div');
            box.className = 'sem-grid';
            box._items = its;
            // room for the cells before they are drawn, so the page does not jump
            box.style.minHeight = `${Math.ceil(its.length / 12) * 3.2}rem`;
            section.append(box);
            gallery.append(section);
            observer.observe(box);
        }
        if (!list.length) gallery.innerHTML = `<p class="font-none">${esc(S.fontNone || 'No emojis found')}</p>`;
        counter.textContent = (S.fontCount || '{count} emojis').replace('{count}', list.length.toLocaleString('en'));
    }

    function filter() {
        const q = (field?.value || '').trim().toLowerCase();
        if (!q) return render(items);
        const hex = q.replace(/^u\+/, '');
        render(items.filter((it) => it.name.includes(q) || it.emoji === q || it.cps.toLowerCase().split(' ').includes(hex)
            || it.sub.includes(q)));
    }

    function open(it) {
        const name = file(it.cps);
        const codes = it.cps.split(' ').map((c) => 'U+' + c).join(' ');
        detail.innerHTML = `<img src="/emojis/svg/${name}.svg${Q}" alt="${esc(it.emoji)}" width="160" height="160">
            <h3>${esc(it.name.replace(/^./, (c) => c.toUpperCase()))}</h3>
            <p class="font-detail-meta"><code>${esc(codes)}</code> · ${esc(it.group)} › ${esc(it.sub.replace(/-/g, ' '))} · ${esc((S.fontSince || 'Emoji {version}').replace('{version}', it.version))}</p>
            <p class="button-row">
                <sav-button size="sm" icon="copy" data-font-copy>${esc(it.emoji)}</sav-button>
                <sav-button size="sm" appearance="outline" variant="neutral" icon="download" href="/emojis/svg/${name}.svg${Q}" download="${name}.svg">${esc(S.fontSvg || 'SVG')}</sav-button>
            </p>`;
        detail.querySelector('[data-font-copy]').addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(it.emoji); } catch (e) { /* the browser said no */ }
            window.Sav?.toast?.(S.fontCopied || 'Copied', {variant: 'success'});
        });
        dialog.setAttribute('label', it.name);
        dialog.show?.();
    }

    gallery.addEventListener('click', (event) => {
        const button = event.target.closest('.font-cell');
        if (button) open(items[Number(button.dataset.i)]);
    });
    size?.addEventListener('input', () => gallery.style.setProperty('--cell', size.value + 'px'));
    let timer;
    field?.addEventListener('sav-input', () => { clearTimeout(timer); timer = setTimeout(filter, 120); });
    field?.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(filter, 120); });

    fetch('/emojis/data/unicode.json', {credentials: 'omit'})
        .then((r) => r.json())
        .then((data) => {
            items = Object.entries(data).map(([emoji, [name, version, group, sub, cps]], i) => ({i, emoji, name: name.toLowerCase(), version, group, sub, cps}));
            filter();
        })
        .catch(() => { gallery.innerHTML = `<p class="font-none">${esc(S.fontNone || '')}</p>`; });
})();
