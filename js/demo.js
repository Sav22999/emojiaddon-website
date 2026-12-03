/*
 * Home page: the popup of the add-on, alive. Same emojis, same search; a click copies the emoji.
 * It types a few searches by itself until somebody touches it.
 */
(() => {
    'use strict';

    const popup = document.querySelector('[data-demo]');
    const engine = window.EA?.emoji;
    if (!popup || !engine) return;

    const strings = window.EA.data || {};
    const input = popup.querySelector('sav-input');
    const tabs = popup.querySelector('.popup-tabs');
    const grid = popup.querySelector('.popup-grid');
    const status = popup.querySelector('.popup-status strong');
    const MAX = 160;
    // data-demo="readonly" turns the popup into an animation only: nothing is copied on click
    const readonly = popup.dataset.demo === 'readonly';

    let recent = (strings.demoRecent || []).slice();
    let selected = 'recent';
    let typing = null;
    let idle = true;

    const stillMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

    engine.load(strings.emojiData).then(build).catch(() => {
        grid.innerHTML = '';
        grid.append(emptyState('🙈', strings.demoError || ''));
    });

    function build(data) {
        const make = (id, icon, title) => {
            const tab = document.createElement('button');
            tab.type = 'button';
            tab.className = 'popup-tab';
            tab.setAttribute('role', 'tab');
            tab.dataset.tab = id;
            tab.textContent = icon;
            tab.title = title;
            tab.setAttribute('aria-label', title);
            tab.addEventListener('click', () => {
                stopTyping();
                setValue('');
                select(id);
            });
            return tab;
        };
        tabs.innerHTML = '';
        const results = make('results', '🔍', data.results_title);
        results.hidden = true;
        tabs.append(results, make('recent', '🕒', data.recent_title));
        data.sections.forEach((section) => tabs.append(make(section.id, section.icon, section.title)));
        select('recent');

        input.addEventListener('input', () => {
            if (document.activeElement === input || input.matches(':focus-within')) stopTyping();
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

        if (!stillMotion && (strings.demoWords || []).length) startTyping();
    }

    function setValue(value) {
        input.value = value;
    }

    function select(id) {
        selected = id;
        tabs.querySelectorAll('.popup-tab').forEach((tab) => {
            const on = tab.dataset.tab === id;
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            if (tab.dataset.tab === 'results') tab.hidden = id !== 'results';
        });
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
        return draw(found, '🤷');
    }

    function draw(list, emptyIcon) {
        const visible = list.filter((item) => item.entry.drawable).slice(0, MAX);
        grid.innerHTML = '';
        grid.scrollTop = 0;
        if (!visible.length) {
            grid.append(emptyState(emptyIcon, selected === 'results' ? strings.demoNoResults : ''));
            return 0;
        }
        const fragment = document.createDocumentFragment();
        visible.forEach(({entry, matched}, position) => {
            const button = document.createElement(readonly ? 'span' : 'button');
            if (!readonly) button.type = 'button';
            button.className = 'popup-emoji';
            if (position < 24) button.style.setProperty('--i', position);
            button.textContent = engine.render(entry);
            button.title = entry.name + (matched && matched !== entry.name ? '\n' + matched : '');
            button.setAttribute('aria-label', entry.name);
            button.dataset.name = entry.name;
            fragment.append(button);
        });
        grid.append(fragment);
        return visible.length;
    }

    function emptyState(icon, text) {
        const box = document.createElement('p');
        box.className = 'popup-empty';
        const emoji = document.createElement('span');
        emoji.className = 'emoji';
        emoji.textContent = icon;
        box.append(emoji, document.createTextNode(text || ''));
        return box;
    }

    grid.addEventListener('click', (event) => {
        const button = event.target.closest('.popup-emoji');
        if (!button || readonly) return;
        const emoji = button.textContent;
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

    /* ---------- The typewriter ---------- */

    function startTyping() {
        const words = (strings.demoWords || []).map((word) => [Math.random(), word]).sort((a, b) => a[0] - b[0]).map((pair) => pair[1]);
        let word = 0;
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
            const current = words[word];
            let delay = 110;
            if (!deleting && char < current.length) {
                char++;
                setValue(current.slice(0, char));
                const count = runSearch(current.slice(0, char));
                if (char === current.length) {
                    deleting = true;
                    delay = count ? 1700 : 300;
                }
            } else if (deleting && char > 0) {
                char--;
                setValue(current.slice(0, char));
                if (char < 2) runSearch('');
                delay = 55;
            } else {
                deleting = false;
                word = (word + 1) % words.length;
                delay = 450;
            }
            typing = setTimeout(tick, delay);
        };
        typing = setTimeout(tick, 1400);
    }

    function stopTyping() {
        idle = false;
        if (typing !== null) {
            clearTimeout(typing);
            typing = null;
        }
    }
})();
