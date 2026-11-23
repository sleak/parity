import { useCallback } from '@wordpress/element';
import { isTruthy, selectionId } from './interactionResolver.js';

function findInteraction(component, contract) {
    const config = (typeof window !== 'undefined' && window.parity?.config?.[component]) || {};
    const interactions = Array.isArray(config.interactions) ? config.interactions : [];

    return interactions.find((item) => item?.contract === contract) ?? null;
}

export function useDisclosure({
    component,
    attributes = {},
    setAttributes,
    exclusive = false,
    siblingClientIds = [],
    updateBlockAttributes = null,
}) {
    const interaction = findInteraction(component, 'disclosure');
    const prop = interaction?.state || 'open';
    const open = isTruthy(attributes[prop]);

    const setOpen = useCallback((next) => {
        setAttributes({ [prop]: next });

        if (next && exclusive && typeof updateBlockAttributes === 'function') {
            siblingClientIds.forEach((id) => {
                updateBlockAttributes(id, { [prop]: false });
            });
        }
    }, [prop, exclusive, siblingClientIds, setAttributes, updateBlockAttributes]);

    const toggle = useCallback(() => {
        setOpen(! open);
    }, [open, setOpen]);

    return { open, prop, setOpen, toggle };
}

export function useSelection({
    component,
    attributes = {},
    setAttributes,
}) {
    const interaction = findInteraction(component, 'selection');
    const prop = interaction?.state || 'value';
    const name = interaction?.name || component || 'selection';
    const value = attributes[prop] == null ? '' : String(attributes[prop]);

    const select = useCallback((next) => {
        setAttributes({ [prop]: next });
    }, [prop, setAttributes]);

    const optionProps = useCallback((optionValue) => {
        const selected = String(optionValue) === value;

        return {
            id: selectionId(name, 'option', optionValue),
            role: 'tab',
            type: 'button',
            'aria-selected': selected ? 'true' : 'false',
            'aria-controls': selectionId(name, 'panel', optionValue),
            tabIndex: selected ? 0 : -1,
            'data-parity-role': 'option',
            'data-parity-for': name,
            'data-parity-value': String(optionValue),
        };
    }, [name, value]);

    return { value, prop, name, select, optionProps };
}
