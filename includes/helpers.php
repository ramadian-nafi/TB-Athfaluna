<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name, int $size = 18): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'activity'  => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'settings'  => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'trash'     => '<path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6"/>',
        'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12Z"/><circle cx="12" cy="12" r="3"/>',
        'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'x'         => '<path d="M18 6 6 18M6 6l12 12"/>',
        'left'      => '<path d="m15 18-6-6 6-6"/>',
        'right'     => '<path d="m9 18 6-6-6-6"/>',
        'check'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m22 4-10 10-3-3"/>',
        'alert'     => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
        'info'      => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'up'        => '<path d="m6 15 6-6 6 6"/>',
        'down'      => '<path d="m6 9 6 6 6-6"/>',
        'sort'      => '<path d="m7 15 5 5 5-5M7 9l5-5 5 5"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'back'      => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'bag'       => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4ZM3 6h18M16 10a4 4 0 0 1-8 0"/>',
        'reset'     => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input_str(string $key, string $method = 'POST'): string
{
    $src = $method === 'POST' ? $_POST : $_GET;
    $v = $src[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function normalize_space(string $s): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $s));
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function abort(int $code, string $message): void
{
    http_response_code($code);
    render_error_page($code, $message, '');
    exit;
}

function render_error_page(int $code, string $title, string $text, ?string $detail = null): void
{
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($code) . ' – ' . e($title) . '</title><link rel="stylesheet" href="assets/css/style.css"></head>';
    echo '<body class="error-body"><main class="error-box"><div class="error-code">' . e($code) . '</div>';
    echo '<h1>' . e($title) . '</h1>';
    if ($text !== '') {
        echo '<p>' . e($text) . '</p>';
    }
    if ($detail) {
        echo '<pre class="error-detail">' . e($detail) . '</pre>';
    }
    echo '<a class="btn btn-primary" href="dashboard.php">Kembali ke dashboard</a></main></body></html>';
}

function session_boot(): void
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('ATHFALUNASESS');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(419, 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

/** Stok sekarang suatu barang (total masuk - total keluar). */
function stok_sekarang(int $productId): int
{
    return (int)db_value('SELECT COALESCE(stok, 0) FROM stok_barang WHERE productid = ?', [$productId]);
}

/** Baris barang keluar yang dibuat otomatis oleh kasir (tidak boleh diubah manual). */
function baris_dari_kasir(?string $tujuan): bool
{
    return strncmp((string)$tujuan, 'Penjualan kasir ', 16) === 0;
}

function csrf_post_only(string $kembali): void
{
    // Aksi yang mengubah data (hapus) hanya boleh lewat POST + token
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        redirect($kembali);
        exit;
    }
    csrf_check();
}

function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_all('SELECT key, value FROM settings') as $r) {
                $cache[$r['key']] = $r['value'];
            }
        } catch (Throwable $e) {}
    }
    return $cache[$key] ?? $default;
}

function log_activity(string $action, string $description, ?string $entity = null, ?int $entityId = null, ?array $admin = null): void
{
    try {
        $admin = $admin ?? current_admin();
        db_exec(
            'INSERT INTO activity_logs (admin_id, admin_name, action, entity, entity_id, description, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $admin['id'] ?? null,
                $admin['name'] ?? 'Sistem',
                $action,
                $entity,
                $entityId,
                mb_substr($description, 0, 600),
                client_ip(),
                date('Y-m-d H:i:s'),
            ]
        );
    } catch (Throwable $e) {}
}