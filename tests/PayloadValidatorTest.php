<?php

declare(strict_types=1);

use Bcs\Catalog;
use Bcs\Rest\PayloadValidator;
use PHPUnit\Framework\TestCase;

final class PayloadValidatorTest extends TestCase
{
    private array $catalog;

    protected function setUp(): void
    {
        $this->catalog = Catalog::sample();
    }

    public function testValidConfigurationPasses(): void
    {
        $result = (new PayloadValidator())->configuration([
            'product_id' => 1842,
            'quantity'   => '12',
            'options'    => ['frame' => 'w800', 'addons' => ['sides', 'guards']],
        ], $this->catalog);

        $this->assertTrue($result['ok']);
        $this->assertSame(12, $result['data']['quantity']);
        $this->assertSame(['sides', 'guards'], $result['data']['options']['addons']);
    }

    public function testRejectsUnknownGroupAndChoice(): void
    {
        $result = (new PayloadValidator())->configuration([
            'options' => ['colour' => 'red', 'frame' => 'w5000'],
        ], $this->catalog);

        $this->assertFalse($result['ok']);
        $this->assertCount(2, $result['errors']);
    }

    public function testRejectsBadQuantity(): void
    {
        $v = new PayloadValidator();

        $this->assertFalse($v->configuration(['quantity' => -3], $this->catalog)['ok']);
        $this->assertFalse($v->configuration(['quantity' => '4.5'], $this->catalog)['ok']);
        $this->assertFalse($v->configuration(['quantity' => 20000], $this->catalog)['ok']);
        $this->assertFalse($v->configuration(['quantity' => [2]], $this->catalog)['ok']);
    }

    public function testMultiGroupRejectsScalarAndUnknownItems(): void
    {
        $v = new PayloadValidator();

        $this->assertFalse($v->configuration(['options' => ['addons' => 'sides']], $this->catalog)['ok']);
        $this->assertFalse($v->configuration(['options' => ['addons' => ['sides', '<script>']]], $this->catalog)['ok']);
    }

    public function testQuoteRequestRequiresNameAndEmail(): void
    {
        $v = new PayloadValidator();

        $bad = $v->quoteRequest(['customer' => ['name' => '', 'email' => 'not-an-email']], $this->catalog);
        $this->assertFalse($bad['ok']);
        $this->assertCount(2, $bad['errors']);

        $good = $v->quoteRequest([
            'customer' => ['name' => ' Marta Lindqvist ', 'email' => 'marta@example.com', 'phone' => '+46 31 555 0102 <b>', 'notes' => '<i>Hall 2</i>'],
            'items'    => [['quantity' => 12, 'options' => ['frame' => 'w600']]],
        ], $this->catalog);

        $this->assertTrue($good['ok'], implode(' ', $good['errors']));
        $this->assertSame('Marta Lindqvist', $good['data']['customer']['name']);
        $this->assertSame('+46 31 555 0102 ', $good['data']['customer']['phone']);
        $this->assertSame('Hall 2', $good['data']['customer']['notes']);
        $this->assertCount(1, $good['data']['items']);
    }

    public function testQuoteItemsAreValidatedIndividually(): void
    {
        $result = (new PayloadValidator())->quoteRequest([
            'customer' => ['name' => 'Owen', 'email' => 'owen@example.com'],
            'items'    => [['options' => ['belt' => 'silk']]],
        ], $this->catalog);

        $this->assertFalse($result['ok']);
        $this->assertStringStartsWith('Item 1:', $result['errors'][0]);
    }
}
