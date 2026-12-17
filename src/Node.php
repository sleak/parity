<?php

namespace Sleak\Parity;

use Sleak\Parity\Builders\AttrBuilder;
use Sleak\Parity\Builders\ConditionBuilder;
use Sleak\Parity\Builders\EmbedBuilder;
use Sleak\Parity\Builders\InteractionBuilder;
use Sleak\Parity\Builders\MatchBuilder;
use Sleak\Parity\Builders\StyleBuilder;
use Sleak\Parity\Exceptions\SchemaException;
use Sleak\Parity\Schema\Version;

/**
 * Fluent schema node builder.
 *
 * @method static static make(string $key, ?string $tag = 'div')
 * @method \Sleak\Parity\Builders\InteractionBuilder interaction(string $contract, string $name)
 * @method $this participates(string $role, string $interaction, ?string $value = null)
 */
class Node
{
    private const NO_VALUE = "\0parity.no_value";

    protected ?string $key = null;

    protected ?string $tag = 'div';

    protected bool $isFragment = false;

    protected ?string $slotName = null;

    protected bool $isDefaultSlot = false;

    /** @var list<array<string, mixed>> */
    protected array $classRules = [];

    /** @var list<array<string, mixed>> */
    protected array $matches = [];

    /** @var list<array<string, mixed>> */
    protected array $attributes = [];

    /** @var list<array<string, mixed>> */
    protected array $styles = [];

    protected ?array $visibleWhen = null;

    protected ?array $hiddenWhen = null;

    /** @var array{value: string, domain: string|null}|null */
    protected ?array $textConfig = null;

    protected ?array $richTextConfig = null;

    /** @var array<string, mixed>|null */
    protected ?array $componentConfig = null;

    /** @var list<array<string, mixed>> */
    protected array $interactions = [];

    /** @var array<string, mixed>|null */
    protected ?array $participation = null;

    /** @var list<Node> */
    protected array $childrenNodes = [];

    /** @var list<string> */
    protected array $openBuilders = [];

    public static function make(string $key, ?string $tag = 'div'): static
    {
        $node = new static;
        $node->key = $key;
        $node->tag = $tag;

        return $node;
    }

    public function registerOpenBuilder(string $name): void
    {
        $this->openBuilders[] = $name;
    }

    public function clearOpenBuilder(string $name): void
    {
        $index = array_search($name, $this->openBuilders, true);

        if ($index !== false) {
            array_splice($this->openBuilders, $index, 1);
        }
    }

