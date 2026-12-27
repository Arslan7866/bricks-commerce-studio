<?php
/**
 * @var string $id
 * @var string $title
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="bcs-drawer-backdrop" data-bcs-drawer-close hidden></div>
<aside class="bcs-drawer" id="<?php echo esc_attr($id); ?>-panel" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr($id); ?>-title" aria-hidden="true">
    <header class="bcs-drawer__head">
        <div>
            <p class="bcs-eyebrow"><?php esc_html_e('Request for quotation', 'bricks-commerce-studio'); ?></p>
            <h2 id="<?php echo esc_attr($id); ?>-title"><?php echo esc_html($title); ?></h2>
        </div>
        <button type="button" class="bcs-drawer__close" data-bcs-drawer-close aria-label="<?php esc_attr_e('Close quote drawer', 'bricks-commerce-studio'); ?>">&times;</button>
    </header>

    <div class="bcs-drawer__body">
        <ul class="bcs-quote-items" data-bcs-quote-items></ul>
        <p class="bcs-quote-empty" data-bcs-quote-empty><?php esc_html_e('No configurations added yet. Build one in the configurator and choose Add to quote.', 'bricks-commerce-studio'); ?></p>

        <dl class="bcs-totals" data-bcs-quote-totals hidden>
            <div><dt><?php esc_html_e('Items', 'bricks-commerce-studio'); ?></dt><dd data-bcs-quote-units>0</dd></div>
            <div class="bcs-totals__save"><dt><?php esc_html_e('Volume savings', 'bricks-commerce-studio'); ?></dt><dd data-bcs-quote-savings>$0.00</dd></div>
            <div class="bcs-totals__grand"><dt><?php esc_html_e('Estimated total', 'bricks-commerce-studio'); ?></dt><dd data-bcs-quote-total>$0.00</dd></div>
        </dl>

        <form class="bcs-rfq" data-bcs-rfq novalidate>
            <div class="bcs-field"><label><?php esc_html_e('Full name', 'bricks-commerce-studio'); ?><input name="name" type="text" autocomplete="name" required></label></div>
            <div class="bcs-field"><label><?php esc_html_e('Work email', 'bricks-commerce-studio'); ?><input name="email" type="email" autocomplete="email" required></label></div>
            <div class="bcs-field"><label><?php esc_html_e('Company', 'bricks-commerce-studio'); ?><input name="company" type="text" autocomplete="organization"></label></div>
            <div class="bcs-field"><label><?php esc_html_e('Phone', 'bricks-commerce-studio'); ?><input name="phone" type="tel" autocomplete="tel"></label></div>
            <div class="bcs-field bcs-field--wide"><label><?php esc_html_e('Project notes', 'bricks-commerce-studio'); ?><textarea name="notes" rows="3"></textarea></label></div>
            <button type="submit" class="bcs-btn bcs-btn--accent bcs-field--wide"><?php esc_html_e('Send quote request', 'bricks-commerce-studio'); ?></button>
            <p class="bcs-rfq__status bcs-field--wide" data-bcs-rfq-status role="status"></p>
        </form>
    </div>
</aside>
