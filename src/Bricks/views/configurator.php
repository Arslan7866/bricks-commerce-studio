<?php
/**
 * Configurator markup. Expects $catalog, $quote, $steps, $settings and $element.
 *
 * @var array $catalog
 * @var array $quote
 * @var array<string, list<array>> $steps
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$heading = (string) ($element->settings['heading'] ?? __('Configure your conveyor line', 'bricks-commerce-studio'));
$showPresets = !empty($element->settings['showPresets']);
$showMatrix = !isset($element->settings['showMatrix']) || !empty($element->settings['showMatrix']);
$stepNames = array_keys($steps);
$money = static fn (float $v): string => '$' . number_format($v, 2);
?>
<div class="bcs-shell">
    <header class="bcs-head">
        <div>
            <p class="bcs-eyebrow"><?php echo esc_html__('B2B configurator', 'bricks-commerce-studio'); ?></p>
            <h2 class="bcs-title"><?php echo esc_html($heading); ?></h2>
        </div>
        <?php if ($showPresets) : ?>
        <div class="bcs-presets" role="group" aria-label="<?php esc_attr_e('Presets', 'bricks-commerce-studio'); ?>">
            <span class="bcs-presets__label"><?php esc_html_e('Start from', 'bricks-commerce-studio'); ?></span>
            <button type="button" class="bcs-chip" data-bcs-preset="standard"><?php esc_html_e('Standard line', 'bricks-commerce-studio'); ?></button>
            <button type="button" class="bcs-chip" data-bcs-preset="food"><?php esc_html_e('Food grade washdown', 'bricks-commerce-studio'); ?></button>
            <button type="button" class="bcs-chip" data-bcs-preset="indexing"><?php esc_html_e('Servo indexing cell', 'bricks-commerce-studio'); ?></button>
        </div>
        <?php endif; ?>
    </header>

    <ol class="bcs-steps" aria-label="<?php esc_attr_e('Configuration steps', 'bricks-commerce-studio'); ?>">
        <?php foreach ($stepNames as $i => $step) : ?>
        <li class="bcs-steps__item<?php echo $i === 0 ? ' is-active' : ''; ?>">
            <button type="button" class="bcs-steps__btn" data-bcs-step="<?php echo (int) $i; ?>" <?php echo $i === 0 ? 'aria-current="step"' : ''; ?>>
                <span class="bcs-steps__num"><?php echo (int) $i + 1; ?></span>
                <span><?php echo esc_html($step); ?></span>
            </button>
        </li>
        <?php endforeach; ?>
        <li class="bcs-steps__item">
            <button type="button" class="bcs-steps__btn" data-bcs-step="<?php echo count($stepNames); ?>">
                <span class="bcs-steps__num"><?php echo count($stepNames) + 1; ?></span>
                <span><?php esc_html_e('Review', 'bricks-commerce-studio'); ?></span>
            </button>
        </li>
    </ol>

    <div class="bcs-layout">
        <div class="bcs-panels">
            <?php foreach (array_values($steps) as $i => $groups) : ?>
            <section class="bcs-panel<?php echo $i === 0 ? ' is-active' : ''; ?>" data-bcs-panel="<?php echo (int) $i; ?>" aria-hidden="<?php echo $i === 0 ? 'false' : 'true'; ?>">
                <?php foreach ($groups as $group) : ?>
                <fieldset class="bcs-group" data-bcs-group="<?php echo esc_attr($group['id']); ?>" data-bcs-type="<?php echo esc_attr($group['type']); ?>">
                    <legend class="bcs-group__legend">
                        <span><?php echo esc_html($group['label']); ?></span>
                        <span class="bcs-group__hint"><?php echo $group['type'] === 'multi' ? esc_html__('Choose any', 'bricks-commerce-studio') : esc_html__('Choose one', 'bricks-commerce-studio'); ?></span>
                    </legend>
                    <div class="bcs-cards">
                        <?php foreach ($group['choices'] as $choice) :
                            $selected = is_array($quote['options'][$group['id']])
                                ? in_array($choice['id'], $quote['options'][$group['id']], true)
                                : $quote['options'][$group['id']] === $choice['id'];
                            $priceLabel = isset($choice['percent'])
                                ? sprintf('%+.0f%%', $choice['percent'])
                                : ((float) $choice['price'] === 0.0 ? __('Included', 'bricks-commerce-studio') : sprintf('%s$%s', $choice['price'] > 0 ? '+' : '−', number_format(abs((float) $choice['price']), 0)));
                        ?>
                        <label class="bcs-card<?php echo $selected ? ' is-selected' : ''; ?>">
                            <input type="<?php echo $group['type'] === 'multi' ? 'checkbox' : 'radio'; ?>"
                                   name="bcs-<?php echo esc_attr($group['id']); ?>"
                                   value="<?php echo esc_attr($choice['id']); ?>"
                                   <?php checked($selected); ?>>
                            <span class="bcs-card__check" aria-hidden="true"></span>
                            <span class="bcs-card__code"><?php echo esc_html($choice['code']); ?></span>
                            <span class="bcs-card__label"><?php echo esc_html($choice['label']); ?></span>
                            <?php if (!empty($choice['note'])) : ?>
                            <span class="bcs-card__note"><?php echo esc_html($choice['note']); ?></span>
                            <?php endif; ?>
                            <span class="bcs-card__price"><?php echo esc_html($priceLabel); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <?php endforeach; ?>
            </section>
            <?php endforeach; ?>

            <section class="bcs-panel bcs-review" data-bcs-panel="<?php echo count($steps); ?>" aria-hidden="true">
                <h3 class="bcs-group__legend"><?php esc_html_e('Specification summary', 'bricks-commerce-studio'); ?></h3>
                <dl class="bcs-spec" data-bcs-spec></dl>
            </section>

            <div class="bcs-nav">
                <button type="button" class="bcs-btn bcs-btn--ghost" data-bcs-prev disabled><?php esc_html_e('Back', 'bricks-commerce-studio'); ?></button>
                <button type="button" class="bcs-btn" data-bcs-next><?php esc_html_e('Continue', 'bricks-commerce-studio'); ?></button>
            </div>
        </div>

        <aside class="bcs-summary" aria-live="polite">
            <div class="bcs-summary__sku">
                <span class="bcs-summary__label"><?php esc_html_e('Configuration SKU', 'bricks-commerce-studio'); ?></span>
                <code data-bcs-sku><?php echo esc_html($quote['sku']); ?></code>
            </div>

            <div class="bcs-summary__price">
                <span class="bcs-summary__label"><?php esc_html_e('Unit price', 'bricks-commerce-studio'); ?></span>
                <span class="bcs-price" data-bcs-unit data-value="<?php echo esc_attr((string) $quote['unit_price']); ?>"><?php echo esc_html($money($quote['unit_price'])); ?></span>
                <span class="bcs-badge" data-bcs-tier-badge><?php echo esc_html(sprintf(__('Tier %1$s · −%2$s%%', 'bricks-commerce-studio'), $quote['tier']['label'], $quote['tier']['discount'])); ?></span>
            </div>

            <div class="bcs-qty">
                <label for="bcs-qty-input"><?php esc_html_e('Quantity', 'bricks-commerce-studio'); ?></label>
                <div class="bcs-qty__control">
                    <button type="button" data-bcs-qty="-1" aria-label="<?php esc_attr_e('Decrease quantity', 'bricks-commerce-studio'); ?>">−</button>
                    <input id="bcs-qty-input" type="number" inputmode="numeric" min="1" value="<?php echo (int) $quote['quantity']; ?>" data-bcs-qty-input>
                    <button type="button" data-bcs-qty="1" aria-label="<?php esc_attr_e('Increase quantity', 'bricks-commerce-studio'); ?>">+</button>
                </div>
                <p class="bcs-qty__next" data-bcs-next-tier></p>
            </div>

            <?php if ($showMatrix) : ?>
            <table class="bcs-matrix" data-bcs-matrix>
                <caption><?php esc_html_e('Volume pricing', 'bricks-commerce-studio'); ?></caption>
                <thead><tr><th scope="col"><?php esc_html_e('Qty', 'bricks-commerce-studio'); ?></th><th scope="col"><?php esc_html_e('Discount', 'bricks-commerce-studio'); ?></th><th scope="col"><?php esc_html_e('Unit', 'bricks-commerce-studio'); ?></th></tr></thead>
                <tbody></tbody>
            </table>
            <?php endif; ?>

            <ul class="bcs-lines" data-bcs-lines></ul>

            <dl class="bcs-totals">
                <div><dt><?php esc_html_e('Subtotal', 'bricks-commerce-studio'); ?></dt><dd data-bcs-subtotal><?php echo esc_html($money($quote['subtotal'])); ?></dd></div>
                <div class="bcs-totals__save"><dt><?php esc_html_e('Volume savings', 'bricks-commerce-studio'); ?></dt><dd data-bcs-savings><?php echo esc_html($money($quote['savings'])); ?></dd></div>
                <div class="bcs-totals__grand"><dt><?php esc_html_e('Quote total', 'bricks-commerce-studio'); ?></dt><dd data-bcs-total><?php echo esc_html($money($quote['total'])); ?></dd></div>
            </dl>

            <p class="bcs-lead"><?php esc_html_e('Lead time', 'bricks-commerce-studio'); ?> <strong data-bcs-lead><?php echo (int) $quote['lead_days']; ?></strong> <?php esc_html_e('working days', 'bricks-commerce-studio'); ?></p>
            <p class="bcs-ref"><?php esc_html_e('Ref', 'bricks-commerce-studio'); ?> <code data-bcs-hash><?php echo esc_html($quote['hash']); ?></code></p>

            <div class="bcs-alert" data-bcs-alert hidden role="alert"></div>

            <div class="bcs-summary__actions">
                <button type="button" class="bcs-btn bcs-btn--accent" data-bcs-add><?php esc_html_e('Add to quote', 'bricks-commerce-studio'); ?></button>
                <button type="button" class="bcs-btn bcs-btn--ghost" data-bcs-share><?php esc_html_e('Copy share link', 'bricks-commerce-studio'); ?></button>
            </div>
        </aside>
    </div>
</div>
