import labels from '../../../../media/languages/editor/ru_RU.json';

/**
 * YOOtheme 5 renders these shared controls outside the source schema. Its Russian
 * dictionary returns "None" and "Dynamic" unchanged, and placeholders skip i18n.
 * Limit the correction to the active SWJProjects controls. Vue can reuse them
 * when switching sources, so restore their original wording on leaving.
 */
export function localizeEditor() {
    const originals = new WeakMap();
    const isSwj = (select) => select.selectedOptions[0]?.text.includes('SWJProjects - ');

    function translate(node, key, active) {
        const value = node[key];
        const original = originals.get(node);
        if (original && value !== labels[original.trim()]) {
            originals.delete(node);
        }
        if (active && Object.hasOwn(labels, value.trim())) {
            originals.set(node, value);
            node[key] = labels[value.trim()];
        } else if (!active && originals.has(node)) {
            node[key] = originals.get(node);
            originals.delete(node);
        }
    }

    function updateText(root, selector, active) {
        for (const element of root.querySelectorAll(selector)) {
            for (const node of element.childNodes) {
                if (node.nodeType === Node.TEXT_NODE) {
                    translate(node, 'nodeValue', active);
                }
            }
        }
    }

    function refresh() {
        for (const option of document.querySelectorAll('.uk-modal-dialog option[value="com_swjprojects.project"]')) {
            const select = option.closest('select');
            updateText(select, 'option[value=""]', isSwj(select));
        }

        for (const tabs of document.querySelectorAll('.yo-sidebar-tabs-content')) {
            const source = tabs.querySelector('option[value="swjDirectory"]')?.closest('select');
            // Before opening the Advanced tab, only the binding itself is mounted.
            const active = source ? isSwj(source) : tabs.textContent.includes('SWJProjects - ');
            updateText(tabs, 'button.uk-button-link, a.uk-select, .uk-dropdown-nav a, .uk-dropdown option[value=""]', active);
            if (source) {
                updateText(source, 'option[value=""]', active);
            }
            for (const input of tabs.querySelectorAll('.uk-dropdown input[placeholder]')) {
                translate(input, 'placeholder', active);
            }
        }
    }

    // Both the sidebar and the template modal are mounted lazily by the Customizer.
    let pending = false;
    const schedule = () => {
        if (!pending) {
            pending = true;
            requestAnimationFrame(() => {
                pending = false;
                refresh();
            });
        }
    };
    new MutationObserver(schedule).observe(document.body, { childList: true, characterData: true, subtree: true });
    document.addEventListener('change', schedule);
    schedule();
}
