<?php

declare(strict_types=1);

namespace Bcs\Bricks;

use Bcs\Catalog;
use Bcs\Pricing\PricingEngine;
use Bcs\Pricing\Selection;
use Bcs\Settings;

/**
 * Dynamic data tags:
 *   {bcs_unit_price}     unit price at quantity 1, or {bcs_unit_price:12} at quantity 12
 *   {bcs_volume_tier}    tier label and discount for the quantity
 *   {bcs_lead_time}      lead time in working days
 *   {bcs_spec_summary}   comma separated list of the default configuration
 */
final class DynamicTags
{
    public const TAGS = [
        'bcs_unit_price'   => 'BCS unit price',
        'bcs_volume_tier'  => 'BCS volume tier',
        'bcs_lead_time'    => 'BCS lead time',
        'bcs_spec_summary' => 'BCS spec summary',
    ];

    public static function hook(): void
    {
        add_filter('bricks/dynamic_tags_list', [self::class, 'register']);
        add_filter('bricks/dynamic_data/render_tag', [self::class, 'render'], 20, 3);
        add_filter('bricks/dynamic_data/render_content', [self::class, 'renderContent'], 20, 3);
        add_filter('bricks/frontend/render_data', [self::class, 'renderContent'], 20, 2);
    }

    public static function register(array $tags): array
    {
        foreach (self::TAGS as $name => $label) {
            $tags[] = [
                'name'  => '{' . $name . '}',
                'label' => $label,
                'group' => 'Commerce Studio',
            ];
        }
        return $tags;
    }

    public static function render(mixed $tag, mixed $post = null, string $context = 'text'): mixed
    {
        if (!is_string($tag)) {
            return $tag;
        }
        $value = self::resolve($tag, $post);
        return $value ?? $tag;
    }

    public static function renderContent(mixed $content, mixed $post = null, string $context = 'text'): mixed
    {
        if (!is_string($content) || !str_contains($content, '{bcs_')) {
            return $content;
        }

        return preg_replace_callback('/\{(bcs_[a-z_]+)(?::([^}]*))?\}/', static function (array $m) use ($post): string {
            $tag = $m[1] . (isset($m[2]) && $m[2] !== '' ? ':' . $m[2] : '');
            return self::resolve($tag, $post) ?? $m[0];
        }, $content);
    }

    public static function resolve(string $tag, mixed $post = null, ?array $request = null): ?string
    {
        $tag = trim($tag, '{} ');
        [$name, $arg] = array_pad(explode(':', $tag, 2), 2, null);

        if (!isset(self::TAGS[$name])) {
            return null;
        }

        $productId = is_object($post) && isset($post->ID) ? (int) $post->ID : (is_numeric($post) ? (int) $post : 0);
        $catalog = Catalog::forProduct($productId);
        $settings = Settings::all();

        $request ??= $_GET;
        $input = self::inputFromRequest($request, $arg);
        $selection = Selection::fromInput($catalog, $input, (int) $settings['min_quantity'], (int) $settings['max_quantity']);
        $quote = (new PricingEngine())->quote($catalog, $selection, (float) $settings['tax_rate']);

        return match ($name) {
            'bcs_unit_price'   => '$' . number_format($quote['unit_price'], 2),
            'bcs_volume_tier'  => sprintf('%s (−%s%%)', $quote['tier']['label'], rtrim(rtrim(number_format($quote['tier']['discount'], 1), '0'), '.')),
            'bcs_lead_time'    => sprintf('%d working days', $quote['lead_days']),
            'bcs_spec_summary' => implode(', ', array_map(static fn (string $s): string => (string) preg_replace('/^[^:]+:\s*/', '', $s), $quote['summary'])),
        };
    }

    /** Reads quantity and options from the shareable URL (?bcs_qty=12&bcs_frame=w800). */
    private static function inputFromRequest(array $request, ?string $arg): array
    {
        $input = ['options' => []];

        if ($arg !== null && ctype_digit($arg)) {
            $input['quantity'] = (int) $arg;
        } elseif (isset($request['bcs_qty'])) {
            $input['quantity'] = (int) $request['bcs_qty'];
        }

        foreach ($request as $key => $value) {
            if (!is_string($key) || !str_starts_with($key, 'bcs_') || $key === 'bcs_qty') {
                continue;
            }
            $group = substr($key, 4);
            $input['options'][$group] = is_array($value) ? array_map('strval', $value) : (str_contains((string) $value, ',') ? explode(',', (string) $value) : (string) $value);
        }

        return $input;
    }
}
