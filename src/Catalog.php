<?php

declare(strict_types=1);

namespace Bcs;

/**
 * Product configuration catalogue: option groups, choices, volume tiers and rules.
 *
 * Stored per WooCommerce product in the _bcs_catalog post meta. When a product
 * has no saved catalogue the bundled sample (an industrial conveyor line) is used,
 * which keeps the Bricks elements usable right after activation.
 */
final class Catalog
{
    public const META_KEY = '_bcs_catalog';

    public static function forProduct(int $productId): array
    {
        $catalog = null;

        if ($productId > 0 && function_exists('get_post_meta')) {
            $stored = get_post_meta($productId, self::META_KEY, true);
            if (is_array($stored) && isset($stored['groups'])) {
                $catalog = $stored;
            }
        }

        $catalog ??= self::sample();
        $catalog['product_id'] = $productId;

        /**
         * Filter the catalogue used by the configurator, pricing engine and REST API.
         *
         * @param array $catalog
         * @param int   $productId
         */
        return (array) apply_filters('bcs/catalog', $catalog, $productId);
    }

    public static function sample(): array
    {
        return [
            'sku_prefix' => 'CV',
            'name'       => 'CV-Series Modular Belt Conveyor',
            'base_price' => 4200.00,
            'currency'   => 'USD',
            'lead_days'  => 15,
            'groups'     => [
                [
                    'id'      => 'frame',
                    'label'   => 'Frame & belt width',
                    'type'    => 'single',
                    'step'    => 'Build',
                    'choices' => [
                        ['id' => 'w400',  'label' => '400 mm belt',  'code' => '400',  'price' => 0,    'note' => 'Light parts, cartons up to 25 kg'],
                        ['id' => 'w600',  'label' => '600 mm belt',  'code' => '600',  'price' => 780,  'note' => 'General purpose, up to 60 kg'],
                        ['id' => 'w800',  'label' => '800 mm belt',  'code' => '800',  'price' => 1460, 'note' => 'Pallets and crates, up to 120 kg'],
                        ['id' => 'w1000', 'label' => '1000 mm belt', 'code' => '1000', 'price' => 2380, 'note' => 'Heavy loads, up to 200 kg'],
                    ],
                    'default' => 'w600',
                ],
                [
                    'id'      => 'length',
                    'label'   => 'Conveyor length',
                    'type'    => 'single',
                    'step'    => 'Build',
                    'choices' => [
                        ['id' => 'l3',  'label' => '3 m',  'code' => 'L3',  'price' => 0],
                        ['id' => 'l6',  'label' => '6 m',  'code' => 'L6',  'price' => 1150],
                        ['id' => 'l9',  'label' => '9 m',  'code' => 'L9',  'price' => 2240],
                        ['id' => 'l12', 'label' => '12 m', 'code' => 'L12', 'price' => 3480],
                    ],
                    'default' => 'l6',
                ],
                [
                    'id'      => 'material',
                    'label'   => 'Frame material',
                    'type'    => 'single',
                    'step'    => 'Materials',
                    'choices' => [
                        ['id' => 'carbon',  'label' => 'Powder coated carbon steel', 'code' => 'CS', 'price' => 0],
                        ['id' => 'ss304',   'label' => 'Stainless steel 304',        'code' => 'S4', 'price' => 0, 'percent' => 18, 'lead_days' => 5],
                        ['id' => 'ss316',   'label' => 'Stainless steel 316L',       'code' => 'S6', 'price' => 0, 'percent' => 31, 'lead_days' => 8],
                        ['id' => 'alu',     'label' => 'Anodised aluminium profile', 'code' => 'AL', 'price' => -260],
                    ],
                    'default' => 'carbon',
                ],
                [
                    'id'      => 'belt',
                    'label'   => 'Belt type',
                    'type'    => 'single',
                    'step'    => 'Materials',
                    'choices' => [
                        ['id' => 'pvc',     'label' => 'PVC, smooth',          'code' => 'PVC', 'price' => 0],
                        ['id' => 'pu',      'label' => 'Polyurethane, food grade', 'code' => 'PU', 'price' => 340],
                        ['id' => 'modular', 'label' => 'Modular plastic chain', 'code' => 'MPC', 'price' => 690],
                        ['id' => 'wire',    'label' => 'Stainless wire mesh',  'code' => 'WM',  'price' => 980, 'lead_days' => 6],
                    ],
                    'default' => 'pvc',
                ],
                [
                    'id'      => 'drive',
                    'label'   => 'Drive & controls',
                    'type'    => 'single',
                    'step'    => 'Drive',
                    'choices' => [
                        ['id' => 'fixed',  'label' => 'Fixed speed, 0.37 kW',       'code' => 'FS',  'price' => 0],
                        ['id' => 'vfd',    'label' => 'Variable speed with VFD',    'code' => 'VFD', 'price' => 860],
                        ['id' => 'servo',  'label' => 'Servo indexing drive',       'code' => 'SRV', 'price' => 2150, 'lead_days' => 7],
                    ],
                    'default' => 'vfd',
                ],
                [
                    'id'      => 'addons',
                    'label'   => 'Add-ons',
                    'type'    => 'multi',
                    'step'    => 'Drive',
                    'choices' => [
                        ['id' => 'sides',   'label' => 'Side guides, adjustable',   'code' => 'SG', 'price' => 210],
                        ['id' => 'casters', 'label' => 'Locking swivel casters',    'code' => 'LC', 'price' => 185],
                        ['id' => 'encoder', 'label' => 'Encoder feedback kit',      'code' => 'EN', 'price' => 420],
                        ['id' => 'guards',  'label' => 'Polycarbonate safety guards', 'code' => 'PG', 'price' => 530],
                        ['id' => 'washdown','label' => 'IP66 washdown motor',       'code' => 'WD', 'price' => 640],
                        ['id' => 'io',      'label' => 'PLC I/O junction box',      'code' => 'JB', 'price' => 375],
                    ],
                    'default' => ['sides'],
                ],
            ],
            'tiers' => [
                ['min' => 1,  'max' => 4,    'discount' => 0],
                ['min' => 5,  'max' => 9,    'discount' => 6],
                ['min' => 10, 'max' => 24,   'discount' => 11],
                ['min' => 25, 'max' => 49,   'discount' => 16],
                ['min' => 50, 'max' => null, 'discount' => 21],
            ],
            'rules' => [
                [
                    'type'    => 'requires',
                    'when'    => ['group' => 'drive', 'choice' => 'servo'],
                    'needs'   => ['group' => 'addons', 'choice' => 'encoder'],
                    'message' => 'Servo indexing needs the encoder feedback kit.',
                ],
                [
                    'type'    => 'excludes',
                    'when'    => ['group' => 'material', 'choice' => 'alu'],
                    'blocks'  => ['group' => 'frame', 'choice' => 'w1000'],
                    'message' => 'Aluminium profile is not rated for the 1000 mm frame.',
                ],
                [
                    'type'    => 'excludes',
                    'when'    => ['group' => 'belt', 'choice' => 'wire'],
                    'blocks'  => ['group' => 'material', 'choice' => 'alu'],
                    'message' => 'Wire mesh belts are only supplied on steel frames.',
                ],
                [
                    'type'    => 'requires',
                    'when'    => ['group' => 'material', 'choice' => 'ss316'],
                    'needs'   => ['group' => 'addons', 'choice' => 'washdown'],
                    'message' => '316L washdown builds ship with the IP66 motor.',
                ],
            ],
        ];
    }

    public static function findGroup(array $catalog, string $groupId): ?array
    {
        foreach ($catalog['groups'] as $group) {
            if ($group['id'] === $groupId) {
                return $group;
            }
        }
        return null;
    }

    public static function findChoice(array $group, string $choiceId): ?array
    {
        foreach ($group['choices'] as $choice) {
            if ($choice['id'] === $choiceId) {
                return $choice;
            }
        }
        return null;
    }
}
