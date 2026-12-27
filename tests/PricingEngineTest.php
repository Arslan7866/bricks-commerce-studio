<?php

declare(strict_types=1);

use Bcs\Catalog;
use Bcs\Pricing\ModifierRegistry;
use Bcs\Pricing\PricingEngine;
use Bcs\Pricing\Selection;
use PHPUnit\Framework\TestCase;

final class PricingEngineTest extends TestCase
{
    private array $catalog;

    protected function setUp(): void
    {
        $this->catalog = Catalog::sample();
        $this->catalog['product_id'] = 0;
        $GLOBALS['bcs_test_filters'] = [];
        ModifierRegistry::reset();
    }

    private function select(array $options, int $qty = 1): Selection
    {
        return Selection::fromInput($this->catalog, ['options' => $options, 'quantity' => $qty]);
    }

    public function testDefaultConfigurationUsesFlatOptionPrices(): void
    {
        $quote = (new PricingEngine())->quote($this->catalog, $this->select([]));

        // 4200 base + 780 (600 mm) + 1150 (6 m) + 860 (VFD) + 210 (side guides)
        $this->assertSame(7200.0, $quote['options_subtotal']);
        $this->assertSame(7200.0, $quote['unit_price']);
        $this->assertSame('CV-600-L6-CS-PVC-VFD-SG', $quote['sku']);
        $this->assertTrue($quote['valid']);
    }

    public function testPercentageModifierAppliesOnFlatSubtotal(): void
    {
        $quote = (new PricingEngine())->quote($this->catalog, $this->select(['material' => 'ss304']));

        $this->assertSame(7200.0, $quote['options_subtotal']);
        $this->assertSame(8496.0, $quote['configured_unit']);
    }

    public function testNegativeFlatOptionReducesPrice(): void
    {
        $quote = (new PricingEngine())->quote($this->catalog, $this->select(['material' => 'alu']));
        $this->assertSame(6940.0, $quote['unit_price']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider("tierProvider")]
    public function testVolumeTiers(int $qty, float $discount, float $unit): void
    {
        $quote = (new PricingEngine())->quote($this->catalog, $this->select([], $qty));

        $this->assertSame($discount, $quote['tier']['discount']);
        $this->assertSame($unit, $quote['unit_price']);
        $this->assertSame(PricingEngine::money($unit * $qty), $quote['subtotal']);
    }

    public static function tierProvider(): array
    {
        return [
            'single'      => [1, 0.0, 7200.0],
            'tier edge 4' => [4, 0.0, 7200.0],
            'tier edge 5' => [5, 6.0, 6768.0],
            'ten'         => [10, 11.0, 6408.0],
            'twenty five' => [25, 16.0, 6048.0],
            'fifty plus'  => [50, 21.0, 5688.0],
            'large order' => [240, 21.0, 5688.0],
        ];
    }

    public function testQuantityIsClampedToLimits(): void
    {
        $low = Selection::fromInput($this->catalog, ['quantity' => 0], 1, 500);
        $high = Selection::fromInput($this->catalog, ['quantity' => 900], 1, 500);

        $this->assertSame(1, $low->quantity);
        $this->assertSame(500, $high->quantity);
    }

    public function testUnknownChoicesFallBackToDefaults(): void
    {
        $selection = $this->select(['frame' => 'w9999', 'addons' => ['sides', 'nope', 'sides']]);

        $this->assertSame('w600', $selection->options['frame']);
        $this->assertSame(['sides'], $selection->options['addons']);
    }

    public function testNextTierHint(): void
    {
        $quote = (new PricingEngine())->quote($this->catalog, $this->select([], 7));

        $this->assertSame(3, $quote['next_tier']['units_needed']);
        $this->assertSame(11.0, $quote['next_tier']['discount']);

        $top = (new PricingEngine())->quote($this->catalog, $this->select([], 80));
        $this->assertNull($top['next_tier']);
    }

    public function testMatrixMarksActiveTier(): void
    {
        $rows = (new PricingEngine())->matrix($this->catalog, $this->select([], 12));

        $this->assertCount(5, $rows);
        $active = array_values(array_filter($rows, static fn (array $r): bool => $r['active']));
        $this->assertCount(1, $active);
        $this->assertSame('10–24', $active[0]['label']);
        $this->assertSame(6408.0, $active[0]['unit_price']);
    }

    public function testAddonModifierRunsBeforeHash(): void
    {
        $engine = new PricingEngine();
        $before = $engine->quote($this->catalog, $this->select([], 2));

        ModifierRegistry::add(static function (array $quote): array {
            $quote['total'] = PricingEngine::money($quote['total'] * 0.9);
            return $quote;
        });

        $after = $engine->quote($this->catalog, $this->select([], 2));

        $this->assertSame(12960.0, $after['total']);
        $this->assertNotSame($before['hash'], $after['hash']);
    }

    public function testTierFilterCanReplaceTiers(): void
    {
        $GLOBALS['bcs_test_filters']['bcs/volume_tiers'] = static fn (): array => [
            ['min' => 1, 'max' => null, 'discount' => 50],
        ];

        $quote = (new PricingEngine())->quote($this->catalog, $this->select([], 3));
        $this->assertSame(3600.0, $quote['unit_price']);
    }
}
