export function selectionId(interaction, role, value) {
    const safe = String(value)
        .toLowerCase()
        .replace(/[^a-z0-9_-]+/g, '-')
        .replace(/^-+|-+$/g, '') || 'item';

    return `parity-${interaction}-${role}-${safe}`;
}

export function isTruthy(value) {
    if (value === true) {
        return true;
    }

    if (value === false || value === null || value === undefined || value === '' || value === 0 || value === '0') {
        return false;
    }

    if (Array.isArray(value) && value.length === 0) {
        return false;
    }

    return Boolean(value);
}

function prop(props, name) {
    if (typeof name !== 'string' || name === '' || !Object.prototype.hasOwnProperty.call(props, name)) {
        return null;
    }

    return props[name];
}

function findInteraction(schema, name) {
    const interactions = schema.interactions ?? [];

    return interactions.find((interaction) => interaction?.name === name) ?? null;
}

function inferContract(role, valueProp) {
    if (role === 'trigger') {
        return 'disclosure';
    }

    if (role === 'option' || role === 'tablist') {
        return 'selection';
    }

    if (role === 'panel') {
        return valueProp ? 'selection' : 'disclosure';
    }

    return null;
}

export function rootAttributes(schema, props) {
    const interaction = (schema.interactions ?? [])[0];

    if (!interaction) {
        return {};
    }

    const attributes = {
        'data-parity-interaction': interaction.contract ?? '',
        'data-parity-name': interaction.name ?? '',
    };

    if (interaction.contract === 'disclosure') {
        const open = isTruthy(prop(props, interaction.state));
        attributes['data-parity-state'] = open ? 'true' : 'false';
        attributes['data-parity-open'] = open ? 'true' : 'false';

        if (interaction.group) {
            attributes['data-parity-group'] = interaction.group;
        }
    }

    if (interaction.contract === 'disclosure-group') {
        const exclusive = isTruthy(prop(props, interaction.mode));
        attributes['data-parity-mode'] = exclusive ? 'exclusive' : 'multiple';
    }

    if (interaction.contract === 'selection') {
        const value = prop(props, interaction.state);
        attributes['data-parity-state'] = value === null || value === undefined ? '' : String(value);
    }

    return attributes;
}

export function participantAttributes(node, componentSchema, props, instanceIds) {
    const participation = node.interaction;

    if (!participation || typeof participation !== 'object') {
        return {};
    }

    const role = participation.role ?? '';
    const interactionName = participation.for ?? '';
    const valueProp = typeof participation.value === 'string' && participation.value !== ''
        ? participation.value
        : null;
    const owned = findInteraction(componentSchema, interactionName);
    const contract = owned?.contract ?? inferContract(role, valueProp);

    if (!contract) {
        return {};
    }

    const stateValue = owned ? prop(props, owned.state) : null;
    const rawValue = valueProp ? prop(props, valueProp) : null;
    const value = rawValue === null || rawValue === undefined ? null : String(rawValue);
    const open = isTruthy(stateValue);
    const selected = value !== null && value !== '' && String(stateValue ?? '') === value;
    const tag = node.tag ?? 'div';
    const attributes = {
        'data-parity-role': role,
        'data-parity-for': interactionName,
    };

    if (contract === 'disclosure') {
        const triggerId = instanceIds.declare(`${interactionName}-trigger`);
        const panelId = instanceIds.declare(`${interactionName}-panel`);

        if (role === 'trigger') {
            attributes.id = triggerId;
            attributes['aria-controls'] = panelId;
            attributes['aria-expanded'] = open ? 'true' : 'false';

            if (tag === 'button') {
                attributes.type = 'button';
            }
        }

        if (role === 'panel') {
            attributes.id = panelId;
            attributes.role = 'region';
            attributes['aria-labelledby'] = triggerId;

            if (!open) {
                attributes.hidden = true;
            }
        }
    }

    if (contract === 'selection' && role === 'tablist') {
        attributes.role = 'tablist';
    }

    if (contract === 'selection' && (role === 'option' || role === 'panel') && value) {
        const optionId = selectionId(interactionName, 'option', value);
        const panelId = selectionId(interactionName, 'panel', value);
        attributes['data-parity-value'] = value;
        attributes.id = role === 'panel' ? panelId : optionId;

        if (role === 'option') {
            attributes.role = 'tab';
            attributes['aria-selected'] = selected ? 'true' : 'false';
            attributes['aria-controls'] = panelId;
            attributes.tabindex = selected ? '0' : '-1';

            if (tag === 'button') {
                attributes.type = 'button';
            }
        }

        if (role === 'panel') {
            attributes.role = 'tabpanel';
            attributes['aria-labelledby'] = optionId;

            if (owned && !selected) {
                attributes.hidden = true;
            }
        }
    }

    return attributes;
}

export function selectionOptionProps(interaction, value, selected) {
    const optionId = selectionId(interaction, 'option', value);
    const panelId = selectionId(interaction, 'panel', value);

    return {
        id: optionId,
        type: 'button',
        role: 'tab',
        'aria-selected': selected ? 'true' : 'false',
        'aria-controls': panelId,
        tabIndex: selected ? 0 : -1,
        'data-parity-role': 'option',
        'data-parity-for': interaction,
        'data-parity-value': String(value),
    };
}

export function selectionTablistProps(interaction) {
    return {
        role: 'tablist',
        'data-parity-role': 'tablist',
        'data-parity-for': interaction,
    };
}
