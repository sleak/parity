<?php

namespace Sleak\Parity;

use Sleak\Parity\Builders\ConditionBuilder;
use Sleak\Parity\Schema\SlotCollector;

final class Component extends Node
{
    protected ?string $name = null;

    protected ?array $linkable = null;

    protected ?string $category = null;

    protected ?string $blockName = null;

    /** @var list<array{prop: string, condition: array<string, mixed>, then: mixed, else: mixed}> */
    protected array $derived = [];

    public static function make(string $name, ?string $tag = 'div'): static
    {
        $component = new self;
        $component->name = $name;
        $component->key = $name;
        $component->tag = $tag;

        return $component;
    }

    public function category(string $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function block(string $block): self
    {
        $this->blockName = $block;

        return $this;
    }

    public function linkable(string $prop = 'link', string $tag = 'a'): self
    {
        $this->linkable = [
            'prop' => $prop,
            'tag' => $tag,
        ];

        return $this;
    }

    /**
     * Derive a prop from the others before both runtimes render: `then` when the
     * condition holds, `else` otherwise. Entries apply in order, so a later one can
     * read an earlier one, and a derived prop replaces a passed value of that name.
     *
     * @param  string|ConditionBuilder|array<string, mixed>  $condition
     */
    public function derive(string $prop, string|ConditionBuilder|array $condition, mixed $then = true, mixed $else = false): self
    {
        $this->derived[] = [
            'prop' => $prop,
            'condition' => $this->conditionFrom($condition),
            'then' => $then,
            'else' => $else,
        ];

        return $this;
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        $schema['name'] = $this->name;

        if ($this->derived !== []) {
            $schema['derived'] = $this->derived;
        }

        if ($this->category !== null) {
            $schema['category'] = $this->category;
        }

        if ($this->blockName !== null) {
            $schema['block'] = $this->blockName;
        }

        if ($this->linkable !== null) {
            $schema['linkable'] = $this->linkable;
        }

        $defaultSlot = SlotCollector::defaultSlotPath($schema);

        if ($defaultSlot !== null) {
            $schema['defaultSlot'] = $defaultSlot;
        }

        $schema['namedSlots'] = SlotCollector::collect($schema);

        return $schema;
    }
}
