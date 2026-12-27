<?php

declare(strict_types=1);

use Bcs\Bricks\DynamicTags;
use PHPUnit\Framework\TestCase;

final class DynamicTagsTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['bcs_test_filters'] = [];
        $_GET = [];
    }

    public function testRegistersFourTags(): void
    {
        $tags = DynamicTags::register([]);
        $names = array_column($tags, 'name');

        $this->assertSame(['{bcs_unit_price}', '{bcs_volume_tier}', '{bcs_lead_time}', '{bcs_spec_summary}'], $names);
    }

    public function testUnitPriceTagAtDefaultQuantity(): void
    {
        $this->assertSame('$7,200.00', DynamicTags::resolve('bcs_unit_price', null, []));
        $this->assertSame('$7,200.00', DynamicTags::render('{bcs_unit_price}'));
    }

    public function testUnitPriceTagWithQuantityArgument(): void
    {
        $this->assertSame('$6,408.00', DynamicTags::resolve('bcs_unit_price:10', null, []));
    }

    public function testTagsReadConfigurationFromUrl(): void
    {
        $request = ['bcs_qty' => '5', 'bcs_material' => 'ss304', 'bcs_addons' => 'sides,guards'];

        // (7200 + 530 guards) * 1.18 = 9121.40, minus 6% = 8574.12
        $this->assertSame('$8,574.12', DynamicTags::resolve('{bcs_unit_price}', null, $request));
        $this->assertSame('5–9 (−6%)', DynamicTags::resolve('bcs_volume_tier', null, $request));
    }

    public function testLeadTimeAndSpecSummary(): void
    {
        $this->assertSame('15 working days', DynamicTags::resolve('bcs_lead_time', null, []));
        $this->assertSame(
            '600 mm belt, 6 m, Powder coated carbon steel, PVC, smooth, Variable speed with VFD, Side guides, adjustable',
            DynamicTags::resolve('bcs_spec_summary', null, [])
        );
    }

    public function testContentReplacementLeavesOtherTagsAlone(): void
    {
        $content = 'From {bcs_unit_price:50} per unit. {post_title}';
        $this->assertSame('From $5,688.00 per unit. {post_title}', DynamicTags::renderContent($content));
    }

    public function testUnknownTagIsReturnedUnchanged(): void
    {
        $this->assertSame('something_else', DynamicTags::render('something_else'));
        $this->assertNull(DynamicTags::resolve('bcs_unknown'));
    }
}
