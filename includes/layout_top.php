<?php
$admin = require_login();
// Mengubah nama sesuai mockup
$appName = 'Toko Bangunan Athfaluna'; 
$crumbs = $crumbs ?? [];

// Samakan nama $active dari halaman lain dengan key menu di bawah
$activeMap = ['barang-masuk' => 'masuk', 'barang-keluar' => 'keluar', 'cetak-laporan' => 'laporan'];
$active = $activeMap[$active ?? ''] ?? ($active ?? '');

// Ikon menu (garis, mengikuti warna teks)
$svgAwal = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">';
$navIkon = [
    'dashboard'   => $svgAwal . '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/></svg>',
    'barang'      => $svgAwal . '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></svg>',
    'distributor' => $svgAwal . '<circle cx="10" cy="7.5" r="3.5"/><path d="M3.5 20c0-3.6 2.9-6 6.5-6 1.5 0 2.8.4 3.9 1.1"/><circle cx="18" cy="17.5" r="2.2"/><path d="M18 13.5v1M18 20.5v1M14.5 17.5h1M20.5 17.5h1"/></svg>',
    'masuk'       => $svgAwal . '<path d="M4 10v10h16V10"/><path d="M4 10l2-4h12l2 4"/><path d="M12 3v8m-3-3l3 3 3-3"/></svg>',
    'keluar'      => $svgAwal . '<path d="M4 10v10h16V10"/><path d="M4 10l2-4h12l2 4"/><path d="M12 11V3m-3 3l3-3 3 3"/></svg>',
    'laporan'     => $svgAwal . '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 15.5h7M9 19h4"/></svg>',
    'kasir'       => $svgAwal . '<rect x="4" y="3" width="16" height="7" rx="1.5"/><path d="M6 10l-2 9h16l-2-9"/><path d="M9 14h6M9 17h6"/></svg>',
    'penjualan'   => $svgAwal . '<path d="M5 20V10M12 20V4M19 20v-7"/></svg>',
    'tambahakun'  => $svgAwal . '<circle cx="10" cy="8" r="3.5"/><path d="M3.5 20c0-3.6 2.9-6 6.5-6"/><path d="M18 14v6M15 17h6"/></svg>',
    'logout'      => $svgAwal . '<path d="M10 4H5v16h5"/><path d="M10 12h11m-4-4l4 4-4 4"/></svg>',
];

