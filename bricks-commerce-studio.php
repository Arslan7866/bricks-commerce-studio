<?php
/**
 * Plugin Name:       Bricks Commerce Studio
 * Plugin URI:        https://github.com/Arslan7866/bricks-commerce-studio
 * Description:       B2B product configurator, volume pricing matrix and quote drawer as Bricks Builder elements, with dynamic data tags and a pricing rules engine for WooCommerce.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            Arsalan Akram
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bricks-commerce-studio
 * WC requires at least: 8.0
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('BCS_VERSION', '1.0.0');
define('BCS_FILE', __FILE__);
define('BCS_PATH', plugin_dir_path(__FILE__));
define('BCS_URL', plugin_dir_url(__FILE__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'Bcs\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BCS_PATH . 'src/' . $relative . '.php';
    if (is_readable($file)) {
        require $file;
    }
});

add_action('plugins_loaded', static function (): void {
    \Bcs\Plugin::instance()->boot();
}, 20);

register_activation_hook(__FILE__, static function (): void {
    \Bcs\Quote\QuoteRepository::install();
});
