<?php
declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));
$GLOBALS['config'] = require ROOT_DIR . '/config/config.php';

function config(string $path, $default = null)
{
    $node = $GLOBALS['config'];
    foreach (explode('.', $path) as $part) {
        if (!is_array($node) || !array_key_exists($part, $node)) {
            return $default;
        }
        $node = $node[$part];
    }
    return $node;
}

date_default_timezone_set(config('app.timezone', 'Asia/Jakarta'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

session_boot();