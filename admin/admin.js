/*
 * Emoji add-on — admin portal: confirmations, the post editor, the image picker and a few form helpers.
 */
(() => {
    'use strict';

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    /* ---------- "Are you sure?" before a form that deletes ---------- */

    const confirmDialog = $('#admin-confirm');
    let pending = null;
    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1' || !confirmDialog) return;
            event.preventDefault();
            pending = form;
            $('[data-confirm-text]', confirmDialog).textContent = form.dataset.confirm;
            confirmDialog.show();
        });
    });
    $('[data-confirm-yes]', confirmDialog || document)?.addEventListener('click', () => {
        if (!pending) return;
        pending.dataset.confirmed = '1';
        confirmDialog.hide();
        pending.requestSubmit ? pending.requestSubmit() : pending.submit();
    });

    /* ---------- Settings: come back to the tab that was open ---------- */

    const tabs = $('[data-settings-tabs]');
    if (tabs) {
        const field = $('[data-settings-tab]');
        const open = location.hash.replace('#', '');
        const apply = () => {
            if (open && typeof tabs.show === 'function') tabs.show(open);
        };
        customElements.whenDefined('sav-tabs').then(() => requestAnimationFrame(apply));
        if (open) field.value = open;
        tabs.addEventListener('sav-tab-show', (event) => {
            const name = event.detail?.name || '';
            field.value = name;
            if (name) history.replaceState(null, '', '#' + name);
        });
    }

    /* ---------- Events: only the fields of the chosen kind of day ---------- */

    const ruleType = $('[data-rule-type]');
    if (ruleType) {
        const show = () => $$('[data-rule-fields]').forEach((row) => { row.hidden = row.dataset.ruleFields !== (ruleType.value || 'fixed'); });
        ruleType.addEventListener('change', show);
        customElements.whenDefined('sav-radio-group').then(show);
        show();
    }

    /* ---------- Posts ---------- */

    const form = $('[data-post-form]');
    if (!form) return;

    const area = $('[data-editor-area]', form);
    const source = $('[data-editor-source]', form);
    const sourceSwitch = $('[data-source]', form);
    let sourceMode = false;

    // the title of a release follows its version until somebody writes another one
    const version = $('[data-version]', form);
    const title = $('[data-title]', form);
    if (version && title) {
        version.addEventListener('input', () => {
            if (title.value === '' || /^Emoji [0-9.]*$/.test(title.value)) title.value = version.value ? 'Emoji ' + version.value : '';
        });
    }

    document.execCommand?.('defaultParagraphSeparator', false, 'p');

    const sync = () => { if (!sourceMode) source.value = area.innerHTML.trim(); };
    area.addEventListener('input', sync);
    form.addEventListener('submit', sync);

    sourceSwitch?.addEventListener('change', () => {
        sourceMode = !!sourceSwitch.checked;
        if (sourceMode) {
            source.value = area.innerHTML.trim();
        } else {
            area.innerHTML = source.value;
        }
        source.hidden = !sourceMode;
        area.hidden = sourceMode;
        $$('.editor-bar sav-button', form).forEach((button) => { button.disabled = sourceMode; });
    });

    // text pasted from other pages arrives without its styles
    area.addEventListener('paste', (event) => {
        const text = event.clipboardData?.getData('text/plain');
        if (text === undefined || event.clipboardData.types.includes('Files')) return;
        event.preventDefault();
        document.execCommand('insertText', false, text);
    });

    const run = (command, value = null) => {
        area.focus();
        document.execCommand(command, false, value);
        sync();
    };

    $$('[data-cmd]', form).forEach((button) => button.addEventListener('click', () => run(button.dataset.cmd)));
    $$('[data-block]', form).forEach((button) => button.addEventListener('click', () => run('formatBlock', '<' + button.dataset.block + '>')));
    $$('[data-wrap]', form).forEach((button) => button.addEventListener('click', () => {
        const selection = getSelection();
        if (!selection.rangeCount || selection.isCollapsed || !area.contains(selection.anchorNode)) return;
        const element = document.createElement(button.dataset.wrap);
        element.textContent = selection.toString();
        const range = selection.getRangeAt(0);
        range.deleteContents();
        range.insertNode(element);
        selection.collapse(element, 1);
        sync();
    }));

    // keep the selection while a dialog has the focus
    let saved = null;
    const remember = () => {
        const selection = getSelection();
        saved = selection.rangeCount && area.contains(selection.anchorNode) ? selection.getRangeAt(0).cloneRange() : null;
    };
    const restore = () => {
        area.focus();
        if (!saved) return;
        const selection = getSelection();
        selection.removeAllRanges();
        selection.addRange(saved);
    };

    const linkDialog = $('#link-dialog');
    const linkUrl = $('[data-link-url]', linkDialog);
    $('[data-link]', form)?.addEventListener('click', () => {
        remember();
        const anchor = saved?.startContainer?.parentElement?.closest('a');
        linkUrl.value = anchor ? anchor.getAttribute('href') : '';
        linkDialog.show();
    });
    $('[data-link-apply]', linkDialog)?.addEventListener('click', () => {
        const url = linkUrl.value.trim();
        linkDialog.hide();
        restore();
        if (url) run('createLink', url);
    });
    $('[data-link-remove]', linkDialog)?.addEventListener('click', () => {
        linkDialog.hide();
        restore();
        run('unlink');
    });

    /* ---------- Images: for the content and for the cover ---------- */

    const picker = $('#media-picker');
    const pickerList = $('[data-media-list]', picker);
    const cover = $('[data-cover]', form);
    let target = 'content';

    const openPicker = (where) => {
        target = where;
        if (where === 'content') remember();
        pickerList.textContent = 'Loading…';
        picker.show();
        fetch('/admin/media/?json=1', {credentials: 'same-origin'})
            .then((response) => response.json())
            .then((data) => {
                pickerList.textContent = '';
                if (!data.files.length) pickerList.textContent = 'No images yet: upload some in Media.';
                data.files.forEach((file) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'media-pick';
                    const image = document.createElement('img');
                    image.src = file.url;
                    image.alt = '';
                    image.loading = 'lazy';
                    const name = document.createElement('span');
                    name.textContent = file.name;
                    button.append(image, name);
                    button.addEventListener('click', () => choose(file.url));
                    pickerList.append(button);
                });
            })
            .catch(() => { pickerList.textContent = 'The images could not be loaded.'; });
    };

    const choose = (url) => {
        picker.hide();
        if (target === 'cover') {
            cover.value = url;
            return;
        }
        restore();
        const figure = document.createElement('figure');
        const image = document.createElement('img');
        image.src = url;
        image.alt = '';
        figure.append(image);
        const range = getSelection().rangeCount && area.contains(getSelection().anchorNode) ? getSelection().getRangeAt(0) : null;
        // an image is a block of its own: it goes after the paragraph the cursor is in
        let block = range ? (range.startContainer.nodeType === 1 ? range.startContainer : range.startContainer.parentElement) : null;
        while (block && block !== area && block.parentElement !== area) block = block.parentElement;
        if (block && block !== area) block.after(figure);
        else area.append(figure);
        sync();
    };

    $('[data-image]', form)?.addEventListener('click', () => openPicker('content'));
    $('[data-pick-cover]', form)?.addEventListener('click', () => openPicker('cover'));
})();
