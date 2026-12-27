<?php

declare(strict_types=1);

namespace Bcs\Pricing;

use Bcs\Catalog;

/**
 * Normalised customer selection. Unknown groups and choices are dropped,
 * single-choice groups keep one value, multi groups keep a sorted unique list.
 */
final class Selection
{
    /** @param array<string, string|list<string>> $options */
    private function __construct(
        public readonly array $options,
        public readonly int $quantity,
    ) {
    }

    public static function fromInput(array $catalog, array $input, int $minQty = 1, int $maxQty = 500): self
    {
        $raw = is_array($input['options'] ?? null) ? $input['options'] : [];
        $options = [];

        foreach ($catalog['groups'] as $group) {
            $id = $group['id'];
            $value = $raw[$id] ?? ($group['default'] ?? null);

            if ($group['type'] === 'multi') {
                $values = is_array($value) ? $value : (($value === null || $value === '') ? [] : [$value]);
                $valid = [];
                foreach ($values as $choiceId) {
                    $choiceId = (string) $choiceId;
                    if (Catalog::findChoice($group, $choiceId) !== null) {
                        $valid[$choiceId] = true;
                    }
                }
                $valid = array_keys($valid);
                sort($valid);
                $options[$id] = $valid;
                continue;
            }

            $value = is_array($value) ? (string) reset($value) : (string) ($value ?? '');
            if (Catalog::findChoice($group, $value) === null) {
                $value = (string) ($group['default'] ?? $group['choices'][0]['id']);
            }
            $options[$id] = $value;
        }

        $qty = (int) ($input['quantity'] ?? 1);
        $qty = max($minQty, min($maxQty, $qty));

        return new self($options, $qty);
    }

    public function has(string $groupId, string $choiceId): bool
    {
        $value = $this->options[$groupId] ?? null;
        if (is_array($value)) {
            return in_array($choiceId, $value, true);
        }
        return $value === $choiceId;
    }

    public function withQuantity(int $quantity): self
    {
        return new self($this->options, $quantity);
    }
}
