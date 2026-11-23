<?php

namespace Sleak\Parity\Builders;

use Sleak\Parity\Node;

final class InteractionBuilder
{
    private ?string $state = null;

    private ?string $group = null;

    private ?string $mode = null;

    public function __construct(
        private readonly Node $node,
        private readonly string $contract,
        private readonly string $name,
    ) {
        $node->registerOpenBuilder('interaction');
    }

    /**
     * Prop that holds the initial open value or selected value.
     */
    public function state(string $prop): self
    {
        $this->state = $prop;

        return $this;
    }

    /**
     * Disclosure group name this disclosure belongs to.
     */
    public function group(string $name): self
    {
        $this->group = $name;

        return $this;
    }

    /**
     * Prop whose truthiness selects exclusive mode on a disclosure group.
     */
    public function mode(string $prop): self
    {
        $this->mode = $prop;

        return $this;
    }

    public function end(): Node
    {
        $this->node->pushInteraction([
            'contract' => $this->contract,
            'name' => $this->name,
            'state' => $this->state,
            'group' => $this->group,
            'mode' => $this->mode,
        ]);
        $this->node->clearOpenBuilder('interaction');

        return $this->node;
    }
}
