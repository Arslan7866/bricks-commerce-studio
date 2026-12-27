<?php
/**
 * Renders the preview pages from the real plugin templates.
 * WordPress and Bricks functions are stubbed just enough to include the views.
 *
 *   php preview/build.php
 */

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/');
define('BCS_PATH', dirname(__DIR__) . '/');

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Bcs\\')) {
        require BCS_PATH . 'src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});

function apply_filters(string $hook, mixed $value, mixed ...$args): mixed { return $value; }
function add_filter(...$args): void {}
function add_action(...$args): void {}
function do_action(...$args): void {}
function __(string $t, string $d = ''): string { return $t; }
function esc_html__(string $t, string $d = ''): string { return htmlspecialchars($t); }
function esc_attr__(string $t, string $d = ''): string { return htmlspecialchars($t); }
function esc_html(mixed $t): string { return htmlspecialchars((string) $t); }
function esc_attr(mixed $t): string { return htmlspecialchars((string) $t); }
function esc_html_e(string $t, string $d = ''): void { echo htmlspecialchars($t); }
function esc_attr_e(string $t, string $d = ''): void { echo htmlspecialchars($t); }
function checked(mixed $a, mixed $b = true, bool $echo = true): string { $r = $a == $b ? 'checked="checked"' : ''; if ($echo) echo $r; return $r; }
function selected(mixed $a, mixed $b = true, bool $echo = true): string { $r = (string) $a === (string) $b ? 'selected="selected"' : ''; if ($echo) echo $r; return $r; }
function sanitize_html_class(string $c): string { return preg_replace('/[^A-Za-z0-9_-]/', '', $c) ?? ''; }
function wp_nonce_field(...$a): void { echo '<input type="hidden" name="bcs_settings_nonce" value="preview">'; }
function settings_errors(...$a): void {}
function submit_button(string $text): void { echo '<p class="submit"><button type="submit" class="button button-primary">' . htmlspecialchars($text) . '</button></p>'; }
function get_option(string $k, mixed $d = false): mixed { return $d; }

use Bcs\Catalog;
use Bcs\Pricing\PricingEngine;
use Bcs\Pricing\Selection;
use Bcs\Settings;

$catalog = Catalog::sample();
$catalog['product_id'] = 0;
$settings = Settings::defaults();
$engine = new PricingEngine();
$selection = Selection::fromInput($catalog, [], 1, 500);
$quote = $engine->quote($catalog, $selection, 0.0);
$matrix = $engine->matrix($catalog, $selection, 0.0);

$steps = [];
foreach ($catalog['groups'] as $group) {
    $steps[$group['step'] ?? 'Options'][] = $group;
}

$element = new class {
    public function __construct() {}
    public array $settings = ['heading' => 'Configure your conveyor line', 'showPresets' => true, 'showMatrix' => true];
};

ob_start();
include BCS_PATH . 'src/Bricks/views/configurator.php';
$configurator = ob_get_clean();

$id = 'bcs-quote-drawer';
$title = 'Your quote request';
ob_start();
include BCS_PATH . 'src/Bricks/views/quote-drawer.php';
$drawer = ob_get_clean();

$volume = '<div class="bcs-volume bcs-volume--columns" data-follow="1"><div class="bcs-volume__head"><div class="bcs-qty__control bcs-volume__qty">'
    . '<button type="button" data-bcs-qty="-1" aria-label="Decrease quantity">−</button>'
    . '<input type="number" min="1" value="1" data-bcs-qty-input aria-label="Quantity">'
    . '<button type="button" data-bcs-qty="1" aria-label="Increase quantity">+</button></div>'
    . '<span class="bcs-badge" data-bcs-savings-badge></span></div><div class="bcs-volume__grid" role="list">';
foreach ($matrix as $row) {
    $volume .= sprintf(
        '<div class="bcs-volume__tier%1$s" role="listitem" data-min="%2$d" data-max="%3$s" tabindex="0"><span class="bcs-volume__range">%4$s</span><span class="bcs-volume__unit" data-unit="%5$s">$%6$s</span><span class="bcs-volume__disc">%7$s</span></div>',
        $row['active'] ? ' is-active' : '',
        $row['min'],
        $row['max'] === null ? '' : (string) $row['max'],
        htmlspecialchars($row['label'] . ' units'),
        (string) $row['unit_price'],
        number_format($row['unit_price'], 2),
        $row['discount'] > 0 ? 'Save ' . $row['discount'] . '%' : 'List price'
    );
}
$volume .= '</div></div>';

$catalogJson = json_encode($catalog, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$presetsJson = json_encode([
    ['id' => 'standard', 'label' => 'Standard line', 'options' => ['frame' => 'w600', 'length' => 'l6', 'material' => 'carbon', 'belt' => 'pvc', 'drive' => 'vfd', 'addons' => ['sides']]],
    ['id' => 'food', 'label' => 'Food grade washdown', 'options' => ['frame' => 'w600', 'length' => 'l6', 'material' => 'ss316', 'belt' => 'pu', 'drive' => 'vfd', 'addons' => ['sides', 'washdown']]],
    ['id' => 'indexing', 'label' => 'Servo indexing cell', 'options' => ['frame' => 'w400', 'length' => 'l3', 'material' => 'ss304', 'belt' => 'modular', 'drive' => 'servo', 'addons' => ['encoder', 'guards', 'io']]],
], JSON_UNESCAPED_SLASHES);

$shell = static function (string $title, string $body, string $extraHead = '') use ($catalogJson, $presetsJson): string {
    return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title}</title>
<link rel="stylesheet" href="../assets/css/studio.css">
<link rel="stylesheet" href="preview.css">
{$extraHead}
</head>
<body>
{$body}
<script>window.BCS_PREVIEW = true; window.BCS_PREVIEW_CATALOG = {$catalogJson}; window.BCS_PREVIEW_PRESETS = {$presetsJson};</script>
<script src="../assets/js/bcs-pricing.js"></script>
<script src="../assets/js/bcs-configurator.js"></script>
<script src="../assets/js/bcs-volume-table.js"></script>
<script src="../assets/js/bcs-quote-drawer.js"></script>
<script src="preview.js"></script>
</body>
</html>
HTML;
};