    /**
     * @return $this
     */
    public function fragment(bool $enabled = true): static
    {
        $this->isFragment = $enabled;

        if ($enabled) {
            $this->tag = null;
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function classes(string $classes): static
    {
        return $this->pushClassRule($classes);
    }

    public function when(string $prop, mixed $value = null): static
    {
        $lastIndex = count($this->classRules) - 1;

        if ($lastIndex < 0) {
            throw new \RuntimeException('Call a class rule method before when().');
        }

        $this->classRules[$lastIndex]['condition'] = $value === null
            ? ConditionBuilder::truthy($prop)->toArray()
            : ConditionBuilder::equals($prop, $value)->toArray();

        return $this;
    }

    public function unless(string $prop, mixed $value = null): static
    {
        $lastIndex = count($this->classRules) - 1;

        if ($lastIndex < 0) {
            throw new \RuntimeException('Call a class rule method before unless().');
        }

        $this->classRules[$lastIndex]['condition'] = $value === null
            ? ['prop' => $prop, 'operator' => 'falsy']
            : ConditionBuilder::notEquals($prop, $value)->toArray();

        return $this;
    }

    public function token(string $group, string $name): static
    {
        return $this->pushClassRule('', mode: 'token', tokenGroup: $group, token: $name);
    }

    public function element(string $name): static
    {
        $this->classRules[] = [
            'classes' => '',
            'condition' => null,
            'mode' => 'element',
            'element' => $name,
        ];

        return $this;
    }

    /**
     * @param  string|list<string>  $source
     */
    public function modifier(
        string|array $source,
        ?string $as = null,
        ?string $breakpoint = null,
        mixed $value = self::NO_VALUE,
    ): static {
        $rule = [
            'classes' => '',
            'condition' => null,
            'mode' => 'modifier',
            'source' => $source,
            'as' => $as ?? (is_string($source) ? $source : null),
            'breakpoint' => $breakpoint,
        ];

        if ($value !== self::NO_VALUE) {
            $rule['value'] = $value;
        }

        $this->classRules[] = $rule;

        return $this;
    }

    /**
     * @param  string|list<string>  $source
     */
    public function variant(
        string|array $source,
        ?string $breakpoint = null,
        mixed $value = self::NO_VALUE,
    ): static {
        $rule = [
            'classes' => '',
            'condition' => null,
            'mode' => 'variant',
            'source' => $source,
            'breakpoint' => $breakpoint,
        ];

        if ($value !== self::NO_VALUE) {
            $rule['value'] = $value;
        }

        $this->classRules[] = $rule;

        return $this;
    }

    public function is(string $name, ?string $source = null): static
    {
        $this->classRules[] = [
            'classes' => '',
            'condition' => null,
            'mode' => 'state',
            'state' => 'is',
            'stateName' => $name,
            'source' => $source ?? $name,
        ];

        return $this;
    }

    public function has(string $name, ?string $source = null): static
    {
        $this->classRules[] = [
            'classes' => '',
            'condition' => null,
            'mode' => 'state',
            'state' => 'has',
            'stateName' => $name,
            'source' => $source ?? $name,
        ];

        return $this;
    }

    public function match(string ...$props): MatchBuilder
    {
        return new MatchBuilder($this, $props);
    }

    public function attr(string $name, mixed $value = null): AttrBuilder
    {
        return new AttrBuilder($this, $name, $value);
    }

    public function uniqueId(string $name): static
    {
        $this->pushAttribute([
            'name' => 'id',
            'value' => null,
            'source' => null,
            'cast' => 'string',
            'default' => null,
            'uniqueId' => $name,
            'idRef' => null,
            'condition' => null,
        ]);

        return $this;
    }

    /**
     * Declare a semantic interaction owned by this element.
     */
    public function interaction(string $contract, string $name): InteractionBuilder
    {
        return new InteractionBuilder($this, $contract, $name);
    }

    /**
     * Mark this element as a participant in an interaction.
     *
     * The value argument is the prop whose scalar value becomes data-parity-value.
     *
     * @return $this
     */
    public function participates(string $role, string $interaction, ?string $value = null): static
    {
        $this->participation = [
            'role' => $role,
            'for' => $interaction,
            'value' => $value,
        ];

        return $this;
    }

    /**
     * @param  array<string, mixed>  $interaction
     */
    public function pushInteraction(array $interaction): void
    {
        $this->interactions[] = $interaction;
    }

    /**
     * @deprecated 1.2 Use interaction() contracts. Removed in a later release.
     */
    public function xData(string $expression): static
    {
        return $this->alpineAttr('x-data', $expression);
    }

    /**
     * @deprecated 1.2 Use interaction() contracts. Removed in a later release.
     */
    public function xInit(string $expression): static
    {
        return $this->alpineAttr('x-init', $expression);
    }

    /**
     * @deprecated 1.2 Use interaction() contracts. Removed in a later release.
     */
    public function xShow(string $expression): static
    {
        return $this->alpineAttr('x-show', $expression);
    }

    /**
     * @deprecated 1.2 Use interaction() contracts. Removed in a later release.
     */
    public function xCloak(): static
    {
        return $this->alpineAttr('x-cloak', true);
    }

    /**
     * @deprecated 1.2 Use interaction() contracts. Removed in a later release.
     */
    public function xOn(string $event, string $expression): static
    {
        return $this->alpineAttr('x-on:'.$event, $expression);
    }

    /**
     * @deprecated 1.2 Use interaction() contracts. Removed in a later release.
     */
    public function xBind(string $attribute, string $expression): static
    {
        return $this->alpineAttr('x-bind:'.$attribute, $expression);
    }

    public function attrs(array $attributes): static
    {
        foreach ($attributes as $name => $value) {
            $this->pushAttribute([
                'name' => $name,
                'value' => $value,
                'source' => null,
                'cast' => 'string',
                'default' => null,
                'uniqueId' => null,
                'idRef' => null,
                'condition' => null,
            ]);
        }

        return $this;
    }

    protected function alpineAttr(string $name, mixed $value): static
    {
        $this->pushAttribute([
            'name' => $name,
            'value' => $value,
            'source' => null,
            'cast' => 'string',
            'default' => null,
            'uniqueId' => null,
            'idRef' => null,
            'condition' => null,
        ]);

        return $this;
    }

    public function style(string $property): StyleBuilder
    {
        return new StyleBuilder($this, $property);
    }

    /**
     * Render the node only when the condition holds: a prop name (truthy), a
     * ConditionBuilder, or a condition array such as ConditionBuilder::any([...]).
     *
     * @param  string|ConditionBuilder|array<string, mixed>  $condition
     */
    public function visible(string|ConditionBuilder|array $condition): static
    {
        $this->visibleWhen = $this->conditionFrom($condition);

        return $this;
    }

    /**
     * Skip the node when the condition holds. Takes the same forms as visible().
     *
     * @param  string|ConditionBuilder|array<string, mixed>  $condition
     */
    public function hidden(string|ConditionBuilder|array $condition): static
    {
        $this->hiddenWhen = $this->conditionFrom($condition);

        return $this;
    }

    /**
     * @param  string|ConditionBuilder|array<string, mixed>  $condition
     * @return array<string, mixed>
     */
    protected function conditionFrom(string|ConditionBuilder|array $condition): array
    {
        return match (true) {
            is_string($condition) => ConditionBuilder::truthy($condition)->toArray(),
            $condition instanceof ConditionBuilder => $condition->toArray(),
            default => $condition,
        };
    }

    /**
     * Output a fixed string, the same in every instance and not editable in the editor.
     * It is translated when it renders, with the text domain given ('default' when null).
     */
    public function text(string $text, ?string $domain = null): static
    {
        $this->textConfig = [
            'value' => $text,
            'domain' => $domain,
        ];

        return $this;
    }

    public function richText(string $prop, ?string $placeholder = null, array $allowedFormats = []): static
    {
        $this->richTextConfig = [
            'prop' => $prop,
            'placeholder' => $placeholder,
            'allowedFormats' => $allowedFormats,
        ];

        return $this;
    }

    /**
     * Mark this node as a slot holder.
     *
     * @param  string|null  $name  Null for the default slot; a string for a named slot.
     * @return $this
     */
    public function slot(?string $name = null): static
    {
        if ($name === null) {
            $this->isDefaultSlot = true;
            $this->slotName = null;
        } else {
            $this->slotName = $name;
            $this->isDefaultSlot = false;
        }

        return $this;
    }

    /**
     * Embed a nested component (static ref or prop-mapped).
     */
    public function component(?string $ref = null): EmbedBuilder
    {
        return new EmbedBuilder($this, $ref);
    }

    /**
     * @param  array<string, mixed>  $component
     */
    public function setComponent(array $component): void
    {
        $this->componentConfig = $component;
    }

    /** @param list<Node> $children */
    public function children(array $children): static
    {
        $this->childrenNodes = $children;

        return $this;
    }

    public function preset(string $name, ?string $as = null, ?array $condition = null): static
    {
        $this->matches[] = [
            'props' => [$as ?? $name],
            'preset' => $name,
            'condition' => $condition,
        ];

        return $this;
    }

    public function toSchema(): array
    {
        if ($this->openBuilders !== []) {
            throw new SchemaException(
                'Unclosed builder(s): '.implode(', ', array_unique($this->openBuilders)).'. Call end() before toSchema().'
            );
        }

        $schema = [
            'schemaVersion' => Version::CURRENT,
            'key' => $this->key,
            'fragment' => $this->isFragment,
            'tag' => $this->tag,
            'classRules' => $this->classRules,
            'matches' => $this->matches,
            'attributes' => $this->attributes,
            'styles' => $this->styles,
        ];

        if ($this->interactions !== []) {
            $schema['interactions'] = $this->interactions;
        }

        if ($this->participation !== null) {
            $schema['interaction'] = $this->participation;
        }

        if ($this->slotName !== null || $this->isDefaultSlot) {
            $schema['slot'] = [
                'name' => $this->slotName,
                'default' => $this->isDefaultSlot,
            ];
        }

        if ($this->visibleWhen !== null) {
            $schema['visible'] = $this->visibleWhen;
        }

        if ($this->hiddenWhen !== null) {
            $schema['hidden'] = $this->hiddenWhen;
        }

        if ($this->textConfig !== null && $this->richTextConfig !== null) {
            throw new SchemaException("Node '{$this->key}' has both text() and richText(). Use one.");
        }

        if ($this->richTextConfig !== null) {
            $schema['richText'] = $this->richTextConfig;
        }

        if ($this->textConfig !== null) {
            $schema['text'] = $this->textConfig;
        }

        if ($this->componentConfig !== null) {
            $component = [];

            if ($this->componentConfig['ref'] !== null) {
                $component['ref'] = $this->componentConfig['ref'];
            }

            if ($this->componentConfig['from'] !== null) {
                $component['from'] = $this->componentConfig['from'];
                $component['map'] = $this->componentConfig['map'];
            }

            if ($this->componentConfig['class'] !== null) {
                $component['class'] = $this->componentConfig['class'];
            }

            if ($this->componentConfig['props'] !== []) {
                $component['props'] = $this->componentConfig['props'];
            }

            if ($component !== []) {
                $schema['component'] = $component;
            }
        }

        if ($this->interactions !== []) {
            $schema['interactions'] = $this->interactions;
        }

        if ($this->participation !== null) {
            $schema['interaction'] = $this->participation;
        }

        if ($this->childrenNodes !== []) {
            $schema['children'] = [];

            foreach ($this->childrenNodes as $child) {
                $childSchema = $child->toSchema();
                $schema['children'][$childSchema['key']] = $childSchema;
            }
        }

        return $schema;
    }

    protected function pushClassRule(
        string $classes,
        ?string $mode = null,
        ?string $tokenGroup = null,
        ?string $token = null,
    ): static {
        $rule = ['classes' => $classes, 'condition' => null];

        if ($mode === 'token') {
            $rule['mode'] = 'token';
            $rule['tokenGroup'] = $tokenGroup;
            $rule['token'] = $token;
        }

        $this->classRules[] = $rule;

        return $this;
    }

    public function pushMatch(array $match): void
    {
        $this->matches[] = $match;
    }

    public function pushAttribute(array $attribute): void
    {
        $this->attributes[] = $attribute;
    }

    public function pushStyle(array $style): void
    {
        $this->styles[] = $style;
    }
}
