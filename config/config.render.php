<?php
// Dipakai di hosting (Render). Semua nilai rahasia dibaca dari Environment Variables.
$env = static fn(string $k, $d = '') => getenv($k) !== false ? getenv($k) : $d;
return [
    'db' => [
        'host'    => $env('DB_HOST'),
        'port'    => (int)$env('DB_PORT', '5432'),
        'name'    => $env('DB_NAME', 'postgres'),
        'user'    => $env('DB_USER'),
        'pass'    => $env('DB_PASS'),
        'sslmode' => 'require',
    ],
    'app' => [
        'debug'            => getenv('APP_DEBUG') === '1',
        'timezone'         => 'Asia/Jakarta',
        'session_lifetime' => 7200,
        'max_login_fails'  => 5,
        'lock_minutes'     => 10,
    ],
    'gemini' => [
        'api_key'        => $env('GEMINI_API_KEY'),
        'model'          => $env('GEMINI_MODEL', 'gemini-3.8-flash'),
        'fallback_model' => $env('GEMINI_FALLBACK_MODEL', 'gemini-3.5-flash-lite'),
        'timeout'        => 90,
        'endpoint'       => 'https://generativelanguage.googleapis.com/v1beta',
    ],
];
ini_set('log_errors', '1');
ini_set('error_log', 'php://stderr');
