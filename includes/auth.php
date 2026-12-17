<?php
declare(strict_types=1);

function current_admin(): ?array
{
    static $loaded = false, $admin = null;
    if (!$loaded) {
        $loaded = true;
        $id = $_SESSION['admin_id'] ?? null;
        if ($id) {
            $admin = db_one('SELECT * FROM admin_users WHERE id = ? AND is_active = 1', [(int) $id]);
            if (!$admin) {
                unset($_SESSION['admin_id']);
            } else {
                unset($admin['password_hash']);
                $admin['role'] = $admin['role'] ?? 'admin'; // akun lama tanpa kolom role dianggap admin
            }
        }
    }
    return $admin;
}

// Fungsi yang sebelumnya hilang untuk mengecek status login
function is_logged_in(): bool
{
    return current_admin() !== null;
}

/** Untuk halaman admin. Akun kasir otomatis diarahkan ke halaman kasir. */
function require_login(): array
{
    $admin = current_admin();
    if (!$admin) {
        redirect('login.php');
    }
    if ($admin['role'] === 'kasir') {
        redirect('kasir/index.php');
    }
    return $admin;
}

/** Untuk halaman kasir (dibuka dari folder kasir/). Admin dan kasir boleh masuk. */
function require_kasir(bool $json = false): array
{
    $admin = current_admin();
    if (!$admin) {
        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'pesan' => 'Sesi habis. Silakan login ulang.']);
            exit;
        }
        redirect('../login.php');
    }
    return $admin;
}

/** Halaman tujuan setelah login sesuai peran. */
function home_for(?array $admin): string
{
    return (($admin['role'] ?? 'admin') === 'kasir') ? 'kasir/index.php' : 'dashboard.php';
}

// Fungsi pendukung untuk login.php
function login_user(string $login, string $password): bool
{
    return attempt_login($login, $password) === null;
}

function attempt_login(string $login, string $password): ?string
{
    $generic = 'Username/email atau kata sandi tidak sesuai.';
    $user = db_one('SELECT * FROM admin_users WHERE username = ? OR email = ? LIMIT 1', [$login, $login]);

    if (!$user) {
        password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        log_activity('login_failed', 'Percobaan masuk gagal untuk "' . mb_substr($login, 0, 60) . '"', 'admin', null, ['id' => null, 'name' => 'Tidak dikenal']);
        return $generic;
    }

    $admin = ['id' => (int) $user['id'], 'name' => $user['name']];

    if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
        $mins = max(1, (int) ceil((strtotime($user['locked_until']) - time()) / 60));
        return "Akun dikunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam {$mins} menit.";
    }
    if (!(int) $user['is_active']) {
        return 'Akun ini tidak aktif. Hubungi administrator.';
    }

    if (!password_verify($password, $user['password_hash'])) {
        $fails = (int) $user['failed_attempts'] + 1;
        $lockedUntil = null;
        if ($fails >= (int) config('app.max_login_fails', 5)) {
            $lockedUntil = date('Y-m-d H:i:s', time() + 60 * (int) config('app.lock_minutes', 10));
            $fails = 0;
        }
        db_exec('UPDATE admin_users SET failed_attempts = ?, locked_until = ? WHERE id = ?', [$fails, $lockedUntil, $user['id']]);
        log_activity('login_failed', 'Kata sandi salah untuk akun ' . $user['username'] . ($lockedUntil ? ' (akun dikunci sementara)' : ''), 'admin', (int) $user['id'], $admin);
        return $lockedUntil ? 'Terlalu banyak percobaan gagal. Akun dikunci sementara.' : $generic;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $user['id'];
    unset($_SESSION['csrf']);
    db_exec('UPDATE admin_users SET failed_attempts = 0, locked_until = NULL, last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $user['id']]);
    log_activity('login', 'Berhasil masuk ke panel admin', 'admin', (int) $user['id'], $admin);
    return null;
}

function password_error(string $pw): ?string
{
    if (mb_strlen($pw) < 8) {
        return 'Kata sandi minimal 8 karakter.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Kata sandi harus mengandung huruf dan angka.';
    }
    return null;
}