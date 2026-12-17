import { beforeEach, describe, expect, it } from 'vitest';
import { SchemaRenderer } from './schemaRenderer.js';

beforeEach(() => {
    globalThis.parity = {
        config: {
            tokens: {
                gap: { md: 'gap-4' },
            },
            classes: {
                strategy: 'tailwind',
            },
        },
    };
});

describe('SchemaRenderer conditions', () => {
    it('evaluates any and all compound conditions', () => {
        const schema = {
            schemaVersion: '1.0',
            name: 'demo',
            classRules: [
                { classes: 'base', condition: null },
                {
                    classes: 'any-hit',
                    condition: {
                        operator: 'any',
                        conditions: [
                            { prop: 'arrow', operator: 'truthy' },
                            { prop: 'icon', operator: 'truthy' },
                        ],
                    },
                },
                {
                    classes: 'all-hit',
                    condition: {
                        operator: 'all',
                        conditions: [
                            { prop: 'href', operator: 'truthy' },
                            { prop: 'external', operator: 'falsy' },
                        ],
                    },
                },
            ],
        };

        const attrs = new SchemaRenderer('demo', {
            arrow: true,
            icon: false,
            href: 'https://example.com',
            external: false,
        }, schema).renderComponentAttributes();

        expect(attrs.className).toContain('any-hit');
        expect(attrs.className).toContain('all-hit');
    });

    it('applies bem and kebab naming modes', () => {
        globalThis.parity = {
            config: {
                classes: { strategy: 'passthrough' },
                bem: {
                    categories: {
                        component: 'c-',
                        object: 'o-',
                        organizer: 'o-',
                        module: 'm-',
                        utility: 'u-',
                    },
                    element: '__',
                    modifier: '--',
                    breakpoint: '@',
                },
                variant: { element: '-', join: '-', format: 'kebab' },
                state: { is: 'is-', has: 'has-' },
            },
        };

        const schema = {
            schemaVersion: '1.0',
            name: 'status-badge',
            block: 'badge',
            category: 'component',
            classRules: [
                { mode: 'modifier', source: 'pill', as: 'pill', classes: '', condition: null },
                { mode: 'modifier', source: 'size', as: 'size', classes: '', condition: null },
                { mode: 'state', state: 'is', stateName: 'active', source: 'active', classes: '', condition: null },
            ],
            children: {
                content: {
                    tag: 'span',
                    classRules: [
                        { mode: 'element', element: 'label', classes: '', condition: null },
                        { mode: 'modifier', source: 'size', as: 'size', classes: '', condition: null },
                    ],
                    slot: { name: null, default: true },
                },
            },
        };

        const renderer = new SchemaRenderer('status-badge', {
            pill: true,
            size: 'md',
            active: true,
        }, schema);

        expect(renderer.renderComponentAttributes().className).toContain('c-badge');
        expect(renderer.renderComponentAttributes().className).toContain('c-badge--pill');
        expect(renderer.renderComponentAttributes().className).toContain('is-active');
        expect(renderer.renderStructure().content.attributes.className).toBe('c-badge__label c-badge__label--size-md');
    });

    it('skips the classes field on naming modes and ignores unknown modes', () => {
        const schema = {
            schemaVersion: '1.0',
            name: 'demo',
            classRules: [
                { classes: 'keep', condition: null },
                { mode: 'element', element: 'header', classes: 'skip-me', condition: null },
                { mode: 'token', tokenGroup: 'gap', token: 'md', classes: '', condition: null },
                { mode: 'future-mode', classes: 'also-skip', condition: null },
            ],
        };

        const attrs = new SchemaRenderer('demo', {}, schema).renderComponentAttributes();

        expect(attrs.className).toContain('keep');
        expect(attrs.className).toContain('gap-4');
        expect(attrs.className).not.toContain('skip-me');
        expect(attrs.className).not.toContain('also-skip');
    });

    it('applies attr and style match outcomes', () => {
        const schema = {
            schemaVersion: '1.0',
            name: 'demo',
            matches: [
                {
                    props: ['state'],
                    cases: [
                        {
                            values: ['disabled'],
                            outcomes: [
                                { type: 'classes', value: 'is-disabled' },
                                { type: 'attr', name: 'disabled', value: true },
                                { type: 'style', property: 'opacity', value: '0.5' },
                            ],
                        },
                    ],
                    default: [],
                },
            ],
        };

        const attrs = new SchemaRenderer('demo', { state: 'disabled' }, schema).renderComponentAttributes();

        expect(attrs.className).toContain('is-disabled');
        expect(attrs.disabled).toBe(true);
        expect(attrs.style.opacity).toBe('0.5');
    });

    it('evaluates extended operators and unique ids', () => {
        const schema = {
            schemaVersion: '1.0',
            name: 'demo',
            classRules: [
                { classes: 'hit', condition: { prop: 'size', operator: 'in', value: ['sm', 'md'] } },
                { classes: 'empty-hit', condition: { prop: 'note', operator: 'empty' } },
            ],
            children: {
                field: {
                    tag: 'input',
                    attributes: [
                        { name: 'id', uniqueId: 'field' },
                        { name: 'aria-labelledby', idRef: 'label' },
                    ],
                },
                label: {
                    tag: 'label',
                    attributes: [
                        { name: 'id', uniqueId: 'label' },
                        { name: 'for', idRef: 'field' },
                    ],
                },
            },
        };

        const renderer = new SchemaRenderer('demo', {
            instanceId: 'x',
            size: 'md',
            note: '',
        }, schema);

        const attrs = renderer.renderComponentAttributes();
        const structure = renderer.renderStructure();

        expect(attrs.className).toContain('hit');
        expect(attrs.className).toContain('empty-hit');
        expect(structure.field.attributes.id).toBe('parity-x-field');
        expect(structure.label.attributes.for).toBe('parity-x-field');
        expect(structure.field.attributes['aria-labelledby']).toBe('parity-x-label');
    });
});

describe('SchemaRenderer static text and derived props', () => {
    const schema = {
        schemaVersion: '1.0',
        name: 'cta',
        derived: [
            {
                prop: 'isInteractive',
                condition: { prop: 'element', operator: 'in', value: ['a', 'button'] },
                then: true,
                else: false,
            },
            {
                prop: 'tone',
                condition: { prop: 'isInteractive', operator: 'truthy' },
                then: 'action',
                else: 'static',
            },
        ],
        children: {
            hint: {
                tag: 'span',
                text: { value: '(opens in new tab)', domain: 'theme' },
                visible: { prop: 'isInteractive', operator: 'truthy' },
            },
        },
    };

    it('derives props in order and replaces a passed value', () => {
        const props = { element: 'a', isInteractive: false };
        const renderer = new SchemaRenderer('cta', props, schema);

        expect(renderer.props).toMatchObject({ element: 'a', isInteractive: true, tone: 'action' });
        expect(props.isInteractive).toBe(false);
        expect(new SchemaRenderer('cta', { element: 'span' }, schema).props.tone).toBe('static');
    });

    it('renders text nodes from the derived visibility', () => {
        const interactive = new SchemaRenderer('cta', { element: 'button' }, schema).renderStructure();
        const plain = new SchemaRenderer('cta', { element: 'span' }, schema).renderStructure();

        expect(interactive.hint.text).toBe('(opens in new tab)');
        expect(plain.hint).toBeUndefined();
    });
});
