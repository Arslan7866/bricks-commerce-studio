<?php

declare(strict_types=1);

namespace Bcs\Pricing;

/**
 * Price modifiers contributed by add-ons, e.g. customer group pricing or
 * contract discounts. Each modifier receives the running quote and returns it.
 */
final class ModifierRegistry
{
    /** @var list<array{priority: int, callback: callable}> */
    private static array $modifiers = [];

    public static function add(callable $callback, int $priority = 10): void
    {
        self::$modifiers[] = ['priority' => $priority, 'callback' => $callback];
        usort(self::$modifiers, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);
    }

    public static function apply(array $quote, Selection $selection, array $catalog): array
    {
        foreach (self::$modifiers as $modifier) {
            $result = ($modifier['callback'])($quote, $selection, $catalog);
            if (is_array($result)) {
                $quote = $result;
            }
        }
        return $quote;
    }

    public static function reset(): void
    {
        self::$modifiers = [];
    }
}
