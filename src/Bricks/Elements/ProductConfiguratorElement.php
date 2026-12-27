<?php

declare(strict_types=1);

namespace Bcs\Bricks\Elements;

use Bcs\Catalog;
use Bcs\Pricing\PricingEngine;
use Bcs\Pricing\Selection;
use Bcs\Settings;

if (!class_exists('\Bricks\Element')) {
    return;
}

class ProductConfiguratorElement extends \Bricks\Element
{
    public $category = 'bcs';
    public $name = 'bcs-configurator';
    public $icon = 'ti-layout-slider-alt';
    public $css_selector = '.bcs-configurator';
    public $scripts = ['bcs-configurator'];

    public function get_label(): string
    {
        return esc_html__('B2B Product Configurator', 'bricks-commerce-studio');
    }

    public function get_keywords(): array
    {
        return ['configurator', 'b2b', 'quote', 'woocommerce', 'pricing'];
    }

    public function enqueue_scripts(): void
    {
        wp_enqueue_style('bcs-studio');
        wp_enqueue_script('bcs-configurator');
    }

    public function set_controls(): void
    {
        $this->controls['productId'] = [
            'tab'         => 'content',
            'label'       => esc_html__('WooCommerce product ID', 'bricks-commerce-studio'),
            'type'        => 'number',
            'placeholder' => '0',
            'description' => esc_html__('Leave empty to use the product of the current page.', 'bricks-commerce-studio'),
        ];

        $this->controls['heading'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Heading', 'bricks-commerce-studio'),
            'type'    => 'text',
            'default' => 'Configure your conveyor line',
        ];

        $this->controls['showPresets'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Show presets', 'bricks-commerce-studio'),
            'type'    => 'checkbox',
            'default' => true,
        ];

        $this->controls['showMatrix'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Show volume matrix', 'bricks-commerce-studio'),
            'type'    => 'checkbox',
            'default' => true,
        ];

        $this->controls['quoteTarget'] = [
            'tab'         => 'content',
            'label'       => esc_html__('Quote drawer selector', 'bricks-commerce-studio'),
            'type'        => 'text',
            'default'     => '#bcs-quote-drawer',
            'description' => esc_html__('CSS selector of the Quote Drawer element on this page.', 'bricks-commerce-studio'),
        ];

        $this->controls['accent'] = [
            'tab'   => 'style',
            'label' => esc_html__('Accent colour', 'bricks-commerce-studio'),
            'type'  => 'color',
            'css'   => [['property' => '--bcs-accent', 'selector' => '']],
        ];
    }

    public function render(): void
    {
        $productId = (int) ($this->settings['productId'] ?? 0);
        if ($productId === 0 && function_exists('is_product') && is_product()) {
            $productId = (int) get_the_ID();
        }

        $catalog = Catalog::forProduct($productId);
        $settings = Settings::all();
        $engine = new PricingEngine();
        $selection = Selection::fromInput($catalog, [], (int) $settings['min_quantity'], (int) $settings['max_quantity']);
        $quote = $engine->quote($catalog, $selection, (float) $settings['tax_rate']);

        $this->set_attribute('_root', 'class', 'bcs-configurator');
        $this->set_attribute('_root', 'data-product-id', (string) $productId);
        $this->set_attribute('_root', 'data-quote-target', (string) ($this->settings['quoteTarget'] ?? '#bcs-quote-drawer'));

        $steps = [];
        foreach ($catalog['groups'] as $group) {
            $steps[$group['step'] ?? 'Options'][] = $group;
        }

        echo "<div {$this->render_attributes('_root')}>";

        $element = $this;
        include BCS_PATH . 'src/Bricks/views/configurator.php';

        echo '</div>';
    }
}
