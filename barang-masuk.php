<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Barang Masuk';
$active = 'barang-masuk';
date_default_timezone_set('Asia/Jakarta');

// Ambil nilai filter dari URL
$bmsKeyword = input_str('q', 'GET');
$bmsAwal    = input_str('awal', 'GET');
$bmsAkhir   = input_str('akhir', 'GET');
$bmsHal     = max(1, (int)input_str('page', 'GET'));
$bmsPerHal  = 10;

// Pesan setelah simpan / hapus
$bmsStatus = input_str('status', 'GET');
$bmsPesan = '';
if ($bmsStatus === 'terhapus') { $bmsPesan = 'Data barang masuk berhasil dihapus.'; }
if ($bmsStatus === 'tersimpan') { $bmsPesan = 'Data barang masuk berhasil disimpan.'; }
if ($bmsStatus === 'stokkurang') { $bmsPesan = 'Tidak bisa dihapus: stok barang akan menjadi minus.'; }
if ($bmsStatus === 'gagal') { $bmsPesan = 'Data gagal dihapus.'; }

// Susun kondisi WHERE sesuai filter yang diisi
$bmsWhere = [];
$bmsParams = [];
if ($bmsKeyword !== '') {
    $bmsWhere[] = '(m.NoNota ILIKE ? OR p.ProductName ILIKE ?)';
    $bmsParams[] = "%$bmsKeyword%";
    $bmsParams[] = "%$bmsKeyword%";
}
if ($bmsAwal !== '') {
    $bmsWhere[] = 'm.TanggalMasuk >= ?';
    $bmsParams[] = $bmsAwal;
}
if ($bmsAkhir !== '') {
    $bmsWhere[] = 'm.TanggalMasuk <= ?';
    $bmsParams[] = $bmsAkhir;
}
// Kalau tidak ada pencarian / filter, tampilkan data 7 hari terakhir saja
$bmsTampilDefault = false;
if ($bmsKeyword === '' && $bmsAwal === '' && $bmsAkhir === '') {
    $bmsTampilDefault = true;
    $bmsWhere[] = 'm.TanggalMasuk BETWEEN ? AND ?';
    $bmsParams[] = date('Y-m-d', strtotime('-6 days'));
    $bmsParams[] = date('Y-m-d');
}
$bmsKondisi = count($bmsWhere) > 0 ? 'WHERE ' . implode(' AND ', $bmsWhere) : '';

$bmsFrom = "FROM barang_masuk m
            JOIN products p ON p.ProductID = m.ProductID
            JOIN suppliers s ON s.SupplierID = m.SupplierID";

// Hitung total data untuk pagination
$bmsTotal    = (int)db_value("SELECT COUNT(*) $bmsFrom $bmsKondisi", $bmsParams);
$bmsTotalHal = max(1, (int)ceil($bmsTotal / $bmsPerHal));
$bmsHal      = min($bmsHal, $bmsTotalHal);
$bmsOffset   = ($bmsHal - 1) * $bmsPerHal;

