<?php
// SALIN file ini menjadi config.php lalu isi nilainya. config.php TIDAK ikut di-commit.
return [
    'db' => [
        'host'    => 'ISI_HOST_SUPABASE_POOLER',
        'port'    => 5432,
        'name'    => 'postgres',
        'user'    => 'ISI_USER_DATABASE',
        'pass'    => 'ISI_PASSWORD_DATABASE',
        'sslmode' => 'require',
    ],
    'app' => [
        'debug'            => false,
        'timezone'         => 'Asia/Jakarta',
        'session_lifetime' => 7200,
        'max_login_fails'  => 5,
        'lock_minutes'     => 10,
    ],
    'gemini' => [
        'api_key'        => 'ISI_API_KEY_GEMINI',
        'model'          => 'gemini-3.8-flash',
        'fallback_model' => 'gemini-3.5-flash-lite',
        'timeout'        => 90,
        'endpoint'       => 'https://generativelanguage.googleapis.com/v1beta',
    ],
];
