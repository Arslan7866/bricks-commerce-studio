<?php

declare(strict_types=1);

namespace Bcs\Rest;

use Bcs\Catalog;
use Bcs\Pricing\PricingEngine;
use Bcs\Pricing\Selection;
use Bcs\Pricing\TierTable;
use Bcs\Quote\QuoteRepository;
use Bcs\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class Routes
{
    private const NS = 'bcs/v1';

    public function __construct(
        private readonly PayloadValidator $validator = new PayloadValidator(),
        private readonly PricingEngine $engine = new PricingEngine(),
        private readonly QuoteRepository $quotes = new QuoteRepository(),
    ) {
    }

    public function register(): void
    {
        register_rest_route(self::NS, '/calculate', [
            'methods'             => 'POST',
            'callback'            => [$this, 'calculate'],
            'permission_callback' => [$this, 'checkNonce'],
        ]);

        register_rest_route(self::NS, '/quotes', [
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'createQuote'],
                'permission_callback' => [$this, 'checkNonce'],
            ],
            [
                'methods'             => 'GET',
                'callback'            => [$this, 'listQuotes'],
                'permission_callback' => [$this, 'canManage'],
            ],
        ]);

        register_rest_route(self::NS, '/presets', [
            'methods'             => 'GET',
            'callback'            => [$this, 'presets'],
            'permission_callback' => [$this, 'checkNonce'],
            'args'                => [
                'product_id' => ['type' => 'integer', 'default' => 0, 'sanitize_callback' => 'absint'],
            ],
        ]);
    }

    /**
     * Front-end requests carry the wp_rest nonce. Logged-in shop managers can
     * also call without it when using cookie auth from wp-admin.
     */
    public function checkNonce(WP_REST_Request $request): bool|WP_Error
    {
        $nonce = (string) $request->get_header('X-WP-Nonce');
        if ($nonce !== '' && wp_verify_nonce($nonce, 'wp_rest')) {
            return true;
        }
        if (is_user_logged_in() && current_user_can('read')) {
            return true;
        }
        return new WP_Error('bcs_invalid_nonce', __('Invalid or missing nonce.', 'bricks-commerce-studio'), ['status' => 403]);
    }

    public function canManage(WP_REST_Request $request): bool|WP_Error
    {
        if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) {
            return new WP_Error('bcs_forbidden', __('You cannot view quote requests.', 'bricks-commerce-studio'), ['status' => 403]);
        }
        return $this->checkNonce($request);
    }

    public function calculate(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $payload = $this->body($request);
        $productId = absint($payload['product_id'] ?? 0);
        $catalog = Catalog::forProduct($productId);

        $check = $this->validator->configuration($payload, $catalog);
        if (!$check['ok']) {
            return new WP_Error('bcs_invalid_payload', implode(' ', $check['errors']), ['status' => 422, 'errors' => $check['errors']]);
        }

        $settings = Settings::all();
        $selection = Selection::fromInput($catalog, $check['data'], (int) $settings['min_quantity'], (int) $settings['max_quantity']);
        $quote = $this->engine->quote($catalog, $selection, (float) $settings['tax_rate']);
        $quote['matrix'] = $this->engine->matrix($catalog, $selection, (float) $settings['tax_rate']);

        return new WP_REST_Response($quote, $quote['valid'] ? 200 : 409);
    }

    public function createQuote(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $payload = $this->body($request);
        $productId = absint($payload['product_id'] ?? 0);
        $catalog = Catalog::forProduct($productId);

        $check = $this->validator->quoteRequest($payload, $catalog);
        if (!$check['ok']) {
            return new WP_Error('bcs_invalid_payload', implode(' ', $check['errors']), ['status' => 422, 'errors' => $check['errors']]);
        }

        $settings = Settings::all();
        $items = $check['data']['items'];
        if ($items === []) {
            $items = [['product_id' => $productId, 'quantity' => $check['data']['quantity'], 'options' => $check['data']['options']]];
        }

        $priced = [];
        $total = 0.0;
        foreach ($items as $item) {
            $itemCatalog = Catalog::forProduct((int) ($item['product_id'] ?: $productId));
            $selection = Selection::fromInput($itemCatalog, $item, (int) $settings['min_quantity'], (int) $settings['max_quantity']);
            $quote = $this->engine->quote($itemCatalog, $selection, (float) $settings['tax_rate']);
            if (!$quote['valid']) {
                return new WP_Error('bcs_rule_violation', __('One of the configurations breaks a compatibility rule.', 'bricks-commerce-studio'), [
                    'status'     => 409,
                    'violations' => $quote['violations'],
                ]);
            }
            $priced[] = $quote;
            $total += $quote['total'];
        }

        $reference = sprintf('%s-%s-%04d', $settings['quote_prefix'], gmdate('ymd'), wp_rand(1, 9999));
        $id = $this->quotes->save($reference, $check['data']['customer'], $priced, PricingEngine::money($total));

        $this->notify($reference, $check['data']['customer'], $priced, $total);

        /** Fires after a quote request is stored. */
        do_action('bcs/quote_created', $id, $reference, $priced, $check['data']['customer']);

        return new WP_REST_Response([
            'id'        => $id,
            'reference' => $reference,
            'total'     => PricingEngine::money($total),
            'items'     => $priced,
        ], 201);
    }

    public function listQuotes(WP_REST_Request $request): WP_REST_Response
    {
        return new WP_REST_Response($this->quotes->recent((int) ($request->get_param('limit') ?? 20)), 200);
    }

    public function presets(WP_REST_Request $request): WP_REST_Response
    {
        $productId = absint($request->get_param('product_id') ?? 0);
        $catalog = Catalog::forProduct($productId);

        $presets = [
            [
                'id'      => 'standard',
                'label'   => 'Standard line',
                'options' => ['frame' => 'w600', 'length' => 'l6', 'material' => 'carbon', 'belt' => 'pvc', 'drive' => 'vfd', 'addons' => ['sides']],
            ],
            [
                'id'      => 'food',
                'label'   => 'Food grade washdown',
                'options' => ['frame' => 'w600', 'length' => 'l6', 'material' => 'ss316', 'belt' => 'pu', 'drive' => 'vfd', 'addons' => ['sides', 'washdown']],
            ],
            [
                'id'      => 'indexing',
                'label'   => 'Servo indexing cell',
                'options' => ['frame' => 'w400', 'length' => 'l3', 'material' => 'ss304', 'belt' => 'modular', 'drive' => 'servo', 'addons' => ['encoder', 'guards', 'io']],
            ],
        ];

        /** Filter saved configuration presets shown in the configurator. */
        $presets = (array) apply_filters('bcs/presets', $presets, $productId);

        return new WP_REST_Response([
            'catalog' => $catalog,
            'tiers'   => TierTable::fromCatalog($catalog)->all(),
            'presets' => $presets,
        ], 200);
    }

    private function body(WP_REST_Request $request): array
    {
        $json = $request->get_json_params();
        if (is_array($json)) {
            return $json;
        }
        return (array) $request->get_params();
    }

    private function notify(string $reference, array $customer, array $items, float $total): void
    {
        $to = (string) Settings::get('quote_email');
        if ($to === '') {
            $to = (string) get_option('admin_email');
        }
        if ($to === '' || !function_exists('wp_mail')) {
            return;
        }

        $lines = [sprintf('Quote request %s from %s (%s)', $reference, $customer['name'], $customer['company'])];
        foreach ($items as $item) {
            $lines[] = sprintf('%s x %d, total %s', $item['sku'], $item['quantity'], number_format($item['total'], 2));
            foreach ($item['summary'] as $line) {
                $lines[] = '  - ' . $line;
            }
        }
        $lines[] = 'Total: ' . number_format($total, 2);
        if ($customer['notes'] !== '') {
            $lines[] = 'Notes: ' . $customer['notes'];
        }

        wp_mail($to, sprintf('[%s] New quote request', $reference), implode("\n", $lines), [
            'Reply-To: ' . $customer['name'] . ' <' . $customer['email'] . '>',
        ]);
    }
}
