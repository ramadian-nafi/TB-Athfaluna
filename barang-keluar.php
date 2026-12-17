<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Barang Keluar';
$active = 'barang-keluar';
date_default_timezone_set('Asia/Jakarta');

// Ambil nilai filter dari URL
$bklKeyword = input_str('q', 'GET');
$bklAwal    = input_str('awal', 'GET');
$bklAkhir   = input_str('akhir', 'GET');
$bklHal     = max(1, (int)input_str('page', 'GET'));
$bklPerHal  = 10;

// Pesan setelah simpan / hapus
$bklStatus = input_str('status', 'GET');
$bklPesan = '';
if ($bklStatus === 'terhapus') { $bklPesan = 'Data barang keluar berhasil dihapus.'; }
if ($bklStatus === 'tersimpan') { $bklPesan = 'Data barang keluar berhasil disimpan.'; }
if ($bklStatus === 'stokkurang') { $bklPesan = 'Tidak bisa dihapus: stok barang akan menjadi minus.'; }
if ($bklStatus === 'kasir') { $bklPesan = 'Baris dari kasir tidak bisa diubah atau dihapus manual. Data ini mengikuti Riwayat Penjualan.'; }
if ($bklStatus === 'gagal') { $bklPesan = 'Data gagal dihapus.'; }

// Susun kondisi WHERE sesuai filter yang diisi
$bklWhere = [];
$bklParams = [];
if ($bklKeyword !== '') {
    $bklWhere[] = '(k.NoNota ILIKE ? OR p.ProductName ILIKE ? OR k.Tujuan ILIKE ?)';
    $bklParams[] = "%$bklKeyword%";
    $bklParams[] = "%$bklKeyword%";
    $bklParams[] = "%$bklKeyword%";
}
if ($bklAwal !== '') {
    $bklWhere[] = 'k.TanggalKeluar >= ?';
    $bklParams[] = $bklAwal;
}
if ($bklAkhir !== '') {
    $bklWhere[] = 'k.TanggalKeluar <= ?';
    $bklParams[] = $bklAkhir;
}
// Kalau tidak ada pencarian / filter, tampilkan data 7 hari terakhir saja
$bklTampilDefault = false;
if ($bklKeyword === '' && $bklAwal === '' && $bklAkhir === '') {
    $bklTampilDefault = true;
    $bklWhere[] = 'k.TanggalKeluar BETWEEN ? AND ?';
    $bklParams[] = date('Y-m-d', strtotime('-6 days'));
    $bklParams[] = date('Y-m-d');
}
$bklKondisi = count($bklWhere) > 0 ? 'WHERE ' . implode(' AND ', $bklWhere) : '';

$bklFrom = "FROM barang_keluar k
            JOIN products p ON p.ProductID = k.ProductID";

// Hitung total data untuk pagination
$bklTotal    = (int)db_value("SELECT COUNT(*) $bklFrom $bklKondisi", $bklParams);
$bklTotalHal = max(1, (int)ceil($bklTotal / $bklPerHal));
$bklHal      = min($bklHal, $bklTotalHal);
$bklOffset   = ($bklHal - 1) * $bklPerHal;

