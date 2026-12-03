/*
 * The emojis of the add-on in the browser: loads the dataset (emojis/data/<lang>.json) and searches it
 * the way the add-on does. Used by the demo of the home page and by the "All emojis" pages.
 */
(() => {
    'use strict';

    const TONE_MARK = '{t}';
    const TONES = ['', '🏻', '🏼', '🏽', '🏾', '🏿'];

    let loading = null;
    let dataset = null;
    let entries = [];
    let byEmoji = new Map();

    /** Without the "emoji presentation" mark, so 🖐 and 🖐️ are the same key. */
    const keyOf = (emoji) => emoji.replaceAll('️', '').replaceAll(TONE_MARK, '');

    function load(url) {
        if (loading) return loading;
        loading = fetch(url, {credentials: 'omit'})
            .then((response) => {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then((data) => {
                dataset = data;
                entries = [];
                byEmoji = new Map();
                const showFlags = flagsSupported();
                data.sections.forEach((section) => {
                    section.entries = [];
                    section.emojis.forEach(([template, names]) => {
                        const entry = {
                            template,
                            emoji: template.replaceAll(TONE_MARK, ''),
                            names,
                            name: names[0],
                            lower: names.map((name) => name.toLowerCase().replace('.', '')),
                            section: section.id,
                            sectionTitle: section.title,
                            tones: template.includes(TONE_MARK),
                            flag: isCountryFlag(template),
                        };
                        entry.drawable = showFlags || !entry.flag;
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

    /** The emoji of an entry with a skin tone (0 = none … 5 = dark). */
    function render(entry, tone = 0) {
        return entry.template.replaceAll(TONE_MARK, entry.tones ? TONES[tone] || '' : '');
    }

    /**
     * Searches like the add-on: a name matches when it contains the query (or the query contains it);
     * names equal to the query come first. Returns [{entry, matched}] or null when the query is too short.
     */
    function search(value, limit = Infinity) {
        const query = String(value).toLowerCase().replace('.', '').replace('’', "'").replace('“', '"').replace('”', '"').trim();
        if (query.replace(/\s/g, '').length < 2) return null;
        const equal = [];
        const similar = [];
        for (const entry of entries) {
            for (let i = 0; i < entry.lower.length; i++) {
                const name = entry.lower[i];
                if (name.includes(query) || query.includes(name)) {
                    (name === query ? equal : similar).push({entry, matched: entry.names[i]});
                    break;
                }
            }
        }
        const results = equal.concat(similar);
        return limit < results.length ? results.slice(0, limit) : results;
    }

    function find(emoji) {
        return byEmoji.get(keyOf(emoji)) || null;
    }

    /** "U+1F600 U+FE0F" for an emoji. */
    function codepoints(emoji) {
        return Array.from(emoji).map((char) => 'U+' + char.codePointAt(0).toString(16).toUpperCase().padStart(4, '0')).join(' ');
    }

    function isCountryFlag(emoji) {
        const first = emoji.codePointAt(0);
        return (first >= 0x1F1E6 && first <= 0x1F1FF) || (first === 0x1F3F4 && emoji.length > 4 && emoji.codePointAt(2) >= 0xE0000);
    }

    /** Some systems (Windows) have no country flags in their emoji font: they would show as two letters. */
    let flagSupport = null;
    function flagsSupported() {
        if (flagSupport !== null) return flagSupport;
        try {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 24;
            const context = canvas.getContext('2d', {willReadFrequently: true});
            context.textBaseline = 'top';
            context.font = '18px "Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif';
            context.fillStyle = '#000';
            context.fillText('🇮🇹', 0, 2);
            const pixels = context.getImageData(0, 0, 24, 24).data;
            flagSupport = false;
            for (let i = 0; i < pixels.length; i += 4) {
                // letters are drawn black: any coloured pixel means a real flag
                if (pixels[i + 3] > 0 && (pixels[i] > 40 || pixels[i + 1] > 40 || pixels[i + 2] > 40)) {
                    flagSupport = true;
                    break;
                }
            }
        } catch (error) {
            flagSupport = true;
        }
        return flagSupport;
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
        flagsSupported,
        get data() { return dataset; },
        get entries() { return entries; },
    };
})();
