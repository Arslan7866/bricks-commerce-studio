<?php

declare(strict_types=1);

namespace Bcs\Pricing;

/**
 * Compatibility rules between options.
 *
 * requires: when A is selected, B must also be selected.
 * excludes: when A is selected, B must not be selected.
 */
final class RuleEngine
{
    /** @return list<array{type: string, message: string, group: string, choice: string}> */
    public function violations(array $catalog, Selection $selection): array
    {
        $rules = (array) apply_filters('bcs/compatibility_rules', $catalog['rules'] ?? [], $catalog);
        $violations = [];

        foreach ($rules as $rule) {
            $when = $rule['when'] ?? null;
            if (!is_array($when) || !$selection->has((string) $when['group'], (string) $when['choice'])) {
                continue;
            }

            if ($rule['type'] === 'requires') {
                $needs = $rule['needs'];
                if (!$selection->has((string) $needs['group'], (string) $needs['choice'])) {
                    $violations[] = [
                        'type'    => 'requires',
                        'message' => (string) $rule['message'],
                        'group'   => (string) $needs['group'],
                        'choice'  => (string) $needs['choice'],
                    ];
                }
            } elseif ($rule['type'] === 'excludes') {
                $blocks = $rule['blocks'];
                if ($selection->has((string) $blocks['group'], (string) $blocks['choice'])) {
                    $violations[] = [
                        'type'    => 'excludes',
                        'message' => (string) $rule['message'],
                        'group'   => (string) $blocks['group'],
                        'choice'  => (string) $blocks['choice'],
                    ];
                }
            }
        }

        return $violations;
    }

    /**
     * Choices that cannot be picked given the current selection, keyed by "group:choice".
     * The builder UI uses this to grey out conflicting cards before the user clicks them.
     *
     * @return array<string, string>
     */
    public function blockedChoices(array $catalog, Selection $selection): array
    {
        $blocked = [];
        foreach ($catalog['rules'] ?? [] as $rule) {
            if ($rule['type'] !== 'excludes') {
                continue;
            }
            $when = $rule['when'];
            $blocks = $rule['blocks'];
            if ($selection->has((string) $when['group'], (string) $when['choice'])) {
                $blocked[$blocks['group'] . ':' . $blocks['choice']] = (string) $rule['message'];
            }
            if ($selection->has((string) $blocks['group'], (string) $blocks['choice'])) {
                $blocked[$when['group'] . ':' . $when['choice']] = (string) $rule['message'];
            }
        }
        return $blocked;
    }
}