// Ambil data untuk halaman ini
$bklData = db_all("SELECT k.KeluarID, k.NoNota, k.TanggalKeluar, p.ProductName, k.Tujuan, k.Jumlah, p.Unit
                   $bklFrom
                   $bklKondisi
                   ORDER BY k.TanggalKeluar DESC, k.KeluarID DESC
                   LIMIT $bklPerHal OFFSET $bklOffset", $bklParams);

$bklDari   = $bklTotal > 0 ? $bklOffset + 1 : 0;
$bklSampai = $bklOffset + count($bklData);

// Link untuk tombol halaman (tetap membawa filter)
function bklLink($n, $q, $awal, $akhir) {
    $arr = ['q' => $q, 'awal' => $awal, 'akhir' => $akhir, 'page' => $n > 1 ? $n : ''];
    $arr = array_filter($arr, function ($v) { return $v !== ''; });
    return 'barang-keluar.php' . (count($arr) > 0 ? '?' . http_build_query($arr) : '');
}

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    /* Latar krem dan hiasan, sama seperti dashboard */
    .content { position: relative; background: #fff7ec; }
    .bkl-hias { position: absolute; pointer-events: none; z-index: 0; }
    .bkl-hias-1 { top: 0; right: 0; width: 200px; height: 200px; background: radial-gradient(circle at 100% 0, #fdba74 0, #fdba74 38%, transparent 39%); opacity: .55; }
    .bkl-hias-2 { right: 0; bottom: 0; width: 240px; height: 150px; background: radial-gradient(circle at 100% 100%, #f97316 0, #f97316 40%, transparent 41%); opacity: .85; }
    .bkl-hias-3 { top: 20px; right: 34%; width: 110px; height: 80px; background-image: radial-gradient(#f97316 2.5px, transparent 3px); background-size: 18px 18px; opacity: .55; }
    .bkl-card { position: relative; z-index: 1; background: #fff; padding: 22px 24px; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); }
    .bkl-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px; gap: 12px; }
    .bkl-head h2 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 3px 0; }
    .bkl-head p { font-size: 13px; color: #64748b; margin: 0; }
    .bkl-btn-tambah { background: #f97316; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap; }
    .bkl-btn-tambah:hover { background: #ea580c; }
    .bkl-head-aksi { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; justify-content: flex-end; }
    .bkl-btn-scan { display: inline-flex; align-items: center; gap: 7px; background: #fff; color: #f97316; border: 1.5px solid #f97316; padding: 8.5px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap; }
    .bkl-btn-scan:hover { background: #fff7ed; }

    .bkl-filter { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; flex-wrap: wrap; }
    .bkl-input { height: 42px; box-sizing: border-box; padding: 0 14px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; color: #0f172a; background: #fff; }
    .bkl-input:focus { outline: none; border-color: #f97316; }
    .bkl-cari { flex: 1 1 240px; }
    .bkl-btn-cari { height: 42px; padding: 0 20px; background: #1e293b; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
    .bkl-btn-reset { height: 42px; padding: 0 18px; background: #e2e8f0; color: #475569; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: flex; align-items: center; }

    .bkl-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
    .bkl-table th { padding: 12px 14px; background: #fff7ec; color: #475569; border-bottom: 1px solid #f1e4d4; white-space: nowrap; }
    .bkl-table td { padding: 13px 14px; border-bottom: 1px solid #f8efe3; color: #334155; }
    .bkl-table tbody tr:last-child td { border-bottom: none; }
    .bkl-table tbody tr:hover { background: #fffaf5; }
    .bkl-kunci { font-size: 12px; font-weight: 600; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 999px; }
    .bkl-aksi { display: flex; gap: 8px; justify-content: center; }
    .bkl-icon { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none; }
    .bkl-ubah { background: #fff7ed; color: #f97316; }
    .bkl-hapus { background: #fef2f2; color: #ef4444; }

    .bkl-foot { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; flex-wrap: wrap; gap: 12px; }
    .bkl-info { font-size: 13px; color: #64748b; }
    .bkl-pages { display: flex; gap: 6px; }
    .bkl-pages a, .bkl-pages span { min-width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; font-weight: 600; color: #475569; text-decoration: none; background: #fff; }
    .bkl-pages .aktif { background: #f97316; border-color: #f97316; color: #fff; }
    .bkl-ok { padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
</style>

<div class="bkl-hias bkl-hias-1"></div>
<div class="bkl-hias bkl-hias-2"></div>
<div class="bkl-hias bkl-hias-3"></div>

<div class="bkl-card">
    <div class="bkl-head">
        <div>
            <h2>Barang Keluar</h2>
            <p>Data barang yang keluar dari toko.</p>
        </div>
        <div class="bkl-head-aksi">
            <a href="nota-scan.php?jenis=keluar" class="bkl-btn-scan"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"/></svg>Scan Nota</a>
            <a href="barang-keluar-form.php" class="bkl-btn-tambah">+ Tambah Barang Keluar</a>
        </div>
    </div>

    <?php if ($bklPesan !== ''): ?>
        <div class="bkl-ok"><?= e($bklPesan) ?></div>
    <?php endif; ?>

    <form method="get" action="barang-keluar.php" class="bkl-filter">
        <input type="text" name="q" class="bkl-input bkl-cari" value="<?= e($bklKeyword) ?>" placeholder="Cari nama barang / no. nota / tujuan...">
        <input type="date" name="awal" class="bkl-input" value="<?= e($bklAwal) ?>" title="Tanggal awal">
        <input type="date" name="akhir" class="bkl-input" value="<?= e($bklAkhir) ?>" title="Tanggal akhir">
        <button type="submit" class="bkl-btn-cari">Cari</button>
        <a href="barang-keluar.php" class="bkl-btn-reset">Reset</a>
    </form>

    <div style="overflow-x: auto; border: 1px solid #f1e4d4; border-radius: 10px;">
        <table class="bkl-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Nota</th>
                    <th>Tanggal Keluar</th>
                    <th>Nama Barang</th>
                    <th>Tujuan</th>
                    <th>Jumlah</th>
                    <th>Satuan</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bklData)): ?>
                    <tr><td colspan="8" style="text-align: center; padding: 30px; color: #64748b;"><?= $bklTampilDefault ? 'Belum ada barang keluar dalam 7 hari terakhir.' : 'Data barang keluar tidak ditemukan.' ?></td></tr>
                <?php else: ?>
                    <?php $no = $bklOffset + 1; foreach ($bklData as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($row['NoNota']) ?></td>
                            <td><?= date('d-m-Y', strtotime($row['TanggalKeluar'])) ?></td>
                            <td style="font-weight: 600; color: #0f172a;"><?= e($row['ProductName']) ?></td>
                            <td><?= e($row['Tujuan']) ?></td>
                            <td><?= (int)$row['Jumlah'] ?></td>
                            <td><?= e($row['Unit']) ?></td>
                            <td>
                                <div class="bkl-aksi">
                                <?php if (baris_dari_kasir($row['Tujuan'])): ?>
                                    <span class="bkl-kunci" title="Dibuat otomatis oleh kasir">Kasir</span>
                                <?php else: ?>
                                    <a href="barang-keluar-form.php?id=<?= (int)$row['KeluarID'] ?>" class="bkl-icon bkl-ubah" title="Ubah"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg></a>
                                    <form method="post" action="barang-keluar-delete.php" class="form-hapus" onsubmit="return confirm('Yakin ingin menghapus data ini?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$row['KeluarID']) ?>"><button type="submit" class="bkl-icon bkl-hapus" title="Hapus"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg></button></form>
                                <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bkl-foot">
        <div class="bkl-info">Menampilkan <?= $bklDari ?> - <?= $bklSampai ?> dari <?= $bklTotal ?> data</div>
        <?php if ($bklTotalHal > 1): ?>
            <div class="bkl-pages">
                <?php for ($n = 1; $n <= $bklTotalHal; $n++): ?>
                    <?php if ($n === $bklHal): ?>
                        <span class="aktif"><?= $n ?></span>
                    <?php else: ?>
                        <a href="<?= e(bklLink($n, $bklKeyword, $bklAwal, $bklAkhir)) ?>"><?= $n ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>