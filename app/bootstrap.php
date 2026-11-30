<?php

declare(strict_types=1);

use App\Support\Env;
use App\Support\Security;

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/app/Support/Env.php';
Env::load(BASE_PATH . '/.env');

$GLOBALS['config'] = require BASE_PATH . '/app/config.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

require_once BASE_PATH . '/app/helpers.php';

$timezone = $GLOBALS['config']['app']['timezone'] ?? 'America/Sao_Paulo';
date_default_timezone_set(is_string($timezone) ? $timezone : 'America/Sao_Paulo');

if (PHP_SAPI !== 'cli') {
    Security::bootSession($GLOBALS['config']);
    Security::sendHeaders();
}
