/*
 * "All emojis": browse and search the emojis of the add-on, see the details of each one, send suggestions.
 */
(() => {
    'use strict';

    const root = document.querySelector('[data-emoji-browser]');
    const engine = window.EA?.emoji;
    if (!root || !engine) return;

    const data = window.EA.data || {};
    const S = data.strings || {};
    const input = root.querySelector('[data-emoji-search]');
    const list = root.querySelector('[data-emoji-list]');
    const nav = root.querySelector('[data-emoji-sections]');
    const counter = root.querySelector('[data-emoji-count]');
    const tones = root.querySelector('[data-emoji-tones]');
    const styleSelect = root.querySelector('[data-emoji-style]');
    const detail = document.getElementById('emoji-detail');
    const detailBody = detail.querySelector('[data-emoji-detail]');

    let tone = 0;
    let current = null;      // the entry shown in the detail dialog
    let currentEmoji = '';   // …with the tone that will be copied
    let sectionsNode = null; // the full list, built once

    const toast = (message, options) => window.Sav?.toast?.(message, options);
    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    /* ---------- Loading ---------- */

    engine.load(data.emojiData).then(start).catch(() => {
        list.innerHTML = '';
        list.append(el('p', 'emoji-loading', S.error));
    });

    function start(dataset) {
        // systems without flag emojis get the Twemoji style, which has them
        if (!engine.flagsSupported()) {
            setStyle('twemoji');
            styleSelect.value = 'twemoji';
            toast(S.flagsNote, {variant: 'neutral', duration: 7000});
        }

        dataset.sections.forEach((section) => {
            const link = el('a', 'emoji-section-link');
            link.href = '#' + section.id;
            link.append(el('span', 'emoji', section.icon), document.createTextNode(section.title));
            link.addEventListener('click', () => {
                if (input.value) {
                    input.value = '';
                    show('');
                }
            });
            nav.append(link);
        });

        sectionsNode = document.createDocumentFragment();
        dataset.sections.forEach((section) => {
            const block = el('section', 'emoji-section');
            block.id = section.id;
            const heading = el('h2');
            heading.append(el('span', 'emoji', section.icon), document.createTextNode(' ' + section.title + ' '), el('small', '', String(section.entries.length)));
            block.append(heading, grid(section.entries.map((entry) => ({entry}))));
            sectionsNode.append(block);
        });
        sectionsNode = Array.from(sectionsNode.children);

        const initial = new URLSearchParams(location.search).get('q') || '';
        if (initial) input.value = initial;
        show(initial);

        let timer = null;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => show(input.value), 120);
        });
        input.addEventListener('sav-clear', () => show(''));
    }

    /* ---------- Lists ---------- */

    function cell(entry, matched) {
        const button = el('button', 'emoji-cell', engine.render(entry, tone));
        button.type = 'button';
        button.title = entry.name + (matched && matched !== entry.name ? '\n' + matched : '');
        button.setAttribute('aria-label', entry.name);
        button.dataset.emoji = entry.emoji;
        if (entry.tones) button.dataset.tones = '1';
        return button;
    }

    function grid(items) {
        const box = el('div', 'emoji-grid');
        const fragment = document.createDocumentFragment();
        items.forEach(({entry, matched}) => fragment.append(cell(entry, matched)));
        box.append(fragment);
        return box;
    }

    function show(value) {
        const found = engine.search(value);
        const url = new URL(location.href);
        list.innerHTML = '';
        if (found === null) {
            list.append(...sectionsNode);
            counter.textContent = '';
            nav.hidden = false;
            url.searchParams.delete('q');
        } else {
            nav.hidden = true;
            url.searchParams.set('q', value.trim());
            counter.textContent = (S.results || '{count}').replace('{count}', found.length);
            if (found.length) {
                list.append(grid(found));
            } else {
                const empty = document.createElement('sav-empty-state');
                empty.setAttribute('appearance', 'card');
                empty.setAttribute('icon', 'search-x');
                empty.setAttribute('heading', S.noResultsTitle || '');
                empty.setAttribute('text', S.noResultsText || '');
                empty.style.width = '100%';
                if (data.suggestOpen) {
                    const button = document.createElement('sav-button');
                    button.setAttribute('icon', 'lightbulb');
                    button.textContent = S.suggestCta || '';
                    button.addEventListener('click', () => openSuggest('new', '', value.trim()));
                    empty.append(button);
                }
                list.append(empty);
            }
        }
        history.replaceState(null, '', url);
    }

    /* ---------- Skin tone and emoji style ---------- */

    tones.addEventListener('click', (event) => {
        const button = event.target.closest('[data-tone]');
        if (!button) return;
        tone = Number(button.dataset.tone);
        tones.querySelectorAll('[data-tone]').forEach((item) => item.setAttribute('aria-checked', item === button ? 'true' : 'false'));
        const repaint = (node) => node.querySelectorAll?.('.emoji-cell[data-tones]').forEach((item) => {
            const entry = engine.find(item.dataset.emoji);
            if (entry) item.textContent = engine.render(entry, tone);
        });
        repaint(list);
        (sectionsNode || []).forEach(repaint);
    });

    function setStyle(style) {
        document.documentElement.classList.toggle('emoji-style-twemoji', style === 'twemoji');
    }
    styleSelect.addEventListener('change', () => setStyle(styleSelect.value));

    /* ---------- Details of one emoji ---------- */

    list.addEventListener('click', (event) => {
        const button = event.target.closest('.emoji-cell');
        if (!button) return;
        const entry = engine.find(button.dataset.emoji);
        if (entry) openDetail(entry);
    });

    function openDetail(entry) {
        current = entry;
        currentEmoji = engine.render(entry, tone);
        detail.setAttribute('label', entry.name);
        detailBody.innerHTML = '';

        const big = el('button', 'emoji-big', currentEmoji);
        big.type = 'button';
        big.title = S.copy || '';
        big.addEventListener('click', () => copy(currentEmoji));
        const section = el('p', 'emoji-detail-section', entry.sectionTitle);
        detailBody.append(big, section);

        if (entry.tones) {
            detailBody.append(el('h3', '', S.tones));
            const row = el('div', 'emoji-detail-tones');
            engine.TONES.forEach((unused, index) => {
                const variant = engine.render(entry, index);
                const button = el('button', 'emoji-cell', variant);
                button.type = 'button';
                button.title = (S.toneNames || [])[index] || '';
                button.setAttribute('aria-label', button.title);
                button.addEventListener('click', () => {
                    currentEmoji = variant;
                    big.textContent = variant;
                    copy(variant);
                });
                row.append(button);
            });
            detailBody.append(row);
        }

        const words = entry.names.filter((name) => !/^:[^:\s]+:$/.test(name));
        const codes = entry.names.filter((name) => /^:[^:\s]+:$/.test(name));
        const chips = (items, className) => {
            const row = el('div', 'emoji-detail-words');
            items.forEach((name) => {
                const chip = el('button', className, name);
                chip.type = 'button';
                chip.addEventListener('click', () => {
                    detail.hide();
                    input.value = name;
                    show(name);
                    root.scrollIntoView({block: 'start'});
                });
                row.append(chip);
            });
            return row;
        };
        detailBody.append(el('h3', '', S.names), chips(words, 'word'));
        if (codes.length) detailBody.append(el('h3', '', S.filters), chips(codes, 'word word--code'));
        detailBody.append(el('p', 'footnote', S.hint));
        detailBody.append(el('h3', '', S.codepoints), el('p', 'emoji-detail-codes', engine.codepoints(engine.render(entry, 0))));
        detail.show();
    }

    function copy(emoji) {
        engine.copy(emoji).then(() => {
            toast((data.copied || 'Copied {emoji}').replace('{emoji}', emoji), {variant: 'success', duration: 2200});
        }).catch(() => toast(data.copyFailed || '', {variant: 'warning', duration: 4000}));
    }

    detail.querySelector('[data-detail-copy]').addEventListener('click', () => copy(currentEmoji));
    detail.querySelectorAll('[data-detail-suggest]').forEach((button) => {
        button.addEventListener('click', () => {
            detail.hide();
            openSuggest(button.dataset.detailSuggest, currentEmoji, '');
        });
    });

    /* ---------- Suggestions ---------- */

    const dialog = document.getElementById('suggest-dialog');
    let solving = null;

    document.querySelectorAll('[data-suggest]').forEach((button) => {
        button.addEventListener('click', () => openSuggest(button.dataset.suggest, '', ''));
    });

    function openSuggest(kind, emoji, text) {
        if (!dialog) return;
        const form = dialog.querySelector('[data-suggest-form]');
        const kindGroup = form.querySelector('[data-suggest-kind]');
        const emojiField = form.querySelector('[data-suggest-emoji]');
        const detailField = form.querySelector('[data-suggest-detail]');
        const noteField = form.querySelector('[data-suggest-note]');
        const error = form.querySelector('[data-suggest-error]');
        const send = dialog.querySelector('[data-suggest-send]');

        const adapt = () => {
            const value = kindGroup.value || 'new';
            const [label, help, note] = S[{new: 'kindNew', keyword: 'kindKeyword', problem: 'kindProblem'}[value]] || ['', '', ''];
            detailField.hidden = value === 'problem';
            if (label) detailField.setAttribute('label', label);
            help ? detailField.setAttribute('help', help) : detailField.removeAttribute('help');
            noteField.setAttribute('label', note);
        };

        kindGroup.value = kind;
        emojiField.value = emoji;
        detailField.value = kind === 'new' ? text : '';
        noteField.value = '';
        form.querySelector('[name="website"]').value = '';
        error.hidden = true;
        send.loading = false;
        adapt();
        if (!form.dataset.ready) {
            form.dataset.ready = '1';
            kindGroup.addEventListener('change', adapt);
            form.addEventListener('submit', (event) => event.preventDefault());
            send.addEventListener('click', () => submit(form, send, error));
        }
        // the browser starts the small puzzle that proves it is not a spam robot
        solving = solving || solveChallenge();
        dialog.show();
    }

    async function solveChallenge() {
        const response = await fetch('/api/challenge/', {credentials: 'omit', cache: 'no-store'});
        if (!response.ok) throw new Error('challenge');
        const challenge = await response.json();
        const encoder = new TextEncoder();
        const hex = (buffer) => Array.from(new Uint8Array(buffer)).map((byte) => byte.toString(16).padStart(2, '0')).join('');
        const batch = 400;
        for (let start = 0; start <= challenge.max; start += batch) {
            const numbers = Array.from({length: Math.min(batch, challenge.max - start + 1)}, (unused, index) => start + index);
            const hashes = await Promise.all(numbers.map((number) => crypto.subtle.digest('SHA-256', encoder.encode(challenge.salt + number))));
            const index = hashes.findIndex((hash) => hex(hash) === challenge.hash);
            if (index !== -1) {
                return {salt: challenge.salt, number: numbers[index], expires: challenge.expires, signature: challenge.signature};
            }
        }
        throw new Error('challenge');
    }

    async function submit(form, send, error) {
        const fail = (code) => {
            error.textContent = (S.errors || {})[code] || (S.errors || {}).generic || '';
            error.hidden = false;
            send.loading = false;
        };
        error.hidden = true;
        send.loading = true;
        try {
            const pow = await solving;
            solving = null;
            const response = await fetch('/api/suggest/', {
                method: 'POST',
                credentials: 'omit',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    kind: form.querySelector('[data-suggest-kind]').value || 'new',
                    emoji: form.querySelector('[data-suggest-emoji]').value,
                    detail: form.querySelector('[data-suggest-detail]').value,
                    note: form.querySelector('[data-suggest-note]').value,
                    website: form.querySelector('[name="website"]').value,
                    pow,
                }),
            });
            const result = await response.json().catch(() => ({}));
            if (response.ok && result.ok) {
                send.loading = false;
                dialog.hide();
                toast(S.ok, {variant: 'success', duration: 5000});
                return;
            }
            // a used puzzle cannot be sent again: get a new one for the next try
            solving = solveChallenge();
            solving.catch(() => {});
            fail(result.error || 'generic');
        } catch (exception) {
            solving = null;
            fail('generic');
        }
    }
})();
