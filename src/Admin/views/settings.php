<?php
/**
 * @var array $settings
 * @var array $catalog
 * @var array $quotes
 * @var int   $productId
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$choiceOptions = [];
foreach ($catalog['groups'] as $group) {
    foreach ($group['choices'] as $choice) {
        $choiceOptions[$group['id'] . ':' . $choice['id']] = $group['label'] . ' / ' . $choice['label'];
    }
}
?>
<div class="wrap bcs-admin">
    <h1><?php esc_html_e('Commerce Studio', 'bricks-commerce-studio'); ?></h1>
    <?php settings_errors('bcs'); ?>

    <nav class="nav-tab-wrapper bcs-admin__tabs">
        <a href="#rules" class="nav-tab nav-tab-active"><?php esc_html_e('Pricing rules', 'bricks-commerce-studio'); ?></a>
        <a href="#quotes" class="nav-tab"><?php esc_html_e('Quote requests', 'bricks-commerce-studio'); ?></a>
        <a href="#elements" class="nav-tab"><?php esc_html_e('Bricks elements', 'bricks-commerce-studio'); ?></a>
    </nav>

    <form method="post" class="bcs-admin__grid">
        <?php wp_nonce_field('bcs_save_settings', 'bcs_settings_nonce'); ?>

        <section class="bcs-admin__card">
            <h2><?php esc_html_e('General', 'bricks-commerce-studio'); ?></h2>
            <table class="form-table" role="presentation">
                <tr><th><label for="bcs-product"><?php esc_html_e('Catalogue product ID', 'bricks-commerce-studio'); ?></label></th>
                    <td><input id="bcs-product" name="bcs[default_product]" type="number" value="<?php echo (int) $productId; ?>"></td></tr>
                <tr><th><label for="bcs-tax"><?php esc_html_e('Tax rate (%)', 'bricks-commerce-studio'); ?></label></th>
                    <td><input id="bcs-tax" name="bcs[tax_rate]" type="number" step="0.01" value="<?php echo esc_attr((string) $settings['tax_rate']); ?>"></td></tr>
                <tr><th><label for="bcs-email"><?php esc_html_e('Quote notification email', 'bricks-commerce-studio'); ?></label></th>
                    <td><input id="bcs-email" name="bcs[quote_email]" type="email" value="<?php echo esc_attr((string) $settings['quote_email']); ?>"></td></tr>
                <tr><th><label for="bcs-prefix"><?php esc_html_e('Quote reference prefix', 'bricks-commerce-studio'); ?></label></th>
                    <td><input id="bcs-prefix" name="bcs[quote_prefix]" type="text" value="<?php echo esc_attr((string) $settings['quote_prefix']); ?>"></td></tr>
            </table>
        </section>

        <section class="bcs-admin__card">
            <h2><?php esc_html_e('Volume tiers', 'bricks-commerce-studio'); ?></h2>
            <table class="widefat striped bcs-admin__tiers">
                <thead><tr><th><?php esc_html_e('Min qty', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('Max qty', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('Discount %', 'bricks-commerce-studio'); ?></th></tr></thead>
                <tbody>
                <?php foreach ($catalog['tiers'] as $i => $tier) : ?>
                    <tr>
                        <td><input type="number" name="bcs_tiers[<?php echo (int) $i; ?>][min]" value="<?php echo (int) $tier['min']; ?>"></td>
                        <td><input type="number" name="bcs_tiers[<?php echo (int) $i; ?>][max]" value="<?php echo esc_attr($tier['max'] === null ? '' : (string) $tier['max']); ?>" placeholder="∞"></td>
                        <td><input type="number" step="0.1" name="bcs_tiers[<?php echo (int) $i; ?>][discount]" value="<?php echo esc_attr((string) $tier['discount']); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="bcs-admin__card bcs-admin__card--wide">
            <h2><?php esc_html_e('Compatibility rules', 'bricks-commerce-studio'); ?></h2>
            <table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Type', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('When', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('Then', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('Message', 'bricks-commerce-studio'); ?></th></tr></thead>
                <tbody>
                <?php foreach ($catalog['rules'] as $i => $rule) :
                    $target = $rule['type'] === 'excludes' ? $rule['blocks'] : $rule['needs']; ?>
                    <tr>
                        <td><select name="bcs_rules[<?php echo (int) $i; ?>][type]">
                            <option value="requires" <?php selected($rule['type'], 'requires'); ?>><?php esc_html_e('Requires', 'bricks-commerce-studio'); ?></option>
                            <option value="excludes" <?php selected($rule['type'], 'excludes'); ?>><?php esc_html_e('Excludes', 'bricks-commerce-studio'); ?></option>
                        </select></td>
                        <td><select name="bcs_rules[<?php echo (int) $i; ?>][when]">
                            <?php foreach ($choiceOptions as $key => $label) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($key, $rule['when']['group'] . ':' . $rule['when']['choice']); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select></td>
                        <td><select name="bcs_rules[<?php echo (int) $i; ?>][target]">
                            <?php foreach ($choiceOptions as $key => $label) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($key, $target['group'] . ':' . $target['choice']); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select></td>
                        <td><input type="text" class="regular-text" name="bcs_rules[<?php echo (int) $i; ?>][message]" value="<?php echo esc_attr($rule['message']); ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="bcs-admin__card bcs-admin__card--wide" id="quotes">
            <h2><?php esc_html_e('Recent quote requests', 'bricks-commerce-studio'); ?></h2>
            <table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Reference', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('Customer', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('Company', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('Total', 'bricks-commerce-studio'); ?></th><th><?php esc_html_e('Status', 'bricks-commerce-studio'); ?></th></tr></thead>
                <tbody>
                <?php if ($quotes === []) : ?>
                    <tr><td colspan="5"><?php esc_html_e('No quote requests yet.', 'bricks-commerce-studio'); ?></td></tr>
                <?php endif; ?>
                <?php foreach ($quotes as $quote) : ?>
                    <tr>
                        <td><?php echo esc_html($quote['reference']); ?></td>
                        <td><?php echo esc_html($quote['customer_name']); ?></td>
                        <td><?php echo esc_html($quote['company']); ?></td>
                        <td><?php echo esc_html(number_format((float) $quote['total'], 2)); ?></td>
                        <td><?php echo esc_html($quote['status']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <?php submit_button(__('Save changes', 'bricks-commerce-studio')); ?>
    </form>
</div>
