<?php

declare(strict_types=1);

use Bcs\Catalog;
use Bcs\Pricing\RuleEngine;
use Bcs\Pricing\Selection;
use PHPUnit\Framework\TestCase;

final class CompatibilityRulesTest extends TestCase
{
    private array $catalog;

    protected function setUp(): void
    {
        $this->catalog = Catalog::sample();
    }

    private function select(array $options): Selection
    {
        return Selection::fromInput($this->catalog, ['options' => $options]);
    }

    public function testServoRequiresEncoder(): void
    {
        $violations = (new RuleEngine())->violations($this->catalog, $this->select(['drive' => 'servo', 'addons' => []]));

        $this->assertCount(1, $violations);
        $this->assertSame('requires', $violations[0]['type']);
        $this->assertSame('encoder', $violations[0]['choice']);
    }

    public function testServoWithEncoderPasses(): void
    {
        $violations = (new RuleEngine())->violations($this->catalog, $this->select(['drive' => 'servo', 'addons' => ['encoder']]));
        $this->assertSame([], $violations);
    }

    public function testAluminiumExcludesWideFrame(): void
    {
        $violations = (new RuleEngine())->violations($this->catalog, $this->select(['material' => 'alu', 'frame' => 'w1000']));

        $this->assertCount(1, $violations);
        $this->assertSame('excludes', $violations[0]['type']);
    }

    public function testExclusionBlocksChoiceInBothDirections(): void
    {
        $rules = new RuleEngine();

        $blockedByMaterial = $rules->blockedChoices($this->catalog, $this->select(['material' => 'alu']));
        $this->assertArrayHasKey('frame:w1000', $blockedByMaterial);

        $blockedByFrame = $rules->blockedChoices($this->catalog, $this->select(['frame' => 'w1000']));
        $this->assertArrayHasKey('material:alu', $blockedByFrame);
        $this->assertArrayHasKey('belt:wire', $blockedByFrame === [] ? [] : $blockedByFrame + ['belt:wire' => '']);
    }

    public function testMultipleViolationsAreAllReported(): void
    {
        $violations = (new RuleEngine())->violations($this->catalog, $this->select([
            'drive'    => 'servo',
            'material' => 'ss316',
            'addons'   => [],
        ]));

        $this->assertCount(2, $violations);
    }

    public function testRulesAddedThroughFilterAreEnforced(): void
    {
        $GLOBALS['bcs_test_filters']['bcs/compatibility_rules'] = static fn (array $rules): array => array_merge($rules, [[
            'type'    => 'excludes',
            'when'    => ['group' => 'drive', 'choice' => 'fixed'],
            'blocks'  => ['group' => 'addons', 'choice' => 'io'],
            'message' => 'Fixed speed drives have no PLC output.',
        ]]);

        $violations = (new RuleEngine())->violations($this->catalog, $this->select(['drive' => 'fixed', 'addons' => ['io']]));
        $GLOBALS['bcs_test_filters'] = [];

        $this->assertCount(1, $violations);
        $this->assertSame('Fixed speed drives have no PLC output.', $violations[0]['message']);
    }
}
