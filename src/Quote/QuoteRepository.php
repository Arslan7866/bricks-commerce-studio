<?php

declare(strict_types=1);

namespace Bcs\Quote;

final class QuoteRepository
{
    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'bcs_quotes';
    }

    public static function install(): void
    {
        global $wpdb;
        $table = self::table();
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            reference varchar(32) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'new',
            customer_name varchar(190) NOT NULL,
            customer_email varchar(190) NOT NULL,
            company varchar(190) NOT NULL DEFAULT '',
            payload longtext NOT NULL,
            total decimal(14,2) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY reference (reference),
            KEY customer_email (customer_email)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public function save(string $reference, array $customer, array $items, float $total): int
    {
        global $wpdb;

        $wpdb->insert(self::table(), [
            'reference'      => $reference,
            'status'         => 'new',
            'customer_name'  => $customer['name'],
            'customer_email' => $customer['email'],
            'company'        => $customer['company'],
            'payload'        => wp_json_encode(['customer' => $customer, 'items' => $items]),
            'total'          => $total,
            'created_at'     => current_time('mysql', true),
        ]);

        return (int) $wpdb->insert_id;
    }

    public function recent(int $limit = 20): array
    {
        global $wpdb;
        $limit = max(1, min(100, $limit));
        $table = self::table();
        return (array) $wpdb->get_results($wpdb->prepare("SELECT id, reference, status, customer_name, customer_email, company, total, created_at FROM {$table} ORDER BY id DESC LIMIT %d", $limit), ARRAY_A);
    }
}
