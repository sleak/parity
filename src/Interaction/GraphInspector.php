<?php

namespace Sleak\Parity\Interaction;

final class GraphInspector
{
    /**
     * @param  array<string, mixed>  $schema
     * @return list<array{level: string, message: string}>
     */
    public static function inspect(array $schema): array
    {
        $issues = [];
        $interactions = [];
        self::collectInteractions($schema, $interactions);
        $names = [];

        foreach ($interactions as $interaction) {
            $contract = (string) ($interaction['contract'] ?? '');
            $name = (string) ($interaction['name'] ?? '');

            if (! in_array($contract, Contracts::ALL, true)) {
                $issues[] = [
                    'level' => 'error',
                    'message' => "Unknown interaction contract \"{$contract}\".",
                ];
            }

            if ($name === '') {
                $issues[] = [
                    'level' => 'error',
                    'message' => 'Interaction is missing a name.',
                ];

                continue;
            }

            if (isset($names[$name])) {
                $issues[] = [
                    'level' => 'error',
                    'message' => "Duplicate interaction name \"{$name}\".",
                ];
            }

            $names[$name] = $contract;
        }

        foreach ($names as $name => $contract) {
            if ($contract !== Contracts::DISCLOSURE) {
                continue;
            }

            $roles = self::rolesFor($schema, $name);

            if (! in_array('trigger', $roles, true)) {
                $issues[] = [
                    'level' => 'error',
                    'message' => "Disclosure \"{$name}\" is missing a trigger.",
                ];
            }

            if (! in_array('panel', $roles, true)) {
                $issues[] = [
                    'level' => 'error',
                    'message' => "Disclosure \"{$name}\" is missing a panel.",
                ];
            }
        }

        self::walkParticipants($schema, $names, $issues);
        self::flagStackedContracts($schema, $issues);

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<array<string, mixed>>  $found
     */
    private static function collectInteractions(array $node, array &$found): void
    {
        foreach ($node['interactions'] ?? [] as $interaction) {
            if (is_array($interaction)) {
                $found[] = $interaction;
            }
        }

        foreach ($node['children'] ?? [] as $child) {
            if (is_array($child)) {
                self::collectInteractions($child, $found);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $node
     * @return list<string>
     */
    private static function rolesFor(array $node, string $name): array
    {
        $roles = [];
        $participation = $node['interaction'] ?? null;

        if (is_array($participation) && ($participation['for'] ?? null) === $name && is_string($participation['role'] ?? null)) {
            $roles[] = $participation['role'];
        }

        foreach ($node['children'] ?? [] as $child) {
            if (is_array($child)) {
                $roles = [...$roles, ...self::rolesFor($child, $name)];
            }
        }

        return $roles;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, string>  $names
     * @param  list<array{level: string, message: string}>  $issues
     */
    private static function walkParticipants(array $node, array $names, array &$issues): void
    {
        foreach ($node['attributes'] ?? [] as $attribute) {
            if (is_array($attribute)) {
                self::flagAlpine((string) ($attribute['name'] ?? ''), $issues);
            }
        }

        foreach ($node['matches'] ?? [] as $match) {
            if (! is_array($match)) {
                continue;
            }

            foreach ($match['cases'] ?? [] as $case) {
                if (! is_array($case)) {
                    continue;
                }

                foreach ($case['outcomes'] ?? [] as $outcome) {
                    if (is_array($outcome) && ($outcome['type'] ?? null) === 'attr') {
                        self::flagAlpine((string) ($outcome['name'] ?? ''), $issues);
                    }
                }
            }
        }

        $participation = $node['interaction'] ?? null;

        if (is_array($participation)) {
            $role = (string) ($participation['role'] ?? '');
            $for = (string) ($participation['for'] ?? '');
            $value = $participation['value'] ?? null;

            if (! in_array($role, Contracts::ROLES, true)) {
                $issues[] = [
                    'level' => 'error',
                    'message' => "Unknown interaction role \"{$role}\".",
                ];
            }

            if ($for === '' || ! isset($names[$for])) {
                $external = in_array($role, ['option', 'tablist'], true)
                    || ($role === 'panel' && is_string($value) && $value !== '');

                if (! $external) {
                    $issues[] = [
                        'level' => 'error',
                        'message' => "Participant \"{$role}\" references unknown interaction \"{$for}\".",
                    ];
                }
            }
        }

        foreach ($node['children'] ?? [] as $child) {
            if (is_array($child)) {
                self::walkParticipants($child, $names, $issues);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<array{level: string, message: string}>  $issues
     */
    private static function flagStackedContracts(array $node, array &$issues): void
    {
        $interactions = $node['interactions'] ?? [];

        if (is_array($interactions) && count($interactions) > 1) {
            $issues[] = [
                'level' => 'error',
                'message' => 'An element declares more than one interaction. Use one contract per element.',
            ];
        }

        foreach ($node['children'] ?? [] as $child) {
            if (is_array($child)) {
                self::flagStackedContracts($child, $issues);
            }
        }
    }

    /**
     * @param  list<array{level: string, message: string}>  $issues
     */
    private static function flagAlpine(string $name, array &$issues): void
    {
        if ($name === '') {
            return;
        }

        $alpine = str_starts_with($name, 'x-') || (str_starts_with($name, ':') && strlen($name) > 1 && ctype_alpha($name[1]));

        if (! $alpine) {
            return;
        }

        $issues[] = [
            'level' => 'warning',
            'message' => "Alpine directive \"{$name}\" is deprecated. Use an interaction contract.",
        ];
    }
}
