<?php

declare(strict_types=1);

use Bcs\Catalog;
use Bcs\Pricing\PricingEngine;
use Bcs\Pricing\QuoteHash;
use Bcs\Pricing\Selection;
use PHPUnit\Framework\TestCase;

final class QuoteTotalsTest extends TestCase
{
    private array $catalog;

    protected function setUp(): void
    {
        $this->catalog = Catalog::sample();
        $this->catalog['product_id'] = 1842;
        $GLOBALS['bcs_test_filters'] = [];
    }

    public function testTotalsWithTaxAndSavings(): void
    {
        $selection = Selection::fromInput($this->catalog, ['quantity' => 12]);
        $quote = (new PricingEngine())->quote($this->catalog, $selection, 20.0);

        $this->assertSame(86400.0, $quote['list_total']);
        $this->assertSame(76896.0, $quote['subtotal']);
        $this->assertSame(9504.0, $quote['savings']);
        $this->assertSame(15379.2, $quote['tax']);
        $this->assertSame(92275.2, $quote['total']);
    }

    public function testLeadTimeAddsMaterialAndQuantityDays(): void
    {
        $engine = new PricingEngine();

        $base = $engine->quote($this->catalog, Selection::fromInput($this->catalog, ['quantity' => 1]));
        $this->assertSame(15, $base['lead_days']);

        $steel = $engine->quote($this->catalog, Selection::fromInput($this->catalog, [
            'quantity' => 30,
            'options'  => ['material' => 'ss316', 'belt' => 'wire', 'addons' => ['washdown']],
        ]));
        // 15 base + 8 (316L) + 6 (wire mesh) + 7 (25+ units)
        $this->assertSame(36, $steel['lead_days']);
    }

    public function testHashIsDeterministicAndOrderIndependent(): void
    {
        $engine = new PricingEngine();
        $a = $engine->quote($this->catalog, Selection::fromInput($this->catalog, ['quantity' => 6, 'options' => ['addons' => ['guards', 'sides']]]));
        $b = $engine->quote($this->catalog, Selection::fromInput($this->catalog, ['quantity' => 6, 'options' => ['addons' => ['sides', 'guards']]]));

        $this->assertSame($a['hash'], $b['hash']);
        $this->assertMatchesRegularExpression('/^[0-9A-F]{10}$/', $a['hash']);
    }

    public function testHashChangesWithQuantity(): void
    {
        $engine = new PricingEngine();
        $a = $engine->quote($this->catalog, Selection::fromInput($this->catalog, ['quantity' => 6]));
        $b = $engine->quote($this->catalog, Selection::fromInput($this->catalog, ['quantity' => 7]));

        $this->assertNotSame($a['hash'], $b['hash']);
    }

    public function testHashUsesCanonicalKeyOrder(): void
    {
        $quote = ['options' => ['b' => '2', 'a' => ['y', 'x']], 'quantity' => 1, 'total' => 10.0];
        $reordered = ['options' => ['a' => ['x', 'y'], 'b' => '2'], 'quantity' => 1, 'total' => 10];

        $this->assertSame(QuoteHash::make($this->catalog, $quote), QuoteHash::make($this->catalog, $reordered));
    }
}
