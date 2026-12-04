/*
 * Home page: the popup of the add-on, alive. It types searches by itself — keywords, colours (:red:), genders
 * (:woman:) picked at random from the real emojis — and shows what the add-on would find: same data, same search.
 *
 * With data-demo="readonly" (the default on the site) it is an animation only: nothing can be typed, clicked or
 * copied. Without it the popup can also be used: typing stops the animation and a click copies the emoji.
 */
(() => {
    'use strict';

    const popup = document.querySelector('[data-demo]');
    const engine = window.EA?.emoji;
    if (!popup || !engine) return;

    const strings = window.EA.data || {};
    const readonly = popup.dataset.demo === 'readonly';
    const input = popup.querySelector('.popup-search input');
    const clear = popup.querySelector('.popup-clear');           // the × of the field, shown when it has text
    const trash = popup.querySelector('[data-demo-trash]');     // like the add-on: only in "Most used emojis"
    const tabs = popup.querySelector('.popup-tabs');
    const grid = popup.querySelector('.popup-grid');
    const status = popup.querySelector('.popup-status strong');
    const MAX = 160;
    const COLOURS = ['red', 'blue', 'green', 'yellow', 'brown', 'pink', 'black', 'white', 'purple', 'orange', 'gray'];
    const GENDERS = ['person', 'man', 'woman'];
    // words that are in many names and say little
    const DULL = new Set(['with', 'and', 'the', 'for', 'over', 'from', 'into', 'that', 'this', 'type', 'tone', 'skin', 'sign', 'symbol', 'button']);

    let recent = (strings.demoRecent || []).slice();
    let selected = 'recent';
    let typing = null;
    let idle = true;

    const stillMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const pick = (list) => list[Math.floor(Math.random() * list.length)];

    engine.load(strings.emojiData).then(build).catch(() => {
        grid.innerHTML = '';
        grid.append(emptyState('🙈', strings.demoError || ''));
    });

    function build(data) {
        const make = (id, icon, title) => {
            const tab = document.createElement(readonly ? 'span' : 'button');
            if (!readonly) tab.type = 'button';
            tab.className = 'popup-tab';
            tab.dataset.tab = id;
            tab.append(engine.img(icon, '', false));
            if (!readonly) {
                tab.setAttribute('role', 'tab');
                tab.title = title;
                tab.setAttribute('aria-label', title);
                tab.addEventListener('click', () => {
                    stopTyping();
                    setValue('');
                    select(id);
                });
            }
            return tab;
        };
        tabs.innerHTML = '';
        const results = make('results', '🔍', data.results_title);
        results.hidden = true;
        tabs.append(results, make('recent', '🕒', data.recent_title));
        data.sections.forEach((section) => tabs.append(make(section.id, section.icon, section.title)));
        select('recent');

        if (!readonly) {
            input.addEventListener('input', () => {
                if (input.matches(':focus-within')) stopTyping();
                runSearch(input.value);
            });
            input.addEventListener('focusin', () => {
                if (typing !== null || idle) {
                    stopTyping();
                    setValue('');
                    runSearch('');
                }
            });
            popup.querySelector('[data-demo-clear]')?.addEventListener('click', () => {
                stopTyping();
                recent = [];
                setValue('');
                select('recent');
            });
            popup.querySelector('[data-demo-settings]')?.addEventListener('click', () => {
                window.Sav?.toast?.(strings.demoSettings, {variant: 'neutral', icon: 'settings', duration: 5000});
            });
            document.querySelectorAll('[data-demo-query]').forEach((button) => {
                button.addEventListener('click', () => {
                    stopTyping();
                    setValue(button.dataset.demoQuery);
                    runSearch(button.dataset.demoQuery);
                    popup.scrollIntoView({behavior: stillMotion ? 'auto' : 'smooth', block: 'center'});
                });
            });
        }

        const queries = buildQueries();
        if (stillMotion) {
            // no animation: one search, still
            const query = pick(queries.colours.length ? queries.colours : queries.words);
            setValue(query);
            runSearch(query);
        } else {
            startTyping(queries);
        }
    }

    /**
     * What the demo can type: words taken from the names of emojis picked at random (plus a few chosen ones),
     * and the colour and gender filters that the data of this language really has.
     */
    function buildQueries() {
        const names = new Set();
        engine.entries.forEach((entry) => entry.lower.forEach((name) => names.add(name)));
        const filters = (list) => list.map((word) => ':' + word + ':').filter((filter) => names.has(filter));

        const words = new Set((strings.demoWords || []).filter((word) => !word.startsWith(':')));
        const drawable = engine.entries.filter((entry) => entry.drawable);
        for (let tries = 0; tries < 600 && words.size < 70 && drawable.length; tries++) {
            const candidates = pick(drawable).names
                .filter((name) => !name.startsWith(':'))
                .flatMap((name) => name.split(/\s+/))
                .filter((word) => /^\p{L}{4,11}$/u.test(word) && !DULL.has(word.toLowerCase()));
            if (candidates.length) {
                const word = pick(candidates);
                words.add(word.charAt(0).toUpperCase() + word.slice(1).toLowerCase());
            }
        }
        return {words: Array.from(words), colours: filters(COLOURS), genders: filters(GENDERS)};
    }

    /** The next search: mostly a keyword, often a colour, sometimes a gender; never the same twice in a row. */
    function nextQuery(queries, previous) {
        for (let tries = 0; tries < 8; tries++) {
            const dice = Math.random();
            const pool = dice < 0.5 || (!queries.colours.length && !queries.genders.length) ? queries.words
                : dice < 0.82 && queries.colours.length ? queries.colours
                    : queries.genders.length ? queries.genders : queries.words;
            const query = pick(pool);
            if (query && query !== previous) return query;
        }
        return pick(queries.words) || '';
    }

    function setValue(value) {
        input.value = value;
        clear?.toggleAttribute('hidden', !value);   // an <svg>: the attribute, not the property
    }

    /** The status bar of the add-on names what the grid shows: the section, "Most used emojis" or "Results". */
    function showTitle(id) {
        if (trash) trash.hidden = id !== 'recent';
        if (!readonly) return;
        const data = engine.data || {};
        status.textContent = id === 'recent' ? data.recent_title || ''
            : id === 'results' ? data.results_title || ''
                : (data.sections || []).find((item) => item.id === id)?.title || '';
    }

    function select(id) {
        selected = id;
        tabs.querySelectorAll('.popup-tab').forEach((tab) => {
            const on = tab.dataset.tab === id;
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            if (tab.dataset.tab === 'results') tab.hidden = id !== 'results';
        });
        showTitle(id);
        if (id === 'recent') {
            const list = recent.map((emoji) => engine.find(emoji)).filter(Boolean).map((entry) => ({entry}));
            draw(list, '🕒');
        } else if (id !== 'results') {
            const section = engine.data.sections.find((item) => item.id === id);
            draw(section.entries.map((entry) => ({entry})), section.icon);
        }
    }

    function runSearch(value) {
        const found = engine.search(value, MAX * 2);
        if (found === null) {
            if (selected === 'results') select('recent');
            return 0;
        }
        selected = 'results';
        tabs.querySelectorAll('.popup-tab').forEach((tab) => {
            tab.setAttribute('aria-selected', tab.dataset.tab === 'results' ? 'true' : 'false');
            if (tab.dataset.tab === 'results') tab.hidden = false;
        });
        showTitle('results');
        return draw(found, '🤷');
    }

    let drawn = null;   // what the grid shows now, so typing one more letter that finds the same emojis does not redraw them

    function draw(list, emptyIcon) {
        const visible = list.filter((item) => item.entry.drawable).slice(0, MAX);
        const key = selected + ':' + visible.map((item) => item.entry.template).join(' ');
        if (key === drawn) return visible.length;
        drawn = key;
        grid.innerHTML = '';
        grid.scrollTop = 0;
        if (!visible.length) {
            grid.append(emptyState(emptyIcon, selected === 'results' ? strings.demoNoResults : ''));
            return 0;
        }
        const fragment = document.createDocumentFragment();
        visible.forEach(({entry, matched}, position) => {
            const cell = document.createElement(readonly ? 'span' : 'button');
            cell.className = 'popup-emoji';
            const emoji = engine.render(entry);
            cell.append(engine.img(emoji, '', false));
            cell.dataset.emoji = emoji;
            if (position < 24) cell.style.setProperty('--i', position);
            if (!readonly) {
                cell.type = 'button';
                cell.title = entry.name + (matched && matched !== entry.name ? '\n' + matched : '');
                cell.setAttribute('aria-label', entry.name);
                cell.dataset.name = entry.name;
            }
            fragment.append(cell);
        });
        grid.append(fragment);
        return visible.length;
    }

    function emptyState(icon, text) {
        const box = document.createElement('p');
        box.className = 'popup-empty';
        const emoji = document.createElement('span');
        emoji.className = 'popup-empty-icon';
        emoji.append(engine.img(icon, '', false));
        box.append(emoji, document.createTextNode(text || ''));
        return box;
    }

    if (!readonly) {
        grid.addEventListener('click', (event) => {
            const button = event.target.closest('.popup-emoji');
            if (!button) return;
            const emoji = button.dataset.emoji;
            engine.copy(emoji).then(() => {
                window.Sav?.toast?.((strings.copied || 'Copied {emoji}').replace('{emoji}', emoji), {variant: 'success', duration: 2200});
            }).catch(() => {
                window.Sav?.toast?.(strings.copyFailed || '', {variant: 'warning', duration: 4000});
            });
            button.classList.remove('is-copied');
            void button.offsetWidth;
            button.classList.add('is-copied');
            recent = [emoji, ...recent.filter((item) => item !== emoji)].slice(0, 24);
        });

        const showName = (event) => {
            const button = event.target.closest?.('.popup-emoji');
            status.textContent = button ? button.dataset.name : (strings.demoHint || '');
        };
        grid.addEventListener('pointerover', showName);
        grid.addEventListener('focusin', showName);
        grid.addEventListener('pointerleave', () => { status.textContent = strings.demoHint || ''; });
    }

    /* ---------- The typewriter ---------- */

    function startTyping(queries) {
        let current = nextQuery(queries, '');
        let char = 0;
        let deleting = false;
        let visible = true;

        if ('IntersectionObserver' in window) {
            new IntersectionObserver((items) => { visible = items[0].isIntersecting; }, {threshold: 0.2}).observe(popup);
        }

        const tick = () => {
            if (typing === null) return;
            if (!visible || document.hidden) {
                typing = setTimeout(tick, 600);
                return;
            }
            let delay = 95 + Math.random() * 70;
            if (!deleting && char < current.length) {
                char++;
                setValue(current.slice(0, char));
                const count = runSearch(current.slice(0, char));
                if (char === current.length) {
                    deleting = true;
                    delay = count ? 1900 : 350;
                }
            } else if (deleting && char > 0) {
                char--;
                setValue(current.slice(0, char));
                if (char < 2) runSearch('');
                delay = 50;
            } else {
                deleting = false;
                current = nextQuery(queries, current);
                delay = 500;
            }
            typing = setTimeout(tick, delay);
        };
        typing = setTimeout(tick, 1200);
    }

    function stopTyping() {
        idle = false;
        if (typing !== null) {
            clearTimeout(typing);
            typing = null;
        }
    }
})();
