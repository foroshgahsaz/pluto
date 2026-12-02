<?php

/**
 * Runflare (and similar) env UIs often persist values WITH surrounding quotes.
 * That breaks APP_KEY decryption, session cookies, and seeded passwords.
 */
$keys = [
    'APP_KEY',
    'APP_URL',
    'APP_NAME',
    'SESSION_DRIVER',
    'SESSION_DOMAIN',
    'SESSION_SECURE_COOKIE',
    'SESSION_SAME_SITE',
    'SEED_SUPER_ADMIN_PASSWORD',
    'SEED_SUPER_ADMIN_MOBILE',
    'SEED_SUPER_ADMIN_EMAIL',
    'SEED_SUPER_ADMIN_NAME',
    'BACKUP_MAIL_TO',
    'MAIL_FROM_ADDRESS',
    'MAIL_FROM_NAME',
];

$stripQuotes = static function (string $value): string {
    $value = trim($value);

    if (
        strlen($value) >= 2 &&
        (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        )
    ) {
        return substr($value, 1, -1);
    }

    return $value;
};

foreach ($keys as $key) {
    $raw = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($raw === false || $raw === null || ! is_string($raw)) {
        continue;
    }

    $value = $stripQuotes($raw);

    if ($key === 'SESSION_DOMAIN' && ($value === '' || strtolower($value) === 'null')) {
        unset($_ENV[$key], $_SERVER[$key]);
        putenv($key);

        continue;
    }

    if ($key === 'APP_URL') {
        $value = rtrim($value, '/');
    }

    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}
