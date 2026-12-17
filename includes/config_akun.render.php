<?php
// Dipakai di hosting (Render). Hash password otorisasi dari Environment Variable.
return [
    'password_otorisasi_hash' => getenv('OTORISASI_HASH') ?: '',
];
