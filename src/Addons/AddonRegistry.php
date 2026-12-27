<?php

declare(strict_types=1);

namespace Bcs\Addons;

/**
 * Small registry so separate add-on plugins can plug into Commerce Studio
 * without touching its classes directly.
 *
 *   add_action('bcs/loaded', function () {
 *       \Bcs\Addons\AddonRegistry::add(new My_Addon());
 *   });
 */
final class AddonRegistry
{
    /** @var array<string, AddonInterface> */
    private static array $addons = [];

    public static function add(AddonInterface $addon): bool
    {
        $slug = $addon->slug();
        if (isset(self::$addons[$slug])) {
            return false;
        }

        /** Filter lets a site disable an add-on by slug. */
        if (!apply_filters('bcs/addon_enabled', true, $slug, $addon)) {
            return false;
        }

        self::$addons[$slug] = $addon;
        $addon->register();

        do_action('bcs/addon_registered', $slug, $addon);
        return true;
    }

    /** @return array<string, AddonInterface> */
    public static function all(): array
    {
        return self::$addons;
    }

    public static function has(string $slug): bool
    {
        return isset(self::$addons[$slug]);
    }

    public static function reset(): void
    {
        self::$addons = [];
    }
}
