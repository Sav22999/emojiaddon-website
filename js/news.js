/*
 * News: infinite scrolling. The next page of cards is loaded when the end of the list comes into view
 * (news/index.php?…&partial=1 returns only the cards); the page numbers stay in the HTML for visitors without
 * JavaScript and for search engines, and are hidden here.
 */
(() => {
    const list = document.querySelector('[data-news-list]');
    if (!list || !list.dataset.next || !('IntersectionObserver' in window)) return;
    const more = document.querySelector('[data-news-more]');
    const pages = document.querySelector('.news-pages');
    if (pages) pages.hidden = true;
    let next = list.dataset.next;
    let busy = false;

    const load = async () => {
        if (busy || !next) return;
        busy = true;
        more.classList.add('is-loading');
        try {
            const response = await fetch(next, {credentials: 'same-origin'});
            if (!response.ok) throw new Error(response.status);
            const html = (await response.text()).trim();
            const page = Number(new URL(next, location.href).searchParams.get('page'));
            if (html) {
                const before = list.children.length;
                list.insertAdjacentHTML('beforeend', html);
                // the new cards fade in like the first ones (script.js); not watched, they would stay transparent
                const added = Array.from(list.children).slice(before);
                if (window.EA?.reveal) window.EA.reveal(added);
                else added.forEach((card) => card.classList.add('is-visible'));
                const total = Number(pages?.querySelector('sav-pagination')?.getAttribute('pages') || page);
                const url = new URL(next, location.href);
                url.searchParams.set('page', String(page + 1));
                next = page < total ? url.pathname + url.search : '';
            } else {
                next = '';
            }
        } catch (error) {
            // something went wrong: give the page numbers back
            next = '';
            if (pages) pages.hidden = false;
        }
        more.classList.remove('is-loading');
        busy = false;
        if (!next) {
            observer.disconnect();
            more.hidden = true;
        } else if (more.getBoundingClientRect().top < innerHeight + 600) {
            load();            // still at the end (a tall screen): the next page right away
        }
    };

    const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) load();
    }, {rootMargin: '600px 0px'});
    observer.observe(more);
    more.hidden = false;       // the watched element stays in the layout until the last page
})();
