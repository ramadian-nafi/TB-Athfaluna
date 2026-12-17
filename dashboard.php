<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Dashboard';
$active = 'dashboard';

// ---- Hitung data untuk 4 kartu ----
$dsbHariIni = date('Y-m-d');
// Satu query untuk keempat kartu (lebih cepat daripada 4 query terpisah)
$dsbKartu = db_one("SELECT (SELECT COUNT(*) FROM products) AS jml_barang,
                           (SELECT COUNT(*) FROM suppliers) AS jml_dist,
                           (SELECT COUNT(*) FROM barang_masuk WHERE TanggalMasuk = ?) AS jml_masuk,
                           (SELECT COUNT(*) FROM barang_keluar WHERE TanggalKeluar = ?) AS jml_keluar",
                   [$dsbHariIni, $dsbHariIni]);
$dsbBarang = (int)$dsbKartu['jml_barang'];
$dsbDist   = (int)$dsbKartu['jml_dist'];
$dsbMasuk  = (int)$dsbKartu['jml_masuk'];
$dsbKeluar = (int)$dsbKartu['jml_keluar'];

// ---- Aktivitas terbaru (gabungan barang masuk dan keluar) ----
// Diurutkan menurut waktu data terakhir ditambah atau diubah (kolom DiubahPada)
$dsbSql = "SELECT m.TanggalMasuk AS tanggal, m.DiubahPada AS waktu, 'Barang Masuk' AS jenis,
                  CONCAT(p.ProductName, ' - ', s.SupplierName, ' (', m.Jumlah, ' ', COALESCE(p.Unit, ''), ')') AS keterangan
           FROM barang_masuk m
           JOIN products p ON p.ProductID = m.ProductID
           JOIN suppliers s ON s.SupplierID = m.SupplierID
           UNION ALL
           SELECT k.TanggalKeluar, k.DiubahPada, 'Barang Keluar',
                  CONCAT(p.ProductName, ' - ', k.Tujuan, ' (', k.Jumlah, ' ', COALESCE(p.Unit, ''), ')')
           FROM barang_keluar k
           JOIN products p ON p.ProductID = k.ProductID
           ORDER BY waktu DESC
           LIMIT 5";
$dsbAktivitas = db_all($dsbSql);

// ---- Tanggal hari ini ----
$dsbHari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$dsbBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$dsbTanggal = $dsbHari[date('w')] . ', ' . date('j') . ' ' . $dsbBulan[(int)date('n')] . ' ' . date('Y');