// Menyusun menu agar persis seperti di mockup desain
$nav = [
    'Utama' => [
        'dashboard'   => ['Dashboard', 'dashboard.php', 'dashboard'],
        'barang'      => ['Data Barang', 'barang.php', 'bag'],
        'distributor' => ['Distributor', 'distributor.php', 'users'],
        'masuk'       => ['Barang Masuk', 'barang-masuk.php', 'down'],
        'keluar'      => ['Barang Keluar', 'barang-keluar.php', 'up'],
        'laporan'     => ['Cetak Laporan', 'laporan.php', 'settings'],
    ],
    'Kasir' => [
        'kasir'       => ['Kasir', 'kasir/index.php', 'bag'],
        'penjualan'   => ['Riwayat Penjualan', 'kasir/riwayat.php', 'settings'],
    ],
    'Akun' => [
        'tambahakun'  => ['Tambah Akun', 'tambah-akun.php', 'users'],
        'logout'      => ['Logout', 'logout.php', 'logout']
    ]
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Dashboard') ?> · <?= e($appName) ?></title>
    <!-- Menambahkan Font Poppins agar gaya tulisan modern sesuai mockup -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
    <style>
        /* Tombol hapus berupa form POST */
        .form-hapus { display: contents; margin: 0; }
        button.brg-icon, button.dst-icon, button.bms-icon, button.bkl-icon { border: 0; padding: 0; margin: 0; font: inherit; cursor: pointer; }
        /* Sidebar mengikuti mockup */
        .sidebar { background-color: #1a2542 !important; border-radius: 0 26px 26px 0; background-image: none !important; }
        .sidebar .brand { padding: 22px 20px 16px !important; border-bottom: none !important; height: auto !important; }
        .sidebar .nav { padding: 6px 14px; }
        .sidebar .nav-link { display: flex; align-items: center; gap: 14px; padding: 12px 16px; margin-bottom: 6px; border-radius: 14px; color: #e5e7eb; font-size: 15px; font-weight: 500; text-decoration: none; border-left: none !important; }
        .sidebar .nav-link svg { flex-shrink: 0; color: #e5e7eb; opacity: .95; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sidebar .nav-link.is-active { background: #f97316 !important; color: #fff !important; font-weight: 600; box-shadow: 0 6px 14px rgba(249,115,22,0.35); }
        .sidebar .nav-link.is-active svg { color: #fff; }

        /* Tampilan HP: menu bisa dibuka dengan tombol di kiri atas */
        .menu-hp, .sidebar-latar { display: none; }
        @media (max-width: 900px) {
            .menu-hp { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; margin-right: 10px; background: #fff7ec; border: 1px solid #fed7aa; border-radius: 10px; color: #f97316; cursor: pointer; flex-shrink: 0; }
            .topbar { display: flex !important; align-items: center; }
            .topbar .crumbs { flex: 1; }
            .sidebar { display: flex !important; flex-direction: column; position: fixed !important; top: 0; left: 0; bottom: 0; width: 270px !important; max-width: 82vw; z-index: 1001; overflow-y: auto; transform: translateX(-105%); transition: transform .25s ease; }
            .sidebar.terbuka { transform: translateX(0); }
            .sidebar-latar { position: fixed; inset: 0; background: rgba(15,23,42,.5); z-index: 1000; }
            .sidebar-latar.terbuka { display: block; }
            .main { margin-left: 0 !important; width: 100% !important; }
        }

        /* Tampilan HP (<= 640px): kartu, filter, dan tabel dibuat nyaman disentuh */
        @media (max-width: 640px) {
            .content { padding-left: 12px !important; padding-right: 12px !important; }
            .bms-card, .bkl-card, .brg-card, .dst-card, .jsa-card { padding: 16px 14px !important; }
            .bms-head, .bkl-head, .brg-head, .dst-head, .jsa-head { flex-direction: column; align-items: stretch !important; }
            .bms-head > a, .bkl-head > a, .brg-head > a, .dst-head > a, .jsa-head > a { text-align: center; justify-content: center; }
            .bms-head-aksi, .bkl-head-aksi { display: grid !important; grid-template-columns: 1fr; gap: 8px; }
            .bms-head-aksi > a, .bkl-head-aksi > a { justify-content: center; text-align: center; height: 44px; box-sizing: border-box; display: flex; align-items: center; }
            .bms-filter, .bkl-filter, .brg-filter, .dst-filter { display: grid !important; grid-template-columns: 1fr 1fr; gap: 8px; }
            .bms-filter > *, .bkl-filter > *, .brg-filter > *, .dst-filter > * { min-width: 0 !important; max-width: none !important; width: 100%; box-sizing: border-box; }
            .bms-filter > :first-child, .bkl-filter > :first-child, .brg-filter > :first-child, .dst-filter > :first-child { grid-column: 1 / -1; }
            .content input, .content select, .content textarea { font-size: 16px !important; } /* mencegah layar otomatis zoom di iPhone */
            .content button, .content .btn, .content a[class*="btn"] { min-height: 44px; }
            .dsb-hias-3 { display: none; }

            /* Tabel jadi kartu: setiap baris satu kartu, judul kolom di kiri, isi di kanan */
            .tbl-kartu, .tbl-kartu tbody, .tbl-kartu tr, .tbl-kartu td { display: block; width: 100% !important; box-sizing: border-box; }
            .tbl-kartu thead { display: none; }
            .tbl-kartu tr { border: 1px solid #f1e4d4; border-radius: 12px; padding: 8px 12px; margin-bottom: 10px; background: #fff; }
            .tbl-kartu td { display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 6px 0 !important; border: none !important; text-align: right !important; }
            .tbl-kartu td::before { content: attr(data-label); font-weight: 600; font-size: 12.5px; color: #64748b; text-align: left; flex-shrink: 0; }
            .tbl-kartu td:not([data-label])::before, .tbl-kartu td[data-label=""]::before { display: none; }
            .tbl-kartu td:not([data-label]) { display: block; text-align: center !important; }
            .tbl-kartu td[data-label="Aksi"] { justify-content: space-between; }
            .tbl-kartu td[data-label="No"] { display: none; }
            div:has(> .tbl-kartu) { border: none !important; background: transparent !important; overflow: visible !important; }
        }
    </style>
</head>
<body>
<div class="shell">
    <div class="sidebar-latar" id="sidebarLatar"></div>
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="brand">
        <!-- Logo toko -->
        <a href="dashboard.php" style="display:block;width:100%;">
            <img src="assets/img/logo-putih.png" alt="<?= e($appName) ?>" style="display:block;width:100%;height:auto;">
        </a>
    </div>
    <nav class="nav">
        <?php foreach ($nav as $group => $items): ?>
            <div class="nav-group">
                <?php foreach ($items as $key => [$label, $href, $ico]): ?>
                    <a class="nav-link<?= ($active ?? '') === $key ? ' is-active' : '' ?>" href="<?= e($href) ?>">
                        <?= $navIkon[$key] ?? icon($ico, 18) ?><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Memberi garis pemisah sebelum tombol Logout -->
            <?php if($group === 'Utama' || $group === 'Kasir'): ?>
                <div style="height: 1px; background-color: #374151; margin: 15px 20px;"></div>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</aside>
    <div class="main">
        <header class="topbar">
            <button type="button" class="menu-hp" id="menuHp" aria-label="Buka menu"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
            <div class="crumbs"><span class="current"><?= e($pageTitle ?? 'Dashboard') ?></span></div>
            <a class="whoami" href="#" style="display:flex;align-items:center;gap:12px;">
                <span style="width:40px;height:40px;border-radius:50%;background:#f97316;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;"><?= e(mb_strtoupper(mb_substr($admin['name'], 0, 1))) ?></span>
                <span class="whoami-text"><strong><?= e($admin['name']) ?></strong><small>Administrator</small></span>
            </a>
        </header>
        <script>
        // Buka / tutup menu di tampilan HP
        (function () {
            var tombol = document.getElementById('menuHp');
            var menu = document.getElementById('sidebar');
            var latar = document.getElementById('sidebarLatar');
            function atur(buka) {
                menu.classList.toggle('terbuka', buka);
                latar.classList.toggle('terbuka', buka);
            }
            tombol.addEventListener('click', function () { atur(!menu.classList.contains('terbuka')); });
            latar.addEventListener('click', function () { atur(false); });
        })();
        </script>
        <main class="content">