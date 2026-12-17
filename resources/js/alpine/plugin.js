import { nextSelectionIndex } from './selection.js';

const bound = new WeakSet();

export function isReactOwned(element) {
    return Boolean(element?.closest?.('[data-parity-owner="react"]'));
}

function participants(root, role, name) {
    return [...root.querySelectorAll(`[data-parity-role="${role}"]`)].filter((element) => {
        return element.getAttribute('data-parity-for') === name && root.contains(element);
    });
}

function prefersReducedMotion() {
    return typeof window !== 'undefined'
        && typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

const DEFAULT_COLLAPSE_DURATION = '200ms';
const DEFAULT_COLLAPSE_EASING = 'ease';

function toMilliseconds(duration) {
    const value = Number.parseFloat(duration);

    if (! Number.isFinite(value)) {
        return null;
    }

    if (duration.endsWith('ms')) {
        return value;
    }

    return duration.endsWith('s') ? value * 1000 : null;
}

/**
 * Collapse timing from --parity-collapse-duration and --parity-collapse-easing
 * on the panel, falling back to 200ms ease.
 */
export function collapseTiming(style) {
    const read = (name) => style?.getPropertyValue?.(name)?.trim() ?? '';
    let duration = read('--parity-collapse-duration');
    let ms = toMilliseconds(duration);

    if (ms === null || ms < 0) {
        duration = DEFAULT_COLLAPSE_DURATION;
        ms = toMilliseconds(duration);
    }

    return {
        duration,
        easing: read('--parity-collapse-easing') || DEFAULT_COLLAPSE_EASING,
        ms,
    };
}

function setPanelVisibility(panel, open, animate) {
    const collapse = panel.hasAttribute('data-parity-collapse');
    const timing = collapse && animate && ! prefersReducedMotion()
        ? collapseTiming(window.getComputedStyle(panel))
        : null;

    if (! timing || timing.ms === 0) {
        panel.hidden = ! open;
        panel.style.height = '';
        panel.style.overflow = '';
        panel.style.transition = '';

        return;
    }

    const transition = `height ${timing.duration} ${timing.easing}`;

    const finish = (callback) => {
        let finished = false;
        let timer = null;

        const done = (event) => {
            if (event && (event.target !== panel || event.propertyName !== 'height')) {
                return;
            }

            if (finished) {
                return;
            }

            finished = true;
            clearTimeout(timer);
            panel.removeEventListener('transitionend', done);
            callback();
        };

        panel.addEventListener('transitionend', done);
        // transitionend does not fire when the transition is cancelled or never starts.
        timer = setTimeout(() => done(), timing.ms + 50);
    };

    if (open) {
        panel.hidden = false;
        const target = panel.scrollHeight;
        panel.style.overflow = 'hidden';
        panel.style.height = '0px';

        requestAnimationFrame(() => {
            panel.style.transition = transition;
            panel.style.height = `${target}px`;
            finish(() => {
                panel.style.height = '';
                panel.style.overflow = '';
                panel.style.transition = '';
            });
        });

        return;
    }

    panel.style.overflow = 'hidden';
    panel.style.height = `${panel.scrollHeight}px`;

    requestAnimationFrame(() => {
        panel.style.transition = transition;
        panel.style.height = '0px';
        finish(() => {
            panel.hidden = true;
            panel.style.height = '';
            panel.style.overflow = '';
            panel.style.transition = '';
        });
    });
}

function applyOptionClass(option, selected) {
    const active = option.getAttribute('data-parity-class-selected');
    const idle = option.getAttribute('data-parity-class-idle');

    if (! active || ! idle) {
        return;
    }

    option.className = selected ? active : idle;
}

function initDisclosure(root) {
    const name = root.getAttribute('data-parity-name');
    const trigger = participants(root, 'trigger', name)[0] ?? null;
    const panel = participants(root, 'panel', name)[0] ?? null;
    let open = root.getAttribute('data-parity-state') === 'true';

    const setOpen = (next, source, animate) => {
        open = next;
        root.setAttribute('data-parity-state', open ? 'true' : 'false');
        root.setAttribute('data-parity-open', open ? 'true' : 'false');
        root.classList.toggle('is-open', open);

        if (trigger) {
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        if (panel) {
            setPanelVisibility(panel, open, animate);
        }

        if (source !== 'group') {
            root.dispatchEvent(new CustomEvent('parity:disclosure', {
                bubbles: true,
                detail: { name, open, root },
            }));
        }
    };

    trigger?.addEventListener('click', (event) => {
        event.preventDefault();
        setOpen(! open, 'click', true);
    });

    root.addEventListener('parity:close', (event) => {
        if (open) {
            setOpen(false, 'group', event.detail?.animate !== false);
        }
    });

    setOpen(open, 'init', false);
}

function disclosuresIn(root) {
    const name = root.getAttribute('data-parity-name');

    return [...root.querySelectorAll('[data-parity-interaction="disclosure"]')].filter((element) => {
        return element.getAttribute('data-parity-group') === name && root.contains(element);
    });
}

function initDisclosureGroup(root) {
    if (root.getAttribute('data-parity-mode') !== 'exclusive') {
        return;
    }

    root.addEventListener('parity:disclosure', (event) => {
        if (! event.detail?.open || event.detail.root === root) {
            return;
        }

        disclosuresIn(root).forEach((item) => {
            if (item === event.detail.root) {
                return;
            }

            item.dispatchEvent(new CustomEvent('parity:close'));
        });
    });

    const open = disclosuresIn(root).filter((item) => item.getAttribute('data-parity-open') === 'true');

    open.slice(0, -1).forEach((item) => {
        item.dispatchEvent(new CustomEvent('parity:close', { detail: { animate: false } }));
    });
}

function initSelection(root) {
    const name = root.getAttribute('data-parity-name');
    let value = root.getAttribute('data-parity-state') || '';

    const options = () => participants(root, 'option', name);
    const panels = () => participants(root, 'panel', name);

    const select = (next, focus = false) => {
        value = next ?? '';
        root.setAttribute('data-parity-state', value);

        options().forEach((option) => {
            const selected = option.getAttribute('data-parity-value') === value;
            option.setAttribute('aria-selected', selected ? 'true' : 'false');
            option.tabIndex = selected ? 0 : -1;
            applyOptionClass(option, selected);
        });

        panels().forEach((panel) => {
            panel.hidden = panel.getAttribute('data-parity-value') !== value;
        });

        if (focus) {
            options().find((option) => option.getAttribute('data-parity-value') === value)?.focus();
        }
    };

    root.addEventListener('click', (event) => {
        const option = event.target?.closest?.('[data-parity-role="option"]');

        if (! option || option.getAttribute('data-parity-for') !== name || ! root.contains(option)) {
            return;
        }

        select(option.getAttribute('data-parity-value'));
    });

    root.addEventListener('keydown', (event) => {
        if (event.target?.closest?.('[contenteditable="true"]')) {
            return;
        }

        const option = event.target?.closest?.('[data-parity-role="option"]');

        if (! option || ! root.contains(option)) {
            return;
        }

        const list = options();
        const nextIndex = nextSelectionIndex(list.indexOf(option), list.length, event.key);

        if (nextIndex === null) {
            return;
        }

        event.preventDefault();
        select(list[nextIndex].getAttribute('data-parity-value'), true);
    });

    if (! value && options()[0]) {
        value = options()[0].getAttribute('data-parity-value') || '';
    }

    select(value);
    root.setAttribute('data-parity-ready', 'true');
}

function bootElement(element) {
    if (! element?.getAttribute || bound.has(element) || isReactOwned(element)) {
        return;
    }

    const contract = element.getAttribute('data-parity-interaction');

    if (! contract) {
        return;
    }

    bound.add(element);

    if (contract === 'disclosure') {
        initDisclosure(element);
    }

    if (contract === 'disclosure-group') {
        initDisclosureGroup(element);
    }

    if (contract === 'selection') {
        initSelection(element);
    }
}

export function bootParityInteractions(root = document) {
    const elements = [];

    if (typeof Element !== 'undefined' && root instanceof Element && root.matches?.('[data-parity-interaction]')) {
        elements.push(root);
    }

    root.querySelectorAll?.('[data-parity-interaction]').forEach((element) => {
        elements.push(element);
    });

    elements.forEach((element) => {
        if (element.getAttribute('data-parity-interaction') !== 'disclosure-group') {
            bootElement(element);
        }
    });

    elements.forEach((element) => {
        if (element.getAttribute('data-parity-interaction') === 'disclosure-group') {
            bootElement(element);
        }
    });
}

function observe(root) {
    if (typeof MutationObserver === 'undefined' || root.nodeType === undefined) {
        return;
    }

    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof Element) {
                    bootParityInteractions(node);
                }
            });
        });
    });

    observer.observe(root, { childList: true, subtree: true });
}

/**
 * Alpine plugin. Frontend boot registers it. React roots carry
 * data-parity-owner="react" and are left to the editor driver.
 *
 * @param {unknown} _Alpine
 */
export function parityInteractions(_Alpine) {
    const start = () => {
        bootParityInteractions(document);

        if (document.documentElement) {
            observe(document.documentElement);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        queueMicrotask(start);
    }
}
