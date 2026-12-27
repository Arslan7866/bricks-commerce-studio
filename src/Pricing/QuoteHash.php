<?php

declare(strict_types=1);

namespace Bcs\Pricing;

/**
 * Short deterministic reference for a configuration. Same product, options and
 * quantity always produce the same hash, so sales can match a shared link to a quote.
 */
final class QuoteHash
{
    public static function make(array $catalog, array $quote): string
    {
        $payload = [
            'product'  => (int) ($catalog['product_id'] ?? 0),
            'prefix'   => (string) ($catalog['sku_prefix'] ?? ''),
            'options'  => self::canonical($quote['options']),
            'quantity' => (int) $quote['quantity'],
            'total'    => number_format((float) $quote['total'], 2, '.', ''),
        ];

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        return strtoupper(substr(hash('sha256', (string) $json), 0, 10));
    }

    private static function canonical(array $options): array
    {
        ksort($options);
        foreach ($options as $key => $value) {
            if (is_array($value)) {
                sort($value);
                $options[$key] = array_values($value);
            }
        }
        return $options;
    }
}
