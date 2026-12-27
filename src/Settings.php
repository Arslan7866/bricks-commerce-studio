<?php

declare(strict_types=1);

namespace Bcs;

final class Settings
{
    public const OPTION = 'bcs_settings';

    public static function defaults(): array
    {
        return [
            'tax_rate'        => 0.0,
            'default_product' => 0,
            'quote_email'     => '',
            'quote_prefix'    => 'RFQ',
            'min_quantity'    => 1,
            'max_quantity'    => 500,
        ];
    }

    public static function all(): array
    {
        $stored = function_exists('get_option') ? get_option(self::OPTION, []) : [];
        if (!is_array($stored)) {
            $stored = [];
        }
        $settings = array_merge(self::defaults(), $stored);

        /** Filter the merged plugin settings. */
        return (array) apply_filters('bcs/settings', $settings);
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    public static function sanitize(array $input): array
    {
        $clean = self::defaults();
        $clean['tax_rate'] = max(0.0, min(100.0, (float) ($input['tax_rate'] ?? 0)));
        $clean['default_product'] = max(0, (int) ($input['default_product'] ?? 0));
        $clean['quote_email'] = sanitize_email((string) ($input['quote_email'] ?? ''));
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($input['quote_prefix'] ?? 'RFQ')) ?? '');
        $clean['quote_prefix'] = $prefix !== '' ? substr($prefix, 0, 8) : 'RFQ';
        $clean['min_quantity'] = max(1, (int) ($input['min_quantity'] ?? 1));
        $clean['max_quantity'] = max($clean['min_quantity'], (int) ($input['max_quantity'] ?? 500));

        return $clean;
    }
}
