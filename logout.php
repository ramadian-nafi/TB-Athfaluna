<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Menghapus rekaman data login
if (isset($_SESSION['admin_id'])) {
    // Opsional: Catat aktivitas log out jika fungsi log_activity tersedia
    log_activity('logout', 'Admin keluar dari sistem');
}

// Hancurkan semua sesi
session_unset();
session_destroy();

// Arahkan kembali ke halaman login
redirect('login.php');