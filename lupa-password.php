<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/otorisasi.php';
$appName = 'Toko Bangunan Athfaluna';

// Halaman ini dibuka dari halaman login (belum perlu login).
// Kalau sudah login, kembali ke dashboard.
if (is_logged_in()) {
    redirect('dashboard.php');
}

$akunKonfig = require __DIR__ . '/includes/config_akun.php';

$akunError = '';
$akunUser = '';

if (is_post()) {
    csrf_check();
    $akunUser  = trim((string)($_POST['username'] ?? ''));
    $akunPass  = (string)($_POST['password'] ?? '');
    $akunUlang = (string)($_POST['password2'] ?? '');
    $akunOtor  = (string)($_POST['otorisasi'] ?? '');

    $akunMenit = otor_sisa_kunci();

    if ($akunMenit > 0) {
        $menit = $akunMenit;
        $akunError = 'Terlalu banyak percobaan salah. Coba lagi dalam ' . $menit . ' menit.';
    } elseif ($akunUser === '' || $akunPass === '' || $akunUlang === '' || $akunOtor === '') {
        $akunError = 'Semua kolom wajib diisi.';
    } elseif (password_error($akunPass) !== null) {
        $akunError = password_error($akunPass);
    } elseif ($akunPass !== $akunUlang) {
        $akunError = 'Konfirmasi password tidak sama dengan password baru.';
    } elseif (!password_verify($akunOtor, $akunKonfig['password_otorisasi_hash'])) {
        // Password otorisasi salah: dicatat di database per IP
        otor_catat_gagal();
        $akunError = otor_sisa_kunci() > 0
            ? 'Terlalu banyak percobaan salah. Coba lagi dalam ' . otor_sisa_kunci() . ' menit.'
            : 'Password otorisasi salah. Password tidak dapat diubah.';
    } else {
        $akunData = db_one('SELECT id, name FROM admin_users WHERE username = ? OR email = ? LIMIT 1', [$akunUser, $akunUser]);
        if (!$akunData) {
            $akunError = 'Akun dengan username atau email itu tidak ditemukan.';
        } else {
            // Simpan password baru, sekaligus buka kunci akun kalau sempat terkunci
            db_exec('UPDATE admin_users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?',
                [password_hash($akunPass, PASSWORD_DEFAULT), (int)$akunData['id']]);
            log_activity('password_reset', 'Password direset lewat otorisasi: ' . $akunUser, 'admin', (int)$akunData['id'], ['id' => (int)$akunData['id'], 'name' => $akunData['name']]);
            otor_bersihkan();
            redirect('login.php?reset=berhasil');
        }
    }
}

