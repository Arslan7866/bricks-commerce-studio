<?php

declare(strict_types=1);

use Bcs\Addons\AddonInterface;
use Bcs\Addons\AddonRegistry;
use PHPUnit\Framework\TestCase;

final class AddonRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        AddonRegistry::reset();
        $GLOBALS['bcs_test_filters'] = [];
    }

    private function addon(string $slug, object $flag): AddonInterface
    {
        return new class ($slug, $flag) implements AddonInterface {
            public function __construct(private string $slug, private object $flag) {}
            public function slug(): string { return $this->slug; }
            public function version(): string { return '1.0.0'; }
            public function register(): void { $this->flag->registered = true; }
        };
    }

    public function testAddonRegistersOnce(): void
    {
        $flag = new stdClass();
        $addon = $this->addon('contract-pricing', $flag);

        $this->assertTrue(AddonRegistry::add($addon));
        $this->assertTrue($flag->registered);
        $this->assertFalse(AddonRegistry::add($addon));
        $this->assertTrue(AddonRegistry::has('contract-pricing'));
        $this->assertCount(1, AddonRegistry::all());
    }

    public function testAddonCanBeDisabledByFilter(): void
    {
        $GLOBALS['bcs_test_filters']['bcs/addon_enabled'] = static fn (bool $enabled, string $slug): bool => $slug !== 'blocked';

        $flag = new stdClass();
        $this->assertFalse(AddonRegistry::add($this->addon('blocked', $flag)));
        $this->assertFalse(isset($flag->registered));
    }
}
