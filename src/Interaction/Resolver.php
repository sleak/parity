<?php

namespace Sleak\Parity\Interaction;

use Sleak\Parity\Support\AttributeFactory;
use Sleak\Parity\Support\InstanceIds;

final class Resolver
{
    public function __construct(
        private readonly InstanceIds $ids,
    ) {}

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $props
     */
    public function applyRoot(array $schema, array $props, AttributeFactory $attr): void
    {
        foreach ($this->rootAttributes($schema, $props) as $name => $value) {
            $attr->add($name, $value);
        }

        $this->applyParticipant($schema, $schema, $props, $attr);
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, mixed>  $componentSchema
     * @param  array<string, mixed>  $props
     */
    public function applyNode(array $node, array $componentSchema, array $props, AttributeFactory $attr): void
    {
        foreach ($this->rootAttributes($node, $props) as $name => $value) {
            $attr->add($name, $value);
        }

        $this->applyParticipant($node, $componentSchema, $props, $attr);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    public function rootAttributes(array $schema, array $props): array
    {
        $interactions = $schema['interactions'] ?? [];

        if (! is_array($interactions) || $interactions === []) {
            return [];
        }

        $interaction = $interactions[0];

        if (! is_array($interaction)) {
            return [];
        }

        $contract = (string) ($interaction['contract'] ?? '');
        $name = (string) ($interaction['name'] ?? '');
        $attributes = [
            'data-parity-interaction' => $contract,
            'data-parity-name' => $name,
        ];

        if ($contract === Contracts::DISCLOSURE) {
            $open = $this->truthy($this->prop($props, $interaction['state'] ?? null));
            $attributes['data-parity-state'] = $open ? 'true' : 'false';
            $attributes['data-parity-open'] = $open ? 'true' : 'false';

            if (! empty($interaction['group'])) {
                $attributes['data-parity-group'] = (string) $interaction['group'];
            }
        }

        if ($contract === Contracts::DISCLOSURE_GROUP) {
            $exclusive = $this->truthy($this->prop($props, $interaction['mode'] ?? null));
            $attributes['data-parity-mode'] = $exclusive ? 'exclusive' : 'multiple';
        }

        if ($contract === Contracts::SELECTION) {
            $value = $this->prop($props, $interaction['state'] ?? null);
            $attributes['data-parity-state'] = is_scalar($value) ? (string) $value : '';
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, mixed>  $componentSchema
     * @param  array<string, mixed>  $props
     */
    private function applyParticipant(array $node, array $componentSchema, array $props, AttributeFactory $attr): void
    {
        $participation = $node['interaction'] ?? null;

        if (! is_array($participation)) {
            return;
        }

        $existing = $attr->toArray();

        foreach ($this->participantAttributes($node, $componentSchema, $props) as $name => $value) {
            if ($name === 'type' && array_key_exists('type', $existing)) {
                continue;
            }

            $attr->add($name, $value);
        }
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, mixed>  $componentSchema
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    public function participantAttributes(array $node, array $componentSchema, array $props): array
    {
        $participation = $node['interaction'] ?? null;

        if (! is_array($participation)) {
            return [];
        }

        $role = (string) ($participation['role'] ?? '');
        $for = (string) ($participation['for'] ?? '');
        $valueProp = $participation['value'] ?? null;
        $valueProp = is_string($valueProp) && $valueProp !== '' ? $valueProp : null;
        $owned = $this->findInteraction($componentSchema, $for);
        $contract = is_array($owned)
            ? (string) ($owned['contract'] ?? '')
            : $this->inferContract($role, $valueProp);

        if ($contract === null || $contract === '') {
            return [];
        }

        $stateValue = is_array($owned) ? $this->prop($props, $owned['state'] ?? null) : null;
        $rawValue = $valueProp !== null ? $this->prop($props, $valueProp) : null;
        $value = is_scalar($rawValue) ? (string) $rawValue : null;
        $open = $this->truthy($stateValue);
        $selected = $value !== null && $value !== '' && (string) ($stateValue ?? '') === $value;
        $tag = (string) ($node['tag'] ?? 'div');

        $attributes = [
            'data-parity-role' => $role,
            'data-parity-for' => $for,
        ];

        if ($contract === Contracts::DISCLOSURE) {
            $triggerId = $this->ids->declare($for.'-trigger');
            $panelId = $this->ids->declare($for.'-panel');

            if ($role === 'trigger') {
                $attributes['id'] = $triggerId;
                $attributes['aria-controls'] = $panelId;
                $attributes['aria-expanded'] = $open ? 'true' : 'false';

                if ($tag === 'button') {
                    $attributes['type'] = 'button';
                }
            }

            if ($role === 'panel') {
                $attributes['id'] = $panelId;
                $attributes['role'] = 'region';
                $attributes['aria-labelledby'] = $triggerId;

                if (! $open) {
                    $attributes['hidden'] = true;
                }
            }
        }

        if ($contract === Contracts::SELECTION && $role === 'tablist') {
            $attributes['role'] = 'tablist';
        }

        if ($contract === Contracts::SELECTION && in_array($role, ['option', 'panel'], true) && $value !== null && $value !== '') {
            $optionId = Ids::selection($for, 'option', $value);
            $panelId = Ids::selection($for, 'panel', $value);
            $attributes['data-parity-value'] = $value;
            $attributes['id'] = $role === 'panel' ? $panelId : $optionId;

            if ($role === 'option') {
                $attributes['role'] = 'tab';
                $attributes['aria-selected'] = $selected ? 'true' : 'false';
                $attributes['aria-controls'] = $panelId;
                $attributes['tabindex'] = $selected ? '0' : '-1';

                if ($tag === 'button') {
                    $attributes['type'] = 'button';
                }
            }

            if ($role === 'panel') {
                $attributes['role'] = 'tabpanel';
                $attributes['aria-labelledby'] = $optionId;

                if (is_array($owned) && ! $selected) {
                    $attributes['hidden'] = true;
                }
            }
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>|null
     */
    private function findInteraction(array $schema, string $name): ?array
    {
        foreach ($schema['interactions'] ?? [] as $interaction) {
            if (is_array($interaction) && ($interaction['name'] ?? null) === $name) {
                return $interaction;
            }
        }

        return null;
    }

    private function inferContract(string $role, ?string $valueProp): ?string
    {
        return match ($role) {
            'trigger' => Contracts::DISCLOSURE,
            'option', 'tablist' => Contracts::SELECTION,
            'panel' => $valueProp !== null ? Contracts::SELECTION : Contracts::DISCLOSURE,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function prop(array $props, mixed $name): mixed
    {
        if (! is_string($name) || $name === '' || ! array_key_exists($name, $props)) {
            return null;
        }

        return $props[$name];
    }

    private function truthy(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null || $value === '' || $value === 0 || $value === '0' || $value === []) {
            return false;
        }

        return (bool) $value;
    }
}