$storefront = <<<HTML
<div class="pv-topbar"><span>Trade accounts: volume pricing applies automatically at checkout and on quotes.</span><span>Sales desk · Mon–Fri 8:00–17:00</span></div>
<header class="pv-header">
  <a class="pv-logo" href="index.html"><span class="pv-logo__mark"></span>Northline Conveying</a>
  <nav class="pv-nav"><a href="#">Conveyors</a><a href="#">Components</a><a class="is-active" href="index.html">Configurator</a><a href="#">Downloads</a><a href="admin.html">Pricing rules</a></nav>
  <div class="pv-header__actions"><a href="#">Account</a><button type="button" class="pv-quote-link" data-bcs-drawer-open>Quote <span data-bcs-quote-count>0</span></button></div>
</header>
<main class="pv-main">
  <nav class="pv-crumbs">Shop / Belt conveyors / CV-Series Modular Belt Conveyor</nav>
  <div class="bcs-configurator" data-product-id="0" data-quote-target="#bcs-quote-drawer">
    {$configurator}
  <section class="pv-volume-section">
    <div class="pv-section-head">
      <p class="bcs-eyebrow">Wholesale price list</p>
      <h2>Volume pricing for this configuration</h2>
      <p>Pick a tier or type a quantity. Prices follow the options selected above.</p>
    </div>
    {$volume}
  </section>
  </div>

</main>
<div class="bcs-drawer-root" id="bcs-quote-drawer" data-success="Thanks. Your quote request is in and our sales team will reply by email.">
  <button type="button" class="bcs-drawer-trigger" data-bcs-drawer-open aria-controls="bcs-quote-drawer-panel" aria-expanded="false"><span>Quote</span><span class="bcs-drawer-trigger__count" data-bcs-quote-count>0</span></button>
  {$drawer}
</div>
HTML;

file_put_contents(__DIR__ . '/index.html', $shell('CV-Series configurator preview', $storefront));

// Admin screen
$quotes = [
    ['reference' => 'RFQ-261218-0417', 'customer_name' => 'Marta Lindqvist', 'company' => 'Halden Foods AB', 'total' => 68412.50, 'status' => 'new'],
    ['reference' => 'RFQ-261217-2290', 'customer_name' => 'Owen Price', 'company' => 'Price Packaging Ltd', 'total' => 23190.00, 'status' => 'quoted'],
    ['reference' => 'RFQ-261215-8834', 'customer_name' => 'Daniel Okafor', 'company' => 'Lagos Bottling Co.', 'total' => 112480.75, 'status' => 'won'],
    ['reference' => 'RFQ-261212-1175', 'customer_name' => 'Sofia Marchetti', 'company' => 'Marchetti Logistica', 'total' => 9870.00, 'status' => 'quoted'],
];
$productId = 1842;
$settings['default_product'] = 1842;
$settings['quote_email'] = 'sales@example.com';
$settings['tax_rate'] = 0;

ob_start();
include BCS_PATH . 'src/Admin/views/settings.php';
$adminView = ob_get_clean();

$admin = <<<HTML
<div class="wp-admin">
  <div class="wp-bar"><span class="wp-bar__logo">W</span><span>Northline Conveying</span><span class="wp-bar__right">Howdy, Shop manager</span></div>
  <aside class="wp-menu">
    <a href="#">Dashboard</a>
    <a href="#">Posts</a>
    <a href="#">Media</a>
    <a href="#">Pages</a>
    <a href="#" class="wp-menu__parent">WooCommerce</a>
    <div class="wp-submenu"><a href="#">Orders</a><a href="#">Customers</a><a href="#">Reports</a><a href="#">Settings</a><a href="#" class="is-active">Commerce Studio</a></div>
    <a href="#">Products</a>
    <a href="#">Bricks</a>
    <a href="#">Appearance</a>
    <a href="#">Plugins</a>
  </aside>
  <div class="wp-content">
    {$adminView}
    <section class="bcs-elements-ref">
      <h2>Bricks elements in the Commerce Studio category</h2>
      <div class="bcs-elements-ref__grid">
        <div><strong>B2B Product Configurator</strong><span>Product ID, heading, presets, volume matrix, drawer selector, accent colour</span></div>
        <div><strong>Volume Pricing Table</strong><span>Product ID, tier columns or rows, savings badge, follow configurator</span></div>
        <div><strong>Quote Drawer (RFQ)</strong><span>Drawer ID, title, floating trigger, success message</span></div>
      </div>
      <p class="bcs-elements-ref__tags">Dynamic tags: <code>{bcs_unit_price}</code> <code>{bcs_volume_tier}</code> <code>{bcs_lead_time}</code> <code>{bcs_spec_summary}</code></p>
    </section>
  </div>
</div>
HTML;

file_put_contents(__DIR__ . '/admin.html', $shell('Commerce Studio pricing rules', $admin, '<link rel="stylesheet" href="../assets/css/admin.css">'));

echo "built preview/index.html and preview/admin.html\n";
