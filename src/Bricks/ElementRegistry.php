<?php

declare(strict_types=1);

namespace Bcs\Bricks;

final class ElementRegistry
{
    public static function hook(): void
    {
        add_action('init', [self::class, 'register'], 11);
        add_filter('bricks/builder/i18n', [self::class, 'builderStrings']);
    }

    public static function register(): void
    {
        if (!class_exists('\Bricks\Elements')) {
            return;
        }

        $elements = [
            'bcs-configurator'  => Elements\ProductConfiguratorElement::class,
            'bcs-volume-table'  => Elements\VolumePricingTableElement::class,
            'bcs-quote-drawer'  => Elements\QuoteDrawerElement::class,
        ];

        /**
         * Filter the Bricks elements registered by Commerce Studio.
         * Add-ons can append their own element classes here.
         */
        $elements = (array) apply_filters('bcs/bricks_elements', $elements);

        foreach ($elements as $name => $class) {
            $file = self::fileFor($class);
            if ($file !== null) {
                \Bricks\Elements::register_element($file, $name, $class);
            }
        }
    }

    private static function fileFor(string $class): ?string
    {
        $short = substr(strrchr($class, '\\') ?: $class, 1);
        $file = BCS_PATH . 'src/Bricks/Elements/' . $short . '.php';
        if (is_readable($file)) {
            return $file;
        }

        /** Allow add-ons to point to element files outside the plugin. */
        $custom = apply_filters('bcs/bricks_element_file', null, $class);
        return is_string($custom) && is_readable($custom) ? $custom : null;
    }

    public static function builderStrings(array $strings): array
    {
        $strings['bcs'] = esc_html__('Commerce Studio', 'bricks-commerce-studio');
        return $strings;
    }
}
