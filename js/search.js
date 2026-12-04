/*
 * The search box of the header, on every page: the emojis of the add-on (js/emoji-engine.js, the same search as the
 * add-on, with :colours: and :genders:) and the pages of the site (/api/search/: main pages, frequent questions, guides,
 * release notes, news, emoji events). Opened by the button of the header, Ctrl K / ⌘K or "/".
 * Nothing is downloaded until it is opened the first time.
 */
(() => {
    'use strict';

    const dialog = document.querySelector('[data-search]');
    const input = dialog?.querySelector('[data-search-input]');
    const results = dialog?.querySelector('[data-search-results]');
    if (!dialog || !input || !results) return;
    let D = {};
    try { D = JSON.parse(document.getElementById('ea-data')?.textContent || '{}'); } catch (e) { /* no data */ }
    const S = D.search || {};

    const EMOJIS_SHOWN = 24;
    const PAGES_SHOWN = 8;
    const isMac = /mac|iphone|ipad/i.test(navigator.userAgentData?.platform || navigator.platform || '');
    if (isMac && S.shortcutMac) document.querySelectorAll('[data-search-key]').forEach((key) => { key.textContent = S.shortcutMac; });

    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
    // lower case and without accents, so "cafe" finds "café"
    const fold = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');

    let pages = null;       // [{t, u, k, d, x, ft, fd, fx}] once loaded
    let loading = null;
    let timer = null;

    function load() {
        if (loading) return loading;
        const engine = window.EA?.emoji;
        const emojis = engine && S.emojiData ? engine.load(S.emojiData).catch(() => null) : Promise.resolve(null);
        const index = fetch(S.index || '/api/search/', {credentials: 'same-origin'})
            .then((response) => (response.ok ? response.json() : {pages: []}))
            .then((data) => {
                pages = (data.pages || []).map((page) => ({...page, ft: fold(page.t), fd: fold(page.d), fx: fold(page.x)}));
            })
            .catch(() => { pages = []; });
        loading = Promise.all([emojis, index]);
        return loading;
    }

    function open() {
        dialog.show?.();
        load().then(() => run());
    }

    /* ---------- the pages: every word must be there; the title counts most ---------- */

    function findPages(query) {
        if (!pages) return [];
        const q = fold(query).trim();
        const words = q.split(/[\s,]+/).filter((word) => word.length >= 2 && !/^:.*:$/.test(word));
        if (!words.length) return [];
        const found = [];
        pages.forEach((page, order) => {
            let score = 0;
            for (const word of words) {
                if (page.ft.includes(word)) score += page.ft.split(/[^\p{L}\p{N}]+/u).some((w) => w.startsWith(word)) ? 30 : 20;
                else if (page.fd.includes(word)) score += 10;
                else if (page.fx.includes(word)) score += 4;
                else return;     // a word that is nowhere: not this page
            }
            if (page.ft.startsWith(q)) score += 40;
            else if (page.ft.includes(q)) score += 20;
            if (page.k === 'page') score += 6;
            else if (page.k === 'faq' || page.k === 'guide') score += 4;
            found.push({page, score, order});
        });
        return found.sort((a, b) => b.score - a.score || a.order - b.order).map((item) => item.page);
    }

    /* ---------- drawing ---------- */

    function run() {
        const query = String(input.value || '').trim();
        results.replaceChildren();
        if (query.length < 2) {
            results.innerHTML = `<p class="search-hint">${esc(S.hint || '')}</p>`;
            return;
        }
        const engine = window.EA?.emoji;
        const emojis = (engine?.data ? engine.search(query) : null) || [];
        const found = findPages(query);

        if (emojis.length) {
            const group = document.createElement('section');
            group.className = 'search-group';
            group.innerHTML = `<h3>${esc(S.emojis || 'Emojis')} <small>${emojis.length.toLocaleString()}</small></h3>`;
            const grid = document.createElement('div');
            grid.className = 'search-emojis';
            emojis.slice(0, EMOJIS_SHOWN).forEach(({entry}) => {
                const emoji = engine.render(entry);
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'search-emoji';
                button.title = entry.name;
                button.setAttribute('aria-label', entry.name);
                button.dataset.emoji = emoji;
                button.append(engine.img(emoji, '', false));
                grid.append(button);
            });
            group.append(grid);
            const all = document.createElement('a');
            all.className = 'search-all';
            all.href = '/emojis/?q=' + encodeURIComponent(query);
            all.textContent = (emojis.length === 1 ? S.allEmojisOne || '' : S.allEmojis || '')
                .replace('{count}', emojis.length.toLocaleString()).replace('{query}', query);
            group.append(all);
            results.append(group);
        }

        if (found.length) {
            const group = document.createElement('section');
            group.className = 'search-group';
            group.innerHTML = `<h3>${esc(S.pages || '')}</h3>`;
            const list = document.createElement('ul');
            list.className = 'search-pages';
            found.slice(0, PAGES_SHOWN).forEach((page) => {
                const item = document.createElement('li');
                item.innerHTML = `<a class="search-page" href="${esc(page.u)}"><span class="search-kind">${esc((S.kinds || {})[page.k] || '')}</span>`
                    + `<strong>${esc(page.t)}</strong>${page.d ? `<span class="search-desc">${esc(page.d)}</span>` : ''}</a>`;
                list.append(item);
            });
            group.append(list);
            results.append(group);
        }

        if (!emojis.length && !found.length) {
            results.innerHTML = `<p class="search-hint">${esc((S.none || '').replace('{query}', query))}</p>`;
        }
    }

    /* ---------- events ---------- */

    document.querySelectorAll('[data-search-open]').forEach((button) => button.addEventListener('click', open));

    document.addEventListener('keydown', (event) => {
        const typing = event.target.closest?.('input, textarea, select, [contenteditable], sav-input, sav-textarea');
        if ((event.key === 'k' || event.key === 'K') && (event.metaKey || event.ctrlKey) && !event.altKey) {
            event.preventDefault();
            open();
        } else if (event.key === '/' && !typing && !event.metaKey && !event.ctrlKey && !event.altKey) {
            event.preventDefault();
            open();
        }
    });

    dialog.addEventListener('sav-after-show', () => input.focus?.());
    // closed: the next search starts empty
    dialog.addEventListener('sav-after-hide', () => {
        input.value = '';
        run();
    });

    const changed = () => { clearTimeout(timer); timer = setTimeout(() => (loading ? loading.then(run) : run()), 90); };
    input.addEventListener('input', changed);
    input.addEventListener('sav-clear', changed);

    // Enter: the first page found, otherwise every emoji found on the Emojis page
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            const first = results.querySelector('.search-page') || results.querySelector('.search-all');
            if (first) {
                event.preventDefault();
                first.click();
            }
        } else if (event.key === 'ArrowDown') {
            const first = results.querySelector('a, button');
            if (first) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // arrows move between the results; up from the first one goes back to the field
    results.addEventListener('keydown', (event) => {
        if (!['ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        const items = Array.from(results.querySelectorAll('a, button'));
        const at = items.indexOf(document.activeElement);
        if (at < 0) return;
        const inGrid = document.activeElement.classList.contains('search-emoji');
        if (inGrid && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            event.preventDefault();
            items[Math.max(0, Math.min(items.length - 1, at + (event.key === 'ArrowRight' ? 1 : -1)))].focus();
            return;
        }
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') return;
        event.preventDefault();
        const next = at + (event.key === 'ArrowDown' ? 1 : -1);
        if (next < 0) input.focus?.();
        else if (next < items.length) items[next].focus();
    });

    results.addEventListener('click', async (event) => {
        const button = event.target.closest('.search-emoji');
        if (button) {
            const emoji = button.dataset.emoji;
            try {
                await (window.EA?.emoji?.copy ? window.EA.emoji.copy(emoji) : navigator.clipboard.writeText(emoji));
                window.Sav?.toast?.((S.copied || 'Copied {emoji}').replace('{emoji}', emoji), {variant: 'success'});
            } catch (e) {
                window.Sav?.toast?.(D.copyFailed || 'Copy failed', {variant: 'danger'});
            }
            return;
        }
        // a link to this same page (a question of the help page): close the search so the page shows
        if (event.target.closest('a')) dialog.hide?.();
    });
})();
