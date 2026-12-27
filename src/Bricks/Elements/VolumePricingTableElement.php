<?php

declare(strict_types=1);

namespace Bcs\Bricks\Elements;

use Bcs\Catalog;
use Bcs\Pricing\PricingEngine;
use Bcs\Pricing\Selection;
use Bcs\Pricing\TierTable;
use Bcs\Settings;

if (!class_exists('\Bricks\Element')) {
    return;
}

class VolumePricingTableElement extends \Bricks\Element
{
    public $category = 'bcs';
    public $name = 'bcs-volume-table';
    public $icon = 'ti-layout-grid2';
    public $scripts = ['bcs-volume-table'];

    public function get_label(): string
    {
        return esc_html__('Volume Pricing Table', 'bricks-commerce-studio');
    }

    public function get_keywords(): array
    {
        return ['pricing', 'tiers', 'wholesale', 'volume', 'b2b'];
    }

    public function enqueue_scripts(): void
    {
        wp_enqueue_style('bcs-studio');
        wp_enqueue_script('bcs-volume-table');
    }

    public function set_controls(): void
    {
        $this->controls['productId'] = [
            'tab'   => 'content',
            'label' => esc_html__('WooCommerce product ID', 'bricks-commerce-studio'),
            'type'  => 'number',
        ];

        $this->controls['layout'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Layout', 'bricks-commerce-studio'),
            'type'    => 'select',
            'options' => [
                'columns' => esc_html__('Tier columns', 'bricks-commerce-studio'),
                'rows'    => esc_html__('Tier rows', 'bricks-commerce-studio'),
            ],
            'default' => 'columns',
        ];

        $this->controls['showSavings'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Show unit savings badge', 'bricks-commerce-studio'),
            'type'    => 'checkbox',
            'default' => true,
        ];

        $this->controls['followConfigurator'] = [
            'tab'         => 'content',
            'label'       => esc_html__('Follow configurator selection', 'bricks-commerce-studio'),
            'type'        => 'checkbox',
            'default'     => true,
            'description' => esc_html__('Recalculate when the configurator on the same page changes.', 'bricks-commerce-studio'),
        ];
    }

    public function render(): void
    {
        $productId = (int) ($this->settings['productId'] ?? 0);
        $catalog = Catalog::forProduct($productId);
        $settings = Settings::all();
        $engine = new PricingEngine();
        $selection = Selection::fromInput($catalog, [], (int) $settings['min_quantity'], (int) $settings['max_quantity']);
        $matrix = $engine->matrix($catalog, $selection, (float) $settings['tax_rate']);
        $layout = ($this->settings['layout'] ?? 'columns') === 'rows' ? 'rows' : 'columns';

        $this->set_attribute('_root', 'class', ['bcs-volume', 'bcs-volume--' . $layout]);
        $this->set_attribute('_root', 'data-follow', !empty($this->settings['followConfigurator']) ? '1' : '0');

        echo "<div {$this->render_attributes('_root')}>";
        echo '<div class="bcs-volume__head">';
        echo '<div class="bcs-qty__control bcs-volume__qty">';
        echo '<button type="button" data-bcs-qty="-1" aria-label="' . esc_attr__('Decrease quantity', 'bricks-commerce-studio') . '">−</button>';
        echo '<input type="number" min="1" value="1" data-bcs-qty-input aria-label="' . esc_attr__('Quantity', 'bricks-commerce-studio') . '">';
        echo '<button type="button" data-bcs-qty="1" aria-label="' . esc_attr__('Increase quantity', 'bricks-commerce-studio') . '">+</button>';
        echo '</div>';
        if (!isset($this->settings['showSavings']) || !empty($this->settings['showSavings'])) {
            echo '<span class="bcs-badge" data-bcs-savings-badge></span>';
        }
        echo '</div>';

        echo '<div class="bcs-volume__grid" role="list">';
        foreach ($matrix as $row) {
            printf(
                '<div class="bcs-volume__tier%1$s" role="listitem" data-min="%2$d" data-max="%3$s" tabindex="0"><span class="bcs-volume__range">%4$s</span><span class="bcs-volume__unit" data-unit="%5$s">$%6$s</span><span class="bcs-volume__disc">%7$s</span></div>',
                $row['active'] ? ' is-active' : '',
                $row['min'],
                esc_attr($row['max'] === null ? '' : (string) $row['max']),
                esc_html($row['label'] . ' ' . __('units', 'bricks-commerce-studio')),
                esc_attr((string) $row['unit_price']),
                esc_html(number_format($row['unit_price'], 2)),
                esc_html($row['discount'] > 0 ? sprintf(__('Save %s%%', 'bricks-commerce-studio'), $row['discount']) : __('List price', 'bricks-commerce-studio'))
            );
        }
        echo '</div></div>';
    }
}