// Ikon mata (tampil / sembunyi)
$akunIkonMata = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - <?= e($appName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background: #fdf6ee; color: #1e2a4a; min-height: 100vh; padding: 32px 20px; }
        .akun-wrap { max-width: 1100px; margin: 0 auto; }

        .akun-atas { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
        .akun-atas h1 { font-size: 34px; font-weight: 700; color: #1e2a4a; }
        .akun-atas h1 span { color: #f97316; }
        .akun-atas p { font-size: 15px; color: #1e3a8a; margin-top: 4px; }
        .akun-login { color: #475569; text-decoration: none; font-weight: 600; font-size: 14px; }
        .akun-login:hover { color: #f97316; }

        .akun-kartu { background: #fff; border-radius: 20px; box-shadow: 0 6px 24px rgba(0,0,0,0.06); padding: 28px; display: grid; grid-template-columns: 340px 1fr; gap: 32px; }

        .akun-kiri { display: flex; flex-direction: column; gap: 20px; }
        .akun-gambar { border-radius: 18px; overflow: hidden; display: flex; align-items: center; justify-content: center; }
        .akun-gambar img { width: 100%; height: auto; display: block; }
        .akun-aman { background: #ffedd5; border-radius: 18px; padding: 18px 20px; }
        .akun-aman h3 { font-size: 17px; margin-bottom: 8px; display: flex; align-items: center; gap: 10px; }
        .akun-aman p { font-size: 14px; line-height: 1.6; color: #1e2a4a; }

        .akun-bagian { display: flex; align-items: center; gap: 10px; font-size: 19px; font-weight: 700; margin-bottom: 12px; }
        .akun-bagian::before { content: ''; width: 5px; height: 24px; background: #f97316; border-radius: 3px; }
        .akun-baris { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .akun-grup label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; }
        .akun-input { position: relative; }
        .akun-input input { width: 100%; height: 46px; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0 44px 0 14px; font-size: 14px; color: #0f172a; background: #fff; }
        .akun-input input:focus { outline: none; border-color: #f97316; }
        .akun-mata { position: absolute; right: 10px; top: 0; height: 46px; background: none; border: none; color: #94a3b8; cursor: pointer; display: flex; align-items: center; }
        .akun-mata:hover { color: #f97316; }
        .akun-garis { border: none; border-top: 1px solid #e2e8f0; margin: 8px 0 20px; }
        .akun-catatan { font-size: 12.5px; color: #1e3a8a; margin: 6px 0 16px; }

        .akun-btn { width: 100%; height: 48px; background: #f97316; color: #fff; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .akun-btn:hover { background: #ea580c; }
        .akun-error { background: #fecaca; color: #b91c1c; padding: 12px 14px; border-radius: 10px; font-size: 14px; margin-bottom: 18px; }

        @media (max-width: 860px) {
            .akun-kartu { grid-template-columns: 1fr; }
            .akun-baris { grid-template-columns: 1fr; }
            .akun-gambar img { max-width: 320px; }
        }
    </style>
</head>
<body>
<div class="akun-wrap">
    <div class="akun-atas">
        <div>
            <h1>Lupa <span>Password</span></h1>
            <p>Atur ulang password akun dengan password otorisasi dari developer.</p>
        </div>
        <a href="login.php" class="akun-login">&larr; Kembali ke Login</a>
    </div>

    <div class="akun-kartu">
        <div class="akun-kiri">
            <div class="akun-gambar">
                <img src="assets/img/tambah-akun.png" alt="Ilustrasi tambah akun">
            </div>
            <div class="akun-aman">
                <h3>
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="#f97316"><path d="M12 2l8 3v6c0 5-3.5 9.5-8 11-4.5-1.5-8-6-8-11V5l8-3z"/><rect x="9" y="11" width="6" height="5" rx="1" fill="#fff"/><path d="M10 11V9.5a2 2 0 014 0V11" stroke="#fff" stroke-width="1.5" fill="none"/></svg>
                    Keamanan Akun
                </h3>
                <p>Password hanya dapat diubah apabila password otorisasi yang dimasukkan benar.</p>
            </div>
        </div>

        <form method="post" action="" autocomplete="off">
            <?= csrf_field() ?>
            <?php if ($akunError): ?>
                <div class="akun-error"><?= e($akunError) ?></div>
            <?php endif; ?>

            <div class="akun-bagian">Akun yang Direset</div>
            <div class="akun-grup" style="margin-bottom:16px;">
                <label for="username">Username atau Email</label>
                <div class="akun-input"><input type="text" id="username" name="username" placeholder="Masukkan username atau email akun" maxlength="150" value="<?= e($akunUser) ?>" required></div>
            </div>

            <hr class="akun-garis">

            <div class="akun-bagian">Password Baru</div>
            <div class="akun-baris">
                <div class="akun-grup">
                    <label for="password">Password Baru</label>
                    <div class="akun-input">
                        <input type="password" id="password" name="password" placeholder="Buat password baru" required>
                        <button type="button" class="akun-mata" data-target="password" title="Tampilkan/sembunyikan"><?= $akunIkonMata ?></button>
                    </div>
                </div>
                <div class="akun-grup">
                    <label for="password2">Konfirmasi Password Baru</label>
                    <div class="akun-input">
                        <input type="password" id="password2" name="password2" placeholder="Ulangi password baru" required>
                        <button type="button" class="akun-mata" data-target="password2" title="Tampilkan/sembunyikan"><?= $akunIkonMata ?></button>
                    </div>
                </div>
            </div>
            <div class="akun-catatan">Minimal 8 karakter, mengandung huruf dan angka.</div>

            <hr class="akun-garis">

            <div class="akun-bagian">Otorisasi</div>
            <div class="akun-grup">
                <label for="otorisasi">Password Tambah Akun</label>
                <div class="akun-input">
                    <input type="password" id="otorisasi" name="otorisasi" placeholder="Masukkan password otorisasi" required>
                    <button type="button" class="akun-mata" data-target="otorisasi" title="Tampilkan/sembunyikan"><?= $akunIkonMata ?></button>
                </div>
            </div>
            <div class="akun-catatan">Password otorisasi yang sama dengan yang dipakai untuk membuat akun baru.</div>

            <button type="submit" class="akun-btn">Reset Password</button>
        </form>
    </div>
</div>

<script>
    // Tombol mata: tampilkan atau sembunyikan isi password
    var tombolMata = document.querySelectorAll('.akun-mata');
    for (var i = 0; i < tombolMata.length; i++) {
        tombolMata[i].addEventListener('click', function () {
            var kolom = document.getElementById(this.getAttribute('data-target'));
            kolom.type = (kolom.type === 'password') ? 'text' : 'password';
        });
    }

</script>
</body>
</html>