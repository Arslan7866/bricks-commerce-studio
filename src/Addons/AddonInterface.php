<?php

declare(strict_types=1);

namespace Bcs\Addons;

interface AddonInterface
{
    public function slug(): string;

    public function version(): string;

    /** Called on bcs/loaded. Register hooks, filters, elements or pricing modifiers here. */
    public function register(): void;
}
