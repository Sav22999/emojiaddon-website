/*
 * The emojis of the add-on in the browser: loads the dataset (emojis/data/<lang>.json) and searches it
 * the way the add-on does. Used by the demo of the home page and by the "All emojis" pages.
 */
(() => {
    'use strict';

    const TONE_MARK = '{t}';
    // text-default emojis: with no skin tone they take U+FE0F where the tone would go (☝️, 🕵️‍♂️…)
    const TEXT_DEFAULT = new Set(['\u261D', '\u26F9', '\u270C', '\u270D', '\u{1F3CB}', '\u{1F3CC}', '\u{1F574}', '\u{1F575}', '\u{1F590}']);
    const TONES = ['', '🏻', '🏼', '🏽', '🏾', '🏿'];

    const SVG_BASE = '/emojis/svg/';
    // "?v=1.3": the version of the set, so a new one is not hidden by the cache (see twemoji_query() in include/twemoji.php)
    let SVG_QUERY = '';
    // SavEmojis Color Animated: the file names of the emojis that move (emojis/animated/svg/), and their version
    let ANIMATED = new Set();
    let ANIMATED_QUERY = '';
    try {
        const data = JSON.parse(document.getElementById('ea-data')?.textContent || '{}');
        SVG_QUERY = data.svgQuery || '';
        ANIMATED = new Set(data.animated?.names || []);
        ANIMATED_QUERY = data.animated?.version ? '?v=' + encodeURIComponent(data.animated.version) : '';
    } catch (e) { /* no data */ }
    let loading = null;
    let dataset = null;
    let fe0f = {};   // files that keep the variation selector (Twemoji; SavEmojis Color has none), by their name without it
    let entries = [];
    let byEmoji = new Map();

    /** Without the "emoji presentation" mark, so 🖐 and 🖐️ are the same key. */
    const keyOf = (emoji) => emoji.replaceAll('️', '').replaceAll(TONE_MARK, '');

    function load(url) {
        if (loading) return loading;
        const svgIndex = fetch(SVG_BASE + 'index.json' + SVG_QUERY, {credentials: 'omit'})
            .then((response) => (response.ok ? response.json() : {}))
            .then((index) => { fe0f = index.fe0f || {}; })
            .catch(() => {});
        loading = Promise.all([fetch(url, {credentials: 'omit'}), svgIndex])
            .then(([response]) => {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then((data) => {
                dataset = data;
                entries = [];
                byEmoji = new Map();
                data.sections.forEach((section) => {
                    section.entries = [];
                    section.emojis.forEach(([template, names]) => {
                        const entry = {
                            template,
                            emoji: renderTemplate(template, ''),
                            names,
                            name: names[0],
                            lower: names.map((name) => name.toLowerCase()),
                            section: section.id,
                            sectionTitle: section.title,
                            tones: template.includes(TONE_MARK),
                            // every emoji is a picture (SavEmojis Color), so even flags show on systems that have none
                            drawable: true,
                        };
                        section.entries.push(entry);
                        entries.push(entry);
                        byEmoji.set(keyOf(template), entry);
                    });
                });
                return data;
            })
            .catch((error) => {
                loading = null;
                throw error;
            });
        return loading;
    }

    function renderTemplate(template, tone) {
        const parts = template.split(TONE_MARK);
        return parts.map((part, i) => {
            if (i === parts.length - 1) return part;
            const before = Array.from(part).pop() || '';
            return part + (tone || (TEXT_DEFAULT.has(before) ? '\uFE0F' : ''));
        }).join('');
    }

    /** The emoji of an entry with a skin tone (0 = none … 5 = dark). */
    function render(entry, tone = 0) {
        return renderTemplate(entry.template, entry.tones ? TONES[tone] || '' : '');
    }

    /**
     * Searches the names and keywords, the best matches first:
     *   the name or a keyword is the query (also the filters :red:, :woman:…) → a name or keyword starts with it →
     *   a word inside them starts with it → it is inside them (3 letters at least) → the query contains a whole keyword.
     * Returns [{entry, matched}] or null when the query is too short.
     */
    function search(value, limit = Infinity) {
        const query = String(value).toLowerCase().replace('’', "'").replace('“', '"').replace('”', '"').trim().replace(/\s+/g, ' ');
        if (query.replace(/\s/g, '').length < 2) return null;
        const words = new Set(query.split(/[\s,]+/).filter((word) => word.length >= 3));
        const scored = [];
        entries.forEach((entry, order) => {
            let best = 0;
            let matched = '';
            entry.lower.forEach((name, i) => {
                let score = 0;
                if (name === query) score = i === 0 ? 110 : 100;
                else if (name.startsWith(query)) score = i === 0 ? 85 : 80;
                else if ((' ' + name).replace(/[-_:()]/g, ' ').includes(' ' + query)) score = 60;
                else if (query.length >= 3 && name.includes(query)) score = 40;
                else if (name.length >= 3 && words.has(name)) score = 20;
                if (score > best) {
                    best = score;
                    matched = entry.names[i];
                }
            });
            if (best) scored.push({entry, matched, best, order});
        });
        scored.sort((a, b) => b.best - a.best || a.order - b.order);
        const results = scored.map(({entry, matched}) => ({entry, matched}));
        return limit < results.length ? results.slice(0, limit) : results;
    }

    function find(emoji) {
        return byEmoji.get(keyOf(emoji)) || null;
    }

    /** "U+1F600 U+FE0F" for an emoji. */
    function codepoints(emoji) {
        return Array.from(emoji).map((char) => 'U+' + char.codePointAt(0).toString(16).toUpperCase().padStart(4, '0')).join(' ');
    }

    /** The name of the picture of an emoji: its code points in hex, without fe0f unless the file keeps it. */
    function svgName(emoji) {
        const name = Array.from(emoji).map((char) => char.codePointAt(0)).filter((code) => code !== 0xFE0F)
            .map((code) => code.toString(16)).join('-');
        return fe0f[name] || name;
    }

    /**
     * An emoji as a picture. The emoji is its text alternative (copied and read aloud as usual); when there is
     * no picture for it the emoji comes back as text. animated: the picture that moves, when the emoji has one.
     */
    function img(emoji, className = '', lazy = true, animated = false) {
        const picture = document.createElement('img');
        picture.className = 'tw' + (className ? ' ' + className : '');
        picture.alt = emoji;
        picture.draggable = false;
        picture.decoding = 'async';
        if (lazy) picture.loading = 'lazy';
        picture.addEventListener('error', function failed() {
            // script.js asks for the picture again twice, then marks it data-failed: only then it is left as text
            if (picture.isConnected && !picture.dataset.failed) return;
            picture.removeEventListener('error', failed);
            const text = document.createElement('span');
            text.className = 'emoji' + (className ? ' ' + className : '');
            text.textContent = emoji;
            picture.replaceWith(text);
        });
        const name = svgName(emoji);
        if (animated && ANIMATED.has(name)) {
            picture.classList.add('tw--animated');
            picture.src = '/emojis/animated/svg/' + name + '.svg' + ANIMATED_QUERY;
        } else {
            picture.src = SVG_BASE + name + '.svg' + SVG_QUERY;
        }
        return picture;
    }

    function copy(text) {
        if (navigator.clipboard?.writeText) return navigator.clipboard.writeText(text);
        return new Promise((resolve, reject) => {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.cssText = 'position:fixed;opacity:0;top:0;left:0';
            document.body.appendChild(area);
            area.select();
            const done = document.execCommand('copy');
            area.remove();
            done ? resolve() : reject(new Error('copy'));
        });
    }

    window.EA = window.EA || {};
    window.EA.emoji = {
        TONES,
        load,
        render,
        search,
        find,
        codepoints,
        copy,
        img,
        get data() { return dataset; },
        get entries() { return entries; },
    };
})();
