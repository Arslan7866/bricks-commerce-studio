<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/');
define('BCS_PATH', dirname(__DIR__) . '/');

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Bcs\\')) {
        require BCS_PATH . 'src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});

/** Hook overrides set by tests: name => callable */
$GLOBALS['bcs_test_filters'] = [];

function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
{
    if (isset($GLOBALS['bcs_test_filters'][$hook])) {
        return ($GLOBALS['bcs_test_filters'][$hook])($value, ...$args);
    }
    return $value;
}

function get_option(string $key, mixed $default = false): mixed
{
    return $GLOBALS['bcs_test_options'][$key] ?? $default;
}

function sanitize_email(string $email): string
{
    return (string) filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

function is_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function sanitize_text_field(string $text): string
{
    return trim(strip_tags($text));
}

function sanitize_textarea_field(string $text): string
{
    return trim(strip_tags($text));
}
function do_action(string $hook, mixed ...$args): void {}
