<?php

declare(strict_types=1);

namespace Bcs\Bricks\Elements;

if (!class_exists('\Bricks\Element')) {
    return;
}

class QuoteDrawerElement extends \Bricks\Element
{
    public $category = 'bcs';
    public $name = 'bcs-quote-drawer';
    public $icon = 'ti-receipt';
    public $scripts = ['bcs-quote-drawer'];

    public function get_label(): string
    {
        return esc_html__('Quote Drawer (RFQ)', 'bricks-commerce-studio');
    }

    public function get_keywords(): array
    {
        return ['quote', 'rfq', 'drawer', 'cart', 'b2b'];
    }

    public function enqueue_scripts(): void
    {
        wp_enqueue_style('bcs-studio');
        wp_enqueue_script('bcs-quote-drawer');
    }

    public function set_controls(): void
    {
        $this->controls['drawerId'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Drawer ID', 'bricks-commerce-studio'),
            'type'    => 'text',
            'default' => 'bcs-quote-drawer',
        ];

        $this->controls['title'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Title', 'bricks-commerce-studio'),
            'type'    => 'text',
            'default' => 'Your quote request',
        ];

        $this->controls['showTrigger'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Show floating trigger', 'bricks-commerce-studio'),
            'type'    => 'checkbox',
            'default' => true,
        ];

        $this->controls['successText'] = [
            'tab'     => 'content',
            'label'   => esc_html__('Success message', 'bricks-commerce-studio'),
            'type'    => 'textarea',
            'default' => 'Thanks. Your quote request is in and our sales team will reply by email.',
        ];
    }

    public function render(): void
    {
        $id = sanitize_html_class((string) ($this->settings['drawerId'] ?? 'bcs-quote-drawer')) ?: 'bcs-quote-drawer';
        $title = (string) ($this->settings['title'] ?? __('Your quote request', 'bricks-commerce-studio'));
        $success = (string) ($this->settings['successText'] ?? '');

        $this->set_attribute('_root', 'class', 'bcs-drawer-root');
        $this->set_attribute('_root', 'id', $id);
        $this->set_attribute('_root', 'data-success', $success);

        echo "<div {$this->render_attributes('_root')}>";

        if (!isset($this->settings['showTrigger']) || !empty($this->settings['showTrigger'])) {
            echo '<button type="button" class="bcs-drawer-trigger" data-bcs-drawer-open aria-controls="' . esc_attr($id) . '-panel" aria-expanded="false">';
            echo '<span>' . esc_html__('Quote', 'bricks-commerce-studio') . '</span><span class="bcs-drawer-trigger__count" data-bcs-quote-count>0</span></button>';
        }

        include BCS_PATH . 'src/Bricks/views/quote-drawer.php';

        echo '</div>';
    }
}
