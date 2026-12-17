<?php
// Pastikan baris ini berada di paling atas
require_once __DIR__ . '/includes/bootstrap.php';
$appName = 'Toko Bangunan Athfaluna';

// Jika pengguna sudah login, arahkan ke dashboard
if (is_logged_in()) {
    redirect(home_for(current_admin()));
}

$error = '';

if (is_post()) {
    csrf_check();
    $login = input_str('login');
    $password = input_str('password');

    if ($login === '' || $password === '') {
        $error = 'Username/email dan kata sandi wajib diisi.';
    } else {
        $loginResult = attempt_login($login, $password);
        if ($loginResult === null) {
            redirect(home_for(current_admin()));
        } else {
            $error = $loginResult;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= e($appName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background: #fff7ec; min-height: 100vh; overflow-x: hidden; position: relative; }

        /* Bentuk oranye di sisi kanan (sesuai mockup) */
        .bentuk-kanan { position: fixed; top: 0; right: 0; bottom: 0; width: 48%; z-index: 0; pointer-events: none; }
        .bentuk-kanan::before { content: ''; position: absolute; inset: 0; background: #f97316; border-radius: 50% 0 0 50% / 38% 0 0 62%; }
        .bentuk-kanan::after { content: ''; position: absolute; top: -8%; right: 0; width: 80%; height: 70%; background: #ea580c; border-radius: 55% 0 0 45% / 50% 0 0 50%; opacity: .55; }
        .titik { position: fixed; z-index: 0; width: 120px; height: 90px; background-image: radial-gradient(#f97316 3px, transparent 3.5px); background-size: 20px 20px; opacity: .7; pointer-events: none; }
        .titik-1 { top: 48px; left: 46%; }
        .titik-2 { bottom: 40px; left: 52%; }

        .halaman { position: relative; z-index: 1; min-height: 100vh; display: grid; grid-template-columns: 1fr 1fr; align-items: center; padding: 28px 5vw; gap: 24px; }
        .kiri { display: flex; flex-direction: column; gap: 10px; }
        .kiri .logo { width: 300px; max-width: 60%; height: auto; }
        .kiri .ilustrasi { width: 100%; max-width: 640px; height: auto; -webkit-mask-image: radial-gradient(ellipse 72% 72% at 50% 50%, #000 78%, transparent 100%); mask-image: radial-gradient(ellipse 72% 72% at 50% 50%, #000 78%, transparent 100%); }

        .kanan { display: flex; justify-content: center; }
        .login-wrapper { background: #232a3f; border-radius: 22px; padding: 48px 44px 40px; width: 100%; max-width: 480px; box-shadow: 0 18px 40px rgba(0,0,0,0.28); }
        .login-title { color: #fff; font-size: 36px; font-weight: 700; margin-bottom: 30px; }
        .input-group { margin-bottom: 20px; position: relative; }
        .input-group label { display: block; color: #e5e7eb; margin-bottom: 8px; font-size: 15px; }
        .input-group input { width: 100%; padding: 14px 22px; background: #151b2e; border: 1px solid #3a4560; border-radius: 999px; color: #fff; font-size: 15px; transition: border-color .2s, box-shadow .2s; }
        .input-group input::placeholder { color: #6b7490; }
        .input-group input#passwordField { padding-right: 56px; }
        .input-group input:focus { outline: none; border-color: #f97316; box-shadow: 0 0 12px rgba(249,115,22,.45); }

        /* Tombol lihat / sembunyikan password */
        .toggle-password { position: absolute; right: 18px; top: 41px; background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 20px; padding: 0; display: flex; align-items: center; justify-content: center; height: 26px; width: 26px; }
        .toggle-password:focus { outline: none; }

        .btn-login { width: 100%; padding: 14px; background: #f97316; color: #fff; border: none; border-radius: 999px; font-size: 17px; font-weight: 600; cursor: pointer; margin-top: 14px; transition: background-color .2s; }
        .btn-login:hover { background: #ea580c; }
        .alert { background: #fecaca; color: #b91c1c; padding: 12px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .alert.ok { background: #bbf7d0; color: #166534; }
        .tautan { text-align: center; margin-top: 20px; font-size: 14px; color: #9ca3af; }
        .tautan a { color: #f97316; text-decoration: none; font-weight: 600; }

        @media (max-width: 900px) {
            .halaman { grid-template-columns: 1fr; padding: 24px 20px; }
            .kiri .ilustrasi { display: none; }
            .kiri .logo { max-width: 240px; }
            .bentuk-kanan { width: 100%; top: 45%; }
            .bentuk-kanan::before { border-radius: 50% 50% 0 0 / 14% 14% 0 0; }
            .bentuk-kanan::after { display: none; }
        }
    </style>
</head>
<body>

<div class="bentuk-kanan"></div>
<div class="titik titik-1"></div>
<div class="titik titik-2"></div>

<div class="halaman">
    <div class="kiri">
        <img src="assets/img/logo.jpg" alt="<?= e($appName) ?>" class="logo">
        <img src="assets/img/login-ilustrasi.jpg" alt="Ilustrasi gudang toko bangunan" class="ilustrasi">
    </div>

    <div class="kanan">
        <div class="login-wrapper">
            <h1 class="login-title">Login</h1>
            <?php if (($_GET['akun'] ?? '') === 'dibuat'): ?>
                <div class="alert ok">Akun berhasil dibuat. Silakan login.</div>
            <?php endif; ?>
            <?php if (($_GET['reset'] ?? '') === 'berhasil'): ?>
                <div class="alert ok">Password berhasil diubah. Silakan login dengan password baru.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" action="">
                <?= csrf_field() ?>
                <div class="input-group">
                    <label>Username</label>
                    <input type="text" name="login" placeholder="Username" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" id="passwordField" placeholder="Password" required>
                    <!-- Tombol Toggle Password (menggunakan emoji kera) -->
                    <button type="button" class="toggle-password" id="toggleBtn" onclick="togglePassword()" title="Tampilkan/Sembunyikan Kata Sandi">
                        🙈
                    </button>
                </div>
                <div style="text-align:right;margin-top:-8px;"><a href="lupa-password.php" style="color:#f97316;font-size:13px;text-decoration:none;font-weight:500;">Lupa password?</a></div>
                <button type="submit" class="btn-login">Masuk</button>
            </form>
            
        </div>
    </div>
</div>

<!-- Skrip JavaScript untuk mengubah tipe input password -->
<script>
function togglePassword() {
    var passwordInput = document.getElementById("passwordField");
    var toggleBtn = document.getElementById("toggleBtn");

    if (passwordInput.type === "password") {
        passwordInput.type = "text";
        toggleBtn.textContent = "🙉"; // Tampilkan (mata terbuka)
    } else {
        passwordInput.type = "password";
        toggleBtn.textContent = "🙈"; // Sembunyikan (tutup mata)
    }
}
</script>

</body>
</html>