// Ambil data untuk halaman ini
$bmsData = db_all("SELECT m.MasukID, m.NoNota, m.TanggalMasuk, p.ProductName, s.SupplierName, m.Jumlah, p.Unit
                   $bmsFrom
                   $bmsKondisi
                   ORDER BY m.TanggalMasuk DESC, m.MasukID DESC
                   LIMIT $bmsPerHal OFFSET $bmsOffset", $bmsParams);

$bmsDari   = $bmsTotal > 0 ? $bmsOffset + 1 : 0;
$bmsSampai = $bmsOffset + count($bmsData);

// Link untuk tombol halaman (tetap membawa filter)
function bmsLink($n, $q, $awal, $akhir) {
    $arr = ['q' => $q, 'awal' => $awal, 'akhir' => $akhir, 'page' => $n > 1 ? $n : ''];
    $arr = array_filter($arr, function ($v) { return $v !== ''; });
    return 'barang-masuk.php' . (count($arr) > 0 ? '?' . http_build_query($arr) : '');
}

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    /* Latar krem dan hiasan, sama seperti dashboard */
    .content { position: relative; background: #fff7ec; }
    .bms-hias { position: absolute; pointer-events: none; z-index: 0; }
    .bms-hias-1 { top: 0; right: 0; width: 200px; height: 200px; background: radial-gradient(circle at 100% 0, #fdba74 0, #fdba74 38%, transparent 39%); opacity: .55; }
    .bms-hias-2 { right: 0; bottom: 0; width: 240px; height: 150px; background: radial-gradient(circle at 100% 100%, #f97316 0, #f97316 40%, transparent 41%); opacity: .85; }
    .bms-hias-3 { top: 20px; right: 34%; width: 110px; height: 80px; background-image: radial-gradient(#f97316 2.5px, transparent 3px); background-size: 18px 18px; opacity: .55; }
    .bms-card { position: relative; z-index: 1; background: #fff; padding: 22px 24px; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); }
    .bms-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px; gap: 12px; }
    .bms-head h2 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 3px 0; }
    .bms-head p { font-size: 13px; color: #64748b; margin: 0; }
    .bms-btn-tambah { background: #f97316; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap; }
    .bms-btn-tambah:hover { background: #ea580c; }
    .bms-head-aksi { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; justify-content: flex-end; }
    .bms-btn-scan { display: inline-flex; align-items: center; gap: 7px; background: #fff; color: #f97316; border: 1.5px solid #f97316; padding: 8.5px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap; }
    .bms-btn-scan:hover { background: #fff7ed; }

    .bms-filter { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; flex-wrap: wrap; }
    .bms-input { height: 42px; box-sizing: border-box; padding: 0 14px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; color: #0f172a; background: #fff; }
    .bms-input:focus { outline: none; border-color: #f97316; }
    .bms-cari { flex: 1 1 240px; }
    .bms-btn-cari { height: 42px; padding: 0 20px; background: #1e293b; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
    .bms-btn-reset { height: 42px; padding: 0 18px; background: #e2e8f0; color: #475569; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: flex; align-items: center; }

    .bms-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
    .bms-table th { padding: 12px 14px; background: #fff7ec; color: #475569; border-bottom: 1px solid #f1e4d4; white-space: nowrap; }
    .bms-table td { padding: 13px 14px; border-bottom: 1px solid #f8efe3; color: #334155; }
    .bms-table tbody tr:last-child td { border-bottom: none; }
    .bms-table tbody tr:hover { background: #fffaf5; }
    .bms-aksi { display: flex; gap: 8px; justify-content: center; }
    .bms-icon { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none; }
    .bms-ubah { background: #fff7ed; color: #f97316; }
    .bms-hapus { background: #fef2f2; color: #ef4444; }

    .bms-foot { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; flex-wrap: wrap; gap: 12px; }
    .bms-info { font-size: 13px; color: #64748b; }
    .bms-pages { display: flex; gap: 6px; }
    .bms-pages a, .bms-pages span { min-width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; font-weight: 600; color: #475569; text-decoration: none; background: #fff; }
    .bms-pages .aktif { background: #f97316; border-color: #f97316; color: #fff; }
    .bms-ok { padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
</style>

<div class="bms-hias bms-hias-1"></div>
<div class="bms-hias bms-hias-2"></div>
<div class="bms-hias bms-hias-3"></div>

<div class="bms-card">
    <div class="bms-head">
        <div>
            <h2>Barang Masuk</h2>
            <p>Data barang yang masuk ke toko.</p>
        </div>
        <div class="bms-head-aksi">
            <a href="nota-scan.php?jenis=masuk" class="bms-btn-scan"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"/></svg>Scan Nota</a>
            <a href="barang-masuk-form.php" class="bms-btn-tambah">+ Tambah Barang Masuk</a>
        </div>
    </div>

    <?php if ($bmsPesan !== ''): ?>
        <div class="bms-ok"><?= e($bmsPesan) ?></div>
    <?php endif; ?>

    <form method="get" action="barang-masuk.php" class="bms-filter">
        <input type="text" name="q" class="bms-input bms-cari" value="<?= e($bmsKeyword) ?>" placeholder="Cari nama barang / no. nota...">
        <input type="date" name="awal" class="bms-input" value="<?= e($bmsAwal) ?>" title="Tanggal awal">
        <input type="date" name="akhir" class="bms-input" value="<?= e($bmsAkhir) ?>" title="Tanggal akhir">
        <button type="submit" class="bms-btn-cari">Cari</button>
        <a href="barang-masuk.php" class="bms-btn-reset">Reset</a>
    </form>

    <div style="overflow-x: auto; border: 1px solid #f1e4d4; border-radius: 10px;">
        <table class="bms-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Nota</th>
                    <th>Tanggal Masuk</th>
                    <th>Nama Barang</th>
                    <th>Distributor</th>
                    <th>Jumlah</th>
                    <th>Satuan</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bmsData)): ?>
                    <tr><td colspan="8" style="text-align: center; padding: 30px; color: #64748b;"><?= $bmsTampilDefault ? 'Belum ada barang masuk dalam 7 hari terakhir.' : 'Data barang masuk tidak ditemukan.' ?></td></tr>
                <?php else: ?>
                    <?php $no = $bmsOffset + 1; foreach ($bmsData as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($row['NoNota']) ?></td>
                            <td><?= date('d-m-Y', strtotime($row['TanggalMasuk'])) ?></td>
                            <td style="font-weight: 600; color: #0f172a;"><?= e($row['ProductName']) ?></td>
                            <td><?= e($row['SupplierName']) ?></td>
                            <td><?= (int)$row['Jumlah'] ?></td>
                            <td><?= e($row['Unit']) ?></td>
                            <td>
                                <div class="bms-aksi">
                                    <a href="barang-masuk-form.php?id=<?= (int)$row['MasukID'] ?>" class="bms-icon bms-ubah" title="Ubah"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg></a>
                                    <form method="post" action="barang-masuk-delete.php" class="form-hapus" onsubmit="return confirm('Yakin ingin menghapus data ini?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$row['MasukID']) ?>"><button type="submit" class="bms-icon bms-hapus" title="Hapus"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg></button></form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bms-foot">
        <div class="bms-info">Menampilkan <?= $bmsDari ?> - <?= $bmsSampai ?> dari <?= $bmsTotal ?> data</div>
        <?php if ($bmsTotalHal > 1): ?>
            <div class="bms-pages">
                <?php for ($n = 1; $n <= $bmsTotalHal; $n++): ?>
                    <?php if ($n === $bmsHal): ?>
                        <span class="aktif"><?= $n ?></span>
                    <?php else: ?>
                        <a href="<?= e(bmsLink($n, $bmsKeyword, $bmsAwal, $bmsAkhir)) ?>"><?= $n ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>