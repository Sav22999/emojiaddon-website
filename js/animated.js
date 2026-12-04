/*
 * SavEmojis Color Animated page: a button pauses every animated emoji (and plays them again) by showing its still
 * picture instead; the choice is remembered. Copying an emoji on click is done by script.js ([data-copy-emojis]).
 */
(() => {
    'use strict';

    const toggle = document.querySelector('[data-anim-toggle]');
    if (!toggle) return;
    let S = {};
    try { S = JSON.parse(document.getElementById('ea-data')?.textContent || '{}'); } catch (e) { /* no data */ }
    const pictures = Array.from(document.querySelectorAll('img.tw--animated[data-still]'));
    pictures.forEach((img) => { img.dataset.animated = img.getAttribute('src'); });

    function set(paused) {
        pictures.forEach((img) => {
            const src = paused ? img.dataset.still : img.dataset.animated;
            if (src && img.getAttribute('src') !== src) img.setAttribute('src', src);
        });
        toggle.textContent = paused ? (S.animatedPlay || 'Play') : (S.animatedPause || 'Pause');
        toggle.setAttribute('icon', paused ? 'play' : 'pause');
        toggle.setAttribute('aria-pressed', String(paused));
        try { localStorage.setItem('ea-animations', paused ? 'paused' : 'on'); } catch (e) { /* private mode */ }
    }

    let paused = false;
    try { paused = localStorage.getItem('ea-animations') === 'paused'; } catch (e) { /* private mode */ }
    if (paused) set(true);
    toggle.addEventListener('click', () => { paused = !paused; set(paused); });
})();
