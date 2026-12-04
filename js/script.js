/*
 * Emoji add-on website — behaviour shared by every page.
 * The components (sav-*) come from SavComponents; this file only wires them to the site.
 */
(() => {
    'use strict';

    const root = document.documentElement;
    let data = {};
    try {
        data = JSON.parse(document.getElementById('ea-data')?.textContent || '{}');
    } catch (e) {
        data = {};
    }
    window.EA = {data};

    /* ---------- /help/#faq-2: the question opens (a result of the search box) ---------- */

    const openFaq = () => {
        const match = /^#faq-\d+$/.test(location.hash) ? document.getElementById(location.hash.slice(1)) : null;
        if (!match) return;
        // in an accordion with one question open at a time, the others close
        if (match.parentElement?.hasAttribute('exclusive')) {
            match.parentElement.querySelectorAll(':scope > sav-details[open]').forEach((other) => { if (other !== match) other.removeAttribute('open'); });
        }
        match.setAttribute('open', '');
        requestAnimationFrame(() => match.scrollIntoView({block: 'center'}));
    };
    addEventListener('hashchange', openFaq);
    openFaq();

    /* ---------- Emoji pictures: one that did not load is asked again, twice ---------- */
    // many pictures at once (the SavEmojis Color gallery, the emoji list) can lose one to a dropped or refused request:
    // without this its cell keeps only the small text of the emoji. js/emoji-engine.js turns it into text when it is marked data-failed.
    document.addEventListener('error', (event) => {
        const img = event.target;
        if (!(img instanceof HTMLImageElement) || !img.getAttribute('src')?.startsWith('/emojis/svg/')) return;
        const tries = Number(img.dataset.tries || 0);
        if (tries >= 2) {
            img.dataset.failed = '1'; // for js/emoji-engine.js, which then shows the emoji as text
            return;
        }
        img.dataset.tries = String(tries + 1);
        const src = img.getAttribute('src').replace(/[?&]r=\d+$/, '');
        setTimeout(() => {
            img.src = src + (src.includes('?') ? '&' : '?') + 'r=' + (tries + 1);
        }, 400 * (tries + 1));
    }, true);

    /* ---------- Theme: light, dark or the system's (kept in this browser only) ---------- */

    const currentMode = () => root.classList.contains('sav-theme-light') ? 'light' : root.classList.contains('sav-theme-dark') ? 'dark' : 'auto';

    const applyMode = (mode) => {
        if (!['light', 'dark', 'auto'].includes(mode)) return;
        root.classList.remove('sav-theme-light', 'sav-theme-dark', 'sav-theme-auto');
        root.classList.add('sav-theme-' + mode);
        try {
            if (mode === 'auto') localStorage.removeItem('ea-theme');
            else localStorage.setItem('ea-theme', mode);
        } catch (e) {
            // the choice lasts for this page only
        }
    };

    document.querySelectorAll('sav-theme-choice').forEach((choice) => {
        choice.setAttribute('value', currentMode());
        choice.addEventListener('change', (event) => applyMode(event.detail?.value ?? choice.value));
    });

    /* ---------- Language menu (only when the site has more than one language) ---------- */

    document.querySelectorAll('.lang-menu').forEach((menu) => {
        menu.addEventListener('sav-select', (event) => {
            const href = event.detail?.item?.dataset?.href;
            if (href) location.href = href;
        });
    });

    /* ---------- Links copied with a button ---------- */

    document.querySelectorAll('sav-copy-button[data-toast]').forEach((button) => {
        button.addEventListener('sav-copy', () => window.Sav?.toast?.(data.linkCopied || 'Copied', {variant: 'success', duration: 2200}));
    });

    /* ---------- Emojis that copy themselves when clicked (event pages, the banner of the home page, the animated emojis) ---------- */

    document.querySelectorAll('[data-copy-emojis]').forEach((box) => {
        box.addEventListener('click', (event) => {
            const button = event.target.closest('.chip-emoji, .emoji-cell, .anim-picture');
            if (!button || !navigator.clipboard) return;
            const emoji = button.dataset.emoji || button.textContent.trim();
            navigator.clipboard.writeText(emoji).then(() => {
                window.Sav?.toast?.((data.copied || 'Copied {emoji}').replace('{emoji}', emoji), {variant: 'success', duration: 2200});
            }).catch(() => window.Sav?.toast?.(data.copyFailed || '', {variant: 'warning', duration: 4000}));
            button.classList.remove('is-copied');
            void button.offsetWidth;
            button.classList.add('is-copied');
        });
    });

    /* ---------- Sections that fade in while scrolling ---------- */

    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealing = !still && 'IntersectionObserver' in window;
    const observer = revealing ? new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, {rootMargin: '0px 0px -8% 0px', threshold: 0.08}) : null;

    /**
     * Fades in the [data-reveal] elements given (or found inside them) when they come into view. Also for the cards
     * added later by a script (window.EA.reveal(list), e.g. the next page of News): those not watched would stay hidden.
     */
    function reveal(scope) {
        const targets = Array.from(scope.querySelectorAll ? scope.querySelectorAll('[data-reveal]:not(.is-visible)') : scope)
            .filter((target) => target.hasAttribute('data-reveal') && !target.classList.contains('is-visible'));
        if (!targets.length || !observer) return;
        root.classList.add('js-reveal');
        const rows = new Map();
        targets.forEach((target) => {
            // cards of the same row arrive one after the other (among the ones revealed together)
            const position = rows.get(target.parentElement) || 0;
            rows.set(target.parentElement, position + 1);
            if (position > 0) target.style.setProperty('--reveal-delay', Math.min(position, 6) * 60 + 'ms');
            observer.observe(target);
        });
        // never leave content hidden if something goes wrong
        setTimeout(() => targets.forEach((target) => target.classList.add('is-visible')), 4000);
    }
    window.EA.reveal = reveal;
    reveal(document);
})();
