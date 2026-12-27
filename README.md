# Bricks Commerce Studio

A WordPress plugin that adds a B2B product configurator, a volume pricing table and a quote request drawer to Bricks Builder. Prices, SKUs, lead times and compatibility checks come from one pricing engine that runs in PHP on the server and is mirrored in plain JavaScript for instant feedback in the browser.

The sample catalogue is a modular belt conveyor (CV-Series) with frame width, length, material, belt, drive and add-on choices. Swap it for your own product through post meta or the `bcs/catalog` filter.

## Screenshots

Configurator with live SKU, tiered unit price and the volume price list:

![Configurator](docs/screenshots/configurator-bricks.png)

Quote drawer with two saved configurations and the RFQ form:

![Quote drawer](docs/screenshots/quote-drawer.png)

Pricing rules screen under WooCommerce:

![Pricing rules](docs/screenshots/admin-pricing-rules.png)

## Requirements

- WordPress 6.4 or newer
- PHP 8.2 or newer
- Bricks Builder 1.9 or newer (elements are skipped when Bricks is not active)
- WooCommerce 8.0 or newer for product meta and the admin menu

## Installation

1. Copy the plugin folder to `wp-content/plugins/bricks-commerce-studio`.
2. Activate it from the Plugins screen. Activation creates the `wp_bcs_quotes` table.
3. Open WooCommerce > Commerce Studio to set the catalogue product, tax rate and quote email.
4. In Bricks, open the Commerce Studio category and drop in the elements you need.

## Bricks elements

| Element | What it does | Main controls |
| --- | --- | --- |
| B2B Product Configurator | Multi-step option builder with presets, live SKU, unit price, volume matrix, lead time and Add to quote | Product ID, heading, presets, volume matrix, drawer selector, accent colour |
| Volume Pricing Table | Tier grid with a quantity selector and a per-unit savings badge. Follows the configurator on the same page | Product ID, columns or rows, savings badge, follow configurator |
| Quote Drawer (RFQ) | Slide-over quote cart that stores configurations for the session and posts the RFQ to the REST API | Drawer ID, title, floating trigger, success message |

The configurator writes the current selection to the URL (`?bcs_qty=12&bcs_frame=w800&bcs_addons=sides,guards`), so a configuration can be shared by link. Option cards work with the arrow keys, and the drawer traps focus and closes on Escape.

## Dynamic tags

| Tag | Output for the sample catalogue |
| --- | --- |
| `{bcs_unit_price}` | Unit price at quantity 1, `$7,200.00` |
| `{bcs_unit_price:10}` | Unit price at quantity 10, `$6,408.00` |
| `{bcs_volume_tier}` | Tier range and discount, `10–24 (−11%)` |
| `{bcs_lead_time}` | Lead time, `15 working days` |
| `{bcs_spec_summary}` | Selected choices separated by commas |

When the page URL carries `bcs_*` parameters, the tags use that configuration instead of the defaults.

## Pricing rules

The engine works in this order:

1. Base price plus flat option prices.
2. Percentage modifiers (for example stainless steel +18%) on that subtotal.
3. Volume discount for the quantity tier.
4. Quantity, then tax.

Default tiers:

| Quantity | Discount |
| --- | --- |
| 1–4 | 0% |
| 5–9 | 6% |
| 10–24 | 11% |
| 25–49 | 16% |
| 50+ | 21% |

Compatibility rules are either `requires` (servo drive needs the encoder kit) or `excludes` (aluminium profile cannot be used with the 1000 mm frame). Conflicting choices are greyed out in the builder, and a quote that breaks a rule is rejected by the REST API with status 409.

Each quote gets a 10 character hash built from the product, options, quantity and total. The same configuration always gives the same hash.

## REST API

All routes are under `/wp-json/bcs/v1` and expect the `X-WP-Nonce` header with a `wp_rest` nonce.

| Route | Method | Access | Purpose |
| --- | --- | --- | --- |
| `/calculate` | POST | Nonce | Price a configuration, returns the quote and tier matrix |
| `/quotes` | POST | Nonce | Store an RFQ with customer details and one or more configurations |
| `/quotes` | GET | Nonce + `manage_woocommerce` | List recent quote requests |
| `/presets` | GET | Nonce | Catalogue, tiers and saved presets |

Example:

```bash
curl -X POST https://example.com/wp-json/bcs/v1/calculate \
  -H "Content-Type: application/json" \
  -H "X-WP-Nonce: <nonce>" \
  -d '{"product_id":1842,"quantity":12,"options":{"frame":"w800","addons":["sides","guards"]}}'
```

Payloads are checked against the catalogue. Unknown groups or choices, quantities outside 1 to 10000 and invalid emails return 422 with a list of errors.

## Hooks and filters

| Hook | Type | Use |
| --- | --- | --- |
| `bcs/loaded` | action | Plugin is ready. Register add-ons here |
| `bcs/addons_loaded` | action | Runs after add-ons registered |
| `bcs/addon_enabled` | filter | Return false to stop an add-on by slug |
| `bcs/addon_registered` | action | An add-on was registered |
| `bcs/settings` | filter | Change plugin settings at runtime |
| `bcs/catalog` | filter | Replace or edit the catalogue for a product |
| `bcs/volume_tiers` | filter | Change tier ranges or discounts |
| `bcs/compatibility_rules` | filter | Add or remove compatibility rules |
| `bcs/configured_unit_price` | filter | Adjust the unit price before the volume discount |
| `bcs/lead_time_days` | filter | Adjust lead time |
| `bcs/quote` | filter | Change the finished quote array |
| `bcs/presets` | filter | Change the presets returned by the REST API |
| `bcs/bricks_elements` | filter | Register extra Bricks elements |
| `bcs/bricks_element_file` | filter | Point to an element file outside the plugin |
| `bcs/quote_created` | action | An RFQ was stored |

### Add-ons

An add-on implements `Bcs\Addons\AddonInterface` and registers itself on `bcs/loaded`:

```php
add_action('bcs/loaded', function () {
    \Bcs\Addons\AddonRegistry::add(new Contract_Pricing_Addon());
});
```

Price changes that depend on the customer, such as contract or customer group discounts, can be added with `Bcs\Pricing\ModifierRegistry::add()`. Modifiers run in priority order before the quote hash is created.

Front-end scripts fire `bcs:quote` whenever the price changes and `bcs:add-to-quote` when a configuration is added to the drawer.

## Preview without WordPress

```bash
php preview/build.php
php -S 127.0.0.1:5178
```

Then open `http://127.0.0.1:5178/preview/index.html`. Add `?drawer=open` to see the quote drawer with sample items, and open `preview/admin.html` for the pricing rules screen. The preview loads the same CSS, JavaScript and PHP templates the plugin uses.

## Tests

```bash
php phpunit.phar
```

The suite covers tier pricing, percentage and flat modifiers, compatibility rules, quote totals, tax, lead time, quote hashes, dynamic tags, REST payload validation and the add-on registry.

## License

GPL-2.0-or-later.
