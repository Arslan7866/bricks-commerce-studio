<?php

declare(strict_types=1);

namespace Bcs\Pricing;

final class TierTable
{
    public function __construct(private readonly array $tiers)
    {
    }

    public static function fromCatalog(array $catalog): self
    {
        $tiers = (array) apply_filters('bcs/volume_tiers', $catalog['tiers'] ?? [], $catalog);
        usort($tiers, static fn (array $a, array $b): int => $a['min'] <=> $b['min']);
        return new self($tiers);
    }

    public function all(): array
    {
        return $this->tiers;
    }

    public function forQuantity(int $quantity): array
    {
        $match = $this->tiers[0] ?? ['min' => 1, 'max' => null, 'discount' => 0];
        foreach ($this->tiers as $tier) {
            $max = $tier['max'] ?? null;
            if ($quantity >= $tier['min'] && ($max === null || $quantity <= $max)) {
                return $tier;
            }
        }
        return $match;
    }

    public function next(int $quantity): ?array
    {
        foreach ($this->tiers as $tier) {
            if ($tier['min'] > $quantity) {
                return $tier;
            }
        }
        return null;
    }

    public static function label(array $tier): string
    {
        $max = $tier['max'] ?? null;
        return $max === null ? $tier['min'] . '+' : $tier['min'] . '–' . $max;
    }
}
