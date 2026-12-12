const interactive = [
    'a', 'button', 'input', 'select', 'textarea', 'label', 'summary',
    '[contenteditable]:not([contenteditable="false"])',
    '[role="button"]', '[role="link"]', '[role="checkbox"]', '[role="switch"]',
    '[role="menuitem"]', '[role="combobox"]', '[role="radio"]', '[role="textbox"]',
].join(',');

function handleDetailRowClick(event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey ||
        event.shiftKey || event.altKey || !(event.target instanceof Element)) {
        return;
    }

    const row = event.target.closest('[data-detail-row]');
    if (!row || event.target.closest(interactive)) {
        return;
    }

    const selection = window.getSelection();
    if (selection && !selection.isCollapsed && selection.containsNode(row, true)) {
        return;
    }

    row.querySelector('a[data-detail-link]')?.click();
}

document.addEventListener('click', handleDetailRowClick);
