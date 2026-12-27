<?php

declare(strict_types=1);

namespace Bcs\Admin;

use Bcs\Catalog;
use Bcs\Quote\QuoteRepository;
use Bcs\Settings;

final class SettingsPage
{
    public function hook(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'save']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
    }

    public function menu(): void
    {
        add_submenu_page(
            'woocommerce',
            __('Commerce Studio', 'bricks-commerce-studio'),
            __('Commerce Studio', 'bricks-commerce-studio'),
            'manage_woocommerce',
            'bcs-settings',
            [$this, 'render']
        );
    }

    public function assets(string $hook): void
    {
        if ($hook !== 'woocommerce_page_bcs-settings') {
            return;
        }
        wp_enqueue_style('bcs-admin');
    }

    public function save(): void
    {
        if (!isset($_POST['bcs_settings_nonce'])) {
            return;
        }
        if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) {
            return;
        }
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bcs_settings_nonce'])), 'bcs_save_settings')) {
            return;
        }

        $input = wp_unslash($_POST['bcs'] ?? []);
        update_option(Settings::OPTION, Settings::sanitize(is_array($input) ? $input : []));

        $productId = absint($input['default_product'] ?? 0);
        if ($productId > 0 && isset($_POST['bcs_tiers']) && is_array($_POST['bcs_tiers'])) {
            $catalog = Catalog::forProduct($productId);
            $catalog['tiers'] = self::sanitizeTiers(wp_unslash($_POST['bcs_tiers']));
            if (isset($_POST['bcs_rules']) && is_array($_POST['bcs_rules'])) {
                $catalog['rules'] = self::sanitizeRules(wp_unslash($_POST['bcs_rules']), $catalog);
            }
            update_post_meta($productId, Catalog::META_KEY, $catalog);
        }

        add_settings_error('bcs', 'saved', __('Settings saved.', 'bricks-commerce-studio'), 'updated');
    }

    public static function sanitizeTiers(array $rows): array
    {
        $tiers = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['min'])) {
                continue;
            }
            $min = max(1, (int) $row['min']);
            $max = isset($row['max']) && $row['max'] !== '' ? max($min, (int) $row['max']) : null;
            $tiers[] = ['min' => $min, 'max' => $max, 'discount' => max(0.0, min(90.0, (float) ($row['discount'] ?? 0)))];
        }
        usort($tiers, static fn (array $a, array $b): int => $a['min'] <=> $b['min']);
        return $tiers;
    }

    public static function sanitizeRules(array $rows, array $catalog): array
    {
        $rules = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $type = ($row['type'] ?? '') === 'excludes' ? 'excludes' : 'requires';
            [$wg, $wc] = array_pad(explode(':', (string) ($row['when'] ?? '')), 2, '');
            [$tg, $tc] = array_pad(explode(':', (string) ($row['target'] ?? '')), 2, '');

            $whenGroup = Catalog::findGroup($catalog, $wg);
            $targetGroup = Catalog::findGroup($catalog, $tg);
            if ($whenGroup === null || $targetGroup === null) {
                continue;
            }
            if (Catalog::findChoice($whenGroup, $wc) === null || Catalog::findChoice($targetGroup, $tc) === null) {
                continue;
            }

            $rule = [
                'type'    => $type,
                'when'    => ['group' => $wg, 'choice' => $wc],
                'message' => sanitize_text_field((string) ($row['message'] ?? '')),
            ];
            $rule[$type === 'excludes' ? 'blocks' : 'needs'] = ['group' => $tg, 'choice' => $tc];
            $rules[] = $rule;
        }
        return $rules;
    }

    public function render(): void
    {
        $settings = Settings::all();
        $productId = (int) $settings['default_product'];
        $catalog = Catalog::forProduct($productId);
        $quotes = (new QuoteRepository())->recent(10);

        include BCS_PATH . 'src/Admin/views/settings.php';
    }
}
