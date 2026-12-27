<?php

declare(strict_types=1);

namespace Bcs\Pricing;

use Bcs\Catalog;

/**
 * Works out a quote for one configuration.
 *
 * Order of operations:
 *   1. base price + flat option prices
 *   2. percentage option modifiers, applied on the flat subtotal
 *   3. volume tier discount on the unit price
 *   4. quantity, then tax
 *
 * Every money value is rounded to cents at the step where it is produced so the
 * same input always gives the same quote hash.
 */
final class PricingEngine
{
    public function __construct(
        private readonly RuleEngine $rules = new RuleEngine(),
    ) {
    }

    public function quote(array $catalog, Selection $selection, float $taxRate = 0.0): array
    {
        $lines = [];
        $flat = (float) ($catalog['base_price'] ?? 0);
        $percent = 0.0;
        $leadDays = (int) ($catalog['lead_days'] ?? 10);
        $skuParts = [(string) ($catalog['sku_prefix'] ?? 'CFG')];
        $summary = [];

        $lines[] = ['label' => 'Base unit', 'detail' => (string) ($catalog['name'] ?? ''), 'amount' => self::money($flat), 'kind' => 'base'];

        foreach ($catalog['groups'] as $group) {
            $value = $selection->options[$group['id']] ?? null;
            $ids = is_array($value) ? $value : [$value];

            foreach ($ids as $choiceId) {
                $choice = $choiceId !== null ? Catalog::findChoice($group, (string) $choiceId) : null;
                if ($choice === null) {
                    continue;
                }

                $skuParts[] = (string) ($choice['code'] ?? strtoupper((string) $choice['id']));
                $summary[] = $group['label'] . ': ' . $choice['label'];
                $leadDays += (int) ($choice['lead_days'] ?? 0);

                if (isset($choice['percent']) && (float) $choice['percent'] !== 0.0) {
                    $percent += (float) $choice['percent'];
                    $lines[] = [
                        'label'  => $choice['label'],
                        'detail' => $group['label'],
                        'amount' => (float) $choice['percent'],
                        'kind'   => 'percent',
                    ];
                    continue;
                }

                $price = (float) ($choice['price'] ?? 0);
                $flat += $price;
                if ($price !== 0.0) {
                    $lines[] = [
                        'label'  => $choice['label'],
                        'detail' => $group['label'],
                        'amount' => self::money($price),
                        'kind'   => 'flat',
                    ];
                }
            }
        }

        $flat = self::money($flat);
        $configured = self::money($flat * (1 + $percent / 100));
        if ($percent !== 0.0) {
            $lines[] = [
                'label'  => 'Material upgrade',
                'detail' => sprintf('%+.1f%% on options subtotal', $percent),
                'amount' => self::money($configured - $flat),
                'kind'   => 'percent_total',
            ];
        }

        $tiers = TierTable::fromCatalog($catalog);
        $tier = $tiers->forQuantity($selection->quantity);
        $discountPct = (float) $tier['discount'];

        /** Filter the unit price before the volume discount is applied. */
        $configured = self::money((float) apply_filters('bcs/configured_unit_price', $configured, $selection, $catalog));

        $unit = self::money($configured * (1 - $discountPct / 100));
        $qty = $selection->quantity;
        $subtotal = self::money($unit * $qty);
        $listTotal = self::money($configured * $qty);
        $savings = self::money($listTotal - $subtotal);
        $tax = self::money($subtotal * max(0.0, $taxRate) / 100);
        $total = self::money($subtotal + $tax);

        $leadDays += self::quantityLeadDays($qty);
        /** Filter lead time in working days. */
        $leadDays = (int) apply_filters('bcs/lead_time_days', $leadDays, $selection, $catalog);

        $violations = $this->rules->violations($catalog, $selection);
        $next = $tiers->next($qty);

        $quote = [
            'sku'             => implode('-', $skuParts),
            'quantity'        => $qty,
            'options'         => $selection->options,
            'options_subtotal'=> $flat,
            'configured_unit' => $configured,
            'tier'            => [
                'label'    => TierTable::label($tier),
                'discount' => $discountPct,
            ],
            'next_tier'       => $next === null ? null : [
                'label'    => TierTable::label($next),
                'discount' => (float) $next['discount'],
                'units_needed' => $next['min'] - $qty,
            ],
            'unit_price'      => $unit,
            'unit_savings'    => self::money($configured - $unit),
            'list_total'      => $listTotal,
            'subtotal'        => $subtotal,
            'savings'         => $savings,
            'tax_rate'        => $taxRate,
            'tax'             => $tax,
            'total'           => $total,
            'lead_days'       => $leadDays,
            'lines'           => $lines,
            'summary'         => $summary,
            'valid'           => $violations === [],
            'violations'      => $violations,
            'blocked'         => $this->rules->blockedChoices($catalog, $selection),
        ];

        $quote = ModifierRegistry::apply($quote, $selection, $catalog);

        $quote['hash'] = QuoteHash::make($catalog, $quote);

        /** Filter the finished quote array before it is returned to REST or templates. */
        return (array) apply_filters('bcs/quote', $quote, $selection, $catalog);
    }

    /** Matrix of unit prices for every tier at the current configuration. */
    public function matrix(array $catalog, Selection $selection, float $taxRate = 0.0): array
    {
        $rows = [];
        foreach (TierTable::fromCatalog($catalog)->all() as $tier) {
            $probe = $selection->withQuantity((int) $tier['min']);
            $quote = $this->quote($catalog, $probe, $taxRate);
            $rows[] = [
                'label'      => TierTable::label($tier),
                'min'        => (int) $tier['min'],
                'max'        => $tier['max'] ?? null,
                'discount'   => (float) $tier['discount'],
                'unit_price' => $quote['unit_price'],
                'active'     => $quote['tier']['label'] === $this->quote($catalog, $selection, $taxRate)['tier']['label'],
            ];
        }
        return $rows;
    }

    private static function quantityLeadDays(int $qty): int
    {
        return match (true) {
            $qty >= 50 => 12,
            $qty >= 25 => 7,
            $qty >= 10 => 3,
            default    => 0,
        };
    }

    public static function money(float $value): float
    {
        return round($value, 2, PHP_ROUND_HALF_UP);
    }
}
