<?php
declare(strict_types=1);

function env_value(string $key, ?string $default = null): ?string {
    static $loaded = false;
    if (!$loaded) {
        $file = dirname(__DIR__, 2) . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$name, $value] = explode('=', $line, 2);
                $_ENV[trim($name)] = trim(trim($value), "\"'");
            }
        }
        $loaded = true;
    }
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

define('APP_NAME', env_value('APP_NAME', 'UniPulse'));
define('APP_URL', rtrim((string) env_value('APP_URL', 'http://localhost/unipulse/public'), '/'));
define('APP_ENV', env_value('APP_ENV', 'local'));
define('APP_KEY', (string) env_value('APP_KEY', 'change-this-development-key-before-deployment'));

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

date_default_timezone_set('Africa/Accra');
