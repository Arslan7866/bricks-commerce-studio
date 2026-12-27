<?php

declare(strict_types=1);

namespace Bcs;

use Bcs\Admin\SettingsPage;
use Bcs\Bricks\DynamicTags;
use Bcs\Bricks\ElementRegistry;
use Bcs\Quote\QuoteRepository;
use Bcs\Rest\Routes;

final class Plugin
{
    private static ?self $instance = null;

    private bool $booted = false;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', [$this, 'woocommerceMissingNotice']);
        }

        load_plugin_textdomain('bricks-commerce-studio', false, dirname(plugin_basename(BCS_FILE)) . '/languages');

        add_action('init', [$this, 'registerAssets']);
        add_action('rest_api_init', [new Routes(), 'register']);

        ElementRegistry::hook();
        DynamicTags::hook();

        if (is_admin()) {
            (new SettingsPage())->hook();
        }

        /**
         * Fires once the plugin has registered its services.
         * Add-ons hook here to register option types, pricing modifiers or extra elements.
         */
        do_action('bcs/loaded', $this);

        /** Fires after add-ons had a chance to register themselves. */
        do_action('bcs/addons_loaded', \Bcs\Addons\AddonRegistry::all());
    }

    public function registerAssets(): void
    {
        wp_register_style('bcs-studio', BCS_URL . 'assets/css/studio.css', [], BCS_VERSION);
        wp_register_style('bcs-admin', BCS_URL . 'assets/css/admin.css', [], BCS_VERSION);

        wp_register_script('bcs-pricing', BCS_URL . 'assets/js/bcs-pricing.js', [], BCS_VERSION, true);
        wp_register_script('bcs-configurator', BCS_URL . 'assets/js/bcs-configurator.js', ['bcs-pricing'], BCS_VERSION, true);
        wp_register_script('bcs-volume-table', BCS_URL . 'assets/js/bcs-volume-table.js', ['bcs-pricing'], BCS_VERSION, true);
        wp_register_script('bcs-quote-drawer', BCS_URL . 'assets/js/bcs-quote-drawer.js', ['bcs-pricing'], BCS_VERSION, true);

        $settings = Settings::all();

        wp_localize_script('bcs-pricing', 'bcsConfig', [
            'restUrl'  => esc_url_raw(rest_url('bcs/v1/')),
            'nonce'    => wp_create_nonce('wp_rest'),
            'currency' => function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'USD',
            'locale'   => str_replace('_', '-', get_locale()),
            'taxRate'  => (float) $settings['tax_rate'],
            'catalog'  => Catalog::forProduct((int) $settings['default_product']),
            'i18n'     => [
                'added'      => __('Added to quote', 'bricks-commerce-studio'),
                'ruleFailed' => __('This combination is not available.', 'bricks-commerce-studio'),
                'sent'       => __('Quote request sent. We will reply by email.', 'bricks-commerce-studio'),
                'failed'     => __('Could not send the quote request. Please try again.', 'bricks-commerce-studio'),
            ],
        ]);
    }

    public function woocommerceMissingNotice(): void
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }
        echo '<div class="notice notice-warning"><p>';
        echo esc_html__('Bricks Commerce Studio needs WooCommerce for cart and product data. The configurator still renders, but quotes will be stored locally only.', 'bricks-commerce-studio');
        echo '</p></div>';
    }
}