// Tanggal singkat untuk tabel, contoh: 13 Okt 2025
$dsbBulanPendek = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
function dsbTanggalPendek($tgl, $bulan) {
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// Ikon kartu (SVG sederhana)
$dsbIkon = [
    'barang'      => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#f97316" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></svg>',
    'distributor' => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#0f766e" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><circle cx="17.5" cy="9" r="2.5"/><path d="M17 14c2.6 0 4.5 1.8 4.5 4.5"/></svg>',
    'masuk'       => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#f97316" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"><path d="M4 9v10h16V9"/><path d="M4 9l2-4h12l2 4"/><path d="M12 3v8m-3-3l3 3 3-3"/></svg>',
    'keluar'      => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#0f766e" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"><path d="M4 9v10h16V9"/><path d="M4 9l2-4h12l2 4"/><path d="M12 11V3m-3 3l3-3 3 3"/></svg>',
];
$dsbPanah = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>';

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    /* Latar halaman dashboard: krem dengan hiasan, sesuai mockup */
    .content { position: relative; background: #fff7ec; }
    .dsb-hias { position: absolute; pointer-events: none; z-index: 0; }
    .dsb-hias-1 { top: 0; right: 0; width: 220px; height: 220px; background: radial-gradient(circle at 100% 0, #fdba74 0, #fdba74 38%, transparent 39%); opacity: .55; }
    .dsb-hias-2 { right: 0; bottom: 0; width: 260px; height: 160px; background: radial-gradient(circle at 100% 100%, #f97316 0, #f97316 40%, transparent 41%); opacity: .85; }
    .dsb-hias-3 { top: 28px; right: 38%; width: 110px; height: 80px; background-image: radial-gradient(#f97316 2.5px, transparent 3px); background-size: 18px 18px; opacity: .6; }
    .dsb-isi { position: relative; z-index: 1; }

    .dsb-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 22px; gap: 12px; }
    .dsb-head h2 { font-size: 28px; font-weight: 700; color: #1e2a4a; margin: 0 0 4px 0; line-height: 1.25; }
    .dsb-head h2 span { color: #f97316; }
    .dsb-head p { font-size: 14px; color: #1e3a8a; margin: 0; }
    .dsb-tgl { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; background: #fff; padding: 8px 14px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); white-space: nowrap; }

    .dsb-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
    .dsb-stat { display: flex; align-items: center; gap: 14px; padding: 18px 20px; border-radius: 16px; text-decoration: none; border: 1px solid transparent; transition: transform .15s, box-shadow .15s; }
    .dsb-stat:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,0.08); }
    .dsb-stat-isi { flex: 1; }
    .dsb-angka { font-size: 32px; font-weight: 700; color: #1e2a4a; line-height: 1.1; }
    .dsb-label { font-size: 13px; color: #475569; margin-top: 4px; }
    .dsb-panah { color: #f97316; }
    .dsb-oranye { background: #fff1e0; border-color: #fed7aa; }
    .dsb-biru { background: #e3f3f1; border-color: #b9e0db; }
    .dsb-biru .dsb-panah { color: #0f766e; }

    .dsb-card { background: #fff; padding: 22px 24px; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); }
    .dsb-judul { font-size: 17px; font-weight: 700; color: #1e2a4a; margin: 0 0 14px 0; padding-left: 10px; border-left: 4px solid #f97316; }

    .dsb-table { width: 100%; border-collapse: collapse; font-size: 14px; text-align: left; border: 1px solid #f1e4d4; border-radius: 10px; overflow: hidden; }
    .dsb-table th { padding: 11px 14px; background: #fff7ec; color: #475569; font-weight: 600; border-bottom: 1px solid #f1e4d4; }
    .dsb-table td { padding: 12px 14px; border-bottom: 1px solid #f8efe3; color: #334155; }
    .dsb-table tr:last-child td { border-bottom: none; }
    .dsb-table td.dsb-masuk { color: #c2410c; font-weight: 600; }
    .dsb-table td.dsb-keluar { color: #0f766e; font-weight: 600; }

    @media (max-width: 1000px) { .dsb-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 560px) { .dsb-grid { grid-template-columns: 1fr; } .dsb-head { flex-direction: column; } }
</style>

<div class="dsb-hias dsb-hias-1"></div>
<div class="dsb-hias dsb-hias-2"></div>
<div class="dsb-hias dsb-hias-3"></div>

<div class="dsb-isi">
    <div class="dsb-head">
        <div>
            <h2>Selamat Datang,<br><span>Admin</span></h2>
            <p>Kelola data barang, distributor, dan transaksi dengan mudah.</p>
        </div>
        <div class="dsb-tgl">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
            <?= $dsbTanggal ?>
        </div>
    </div>

    <div class="dsb-grid">
        <a href="barang.php" class="dsb-stat dsb-oranye">
            <?= $dsbIkon['barang'] ?>
            <div class="dsb-stat-isi">
                <div class="dsb-angka"><?= $dsbBarang ?></div>
                <div class="dsb-label">Total Data Barang</div>
            </div>
            <span class="dsb-panah"><?= $dsbPanah ?></span>
        </a>
        <a href="distributor.php" class="dsb-stat dsb-biru">
            <?= $dsbIkon['distributor'] ?>
            <div class="dsb-stat-isi">
                <div class="dsb-angka"><?= $dsbDist ?></div>
                <div class="dsb-label">Total Distributor</div>
            </div>
            <span class="dsb-panah"><?= $dsbPanah ?></span>
        </a>
        <a href="barang-masuk.php" class="dsb-stat dsb-oranye">
            <?= $dsbIkon['masuk'] ?>
            <div class="dsb-stat-isi">
                <div class="dsb-angka"><?= $dsbMasuk ?></div>
                <div class="dsb-label">Barang Masuk Hari Ini</div>
            </div>
            <span class="dsb-panah"><?= $dsbPanah ?></span>
        </a>
        <a href="barang-keluar.php" class="dsb-stat dsb-biru">
            <?= $dsbIkon['keluar'] ?>
            <div class="dsb-stat-isi">
                <div class="dsb-angka"><?= $dsbKeluar ?></div>
                <div class="dsb-label">Barang Keluar Hari Ini</div>
            </div>
            <span class="dsb-panah"><?= $dsbPanah ?></span>
        </a>
    </div>

    <div class="dsb-card">
        <h3 class="dsb-judul">Aktivitas Terbaru</h3>
        <table class="dsb-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dsbAktivitas)): ?>
                    <tr><td colspan="4">Belum ada aktivitas.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($dsbAktivitas as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e(dsbTanggalPendek($row['tanggal'], $dsbBulanPendek)) ?></td>
                            <td class="<?= $row['jenis'] === 'Barang Masuk' ? 'dsb-masuk' : 'dsb-keluar' ?>"><?= e($row['jenis']) ?></td>
                            <td><?= e($row['keterangan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>