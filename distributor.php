<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Data Distributor';
$active = 'distributor';

// Nama variabel diberi awalan "dst" agar tidak tertimpa oleh layout_top.php
$dstKeyword = input_str('q', 'GET');
$dstHal     = max(1, (int)input_str('page', 'GET'));
$dstPerHal  = 10;

// Pesan hasil hapus (dikirim oleh distributor-delete.php)
$dstStatus = input_str('status', 'GET');
$dstJumlah = (int)input_str('jumlah', 'GET');
$dstPesan = '';
$dstPesanOk = false;
if ($dstStatus === 'terhapus') { $dstPesan = 'Distributor berhasil dihapus.'; $dstPesanOk = true; }
elseif ($dstStatus === 'dipakai') { $dstPesan = 'Distributor tidak bisa dihapus karena masih dipakai oleh ' . $dstJumlah . ' barang. Ubah distributor barang tersebut terlebih dahulu.'; }
elseif ($dstStatus === 'gagal') { $dstPesan = 'Distributor gagal dihapus.'; }

$dstWhere = '';
$dstParams = [];
if ($dstKeyword !== '') {
    $dstWhere = 'WHERE SupplierName ILIKE ?';
    $dstParams[] = "%$dstKeyword%";
}

$dstTotal      = (int)db_value("SELECT COUNT(*) FROM suppliers $dstWhere", $dstParams);
$dstTotalHal   = max(1, (int)ceil($dstTotal / $dstPerHal));
$dstHal        = min($dstHal, $dstTotalHal);
$dstOffset     = ($dstHal - 1) * $dstPerHal;

$dstSql = "SELECT SupplierID AS id_distributor, SupplierName AS nama_distributor, Phone AS telp, Address AS alamat, City AS kota
           FROM suppliers
           $dstWhere
           ORDER BY SupplierID DESC
           LIMIT $dstPerHal OFFSET $dstOffset";
$daftarDistributor = db_all($dstSql, $dstParams);

$dstDari   = $dstTotal > 0 ? $dstOffset + 1 : 0;
$dstSampai = $dstOffset + count($daftarDistributor);

$dstLink = function (int $n) use ($dstKeyword) {
    $q = array_filter(['q' => $dstKeyword, 'page' => $n > 1 ? $n : ''], fn($v) => $v !== '');
    return 'distributor.php' . ($q ? '?' . http_build_query($q) : '');
};

$dstAwal  = max(1, $dstHal - 2);
$dstAkhir = min($dstTotalHal, $dstAwal + 4);
$dstAwal  = max(1, $dstAkhir - 4);

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    /* Latar krem dan hiasan, sama seperti dashboard */
    .content { position: relative; background: #fff7ec; }
    .dst-hias { position: absolute; pointer-events: none; z-index: 0; }
    .dst-hias-1 { top: 0; right: 0; width: 200px; height: 200px; background: radial-gradient(circle at 100% 0, #fdba74 0, #fdba74 38%, transparent 39%); opacity: .55; }
    .dst-hias-2 { right: 0; bottom: 0; width: 240px; height: 150px; background: radial-gradient(circle at 100% 100%, #f97316 0, #f97316 40%, transparent 41%); opacity: .85; }
    .dst-hias-3 { top: 20px; right: 34%; width: 110px; height: 80px; background-image: radial-gradient(#f97316 2.5px, transparent 3px); background-size: 18px 18px; opacity: .55; }
    .dst-card { position: relative; z-index: 1; background: #fff; padding: 22px 24px; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); }
    .dst-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px; gap: 12px; }
    .dst-head h2 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 3px 0; }
    .dst-head p { font-size: 13px; color: #64748b; margin: 0; }
    .dst-btn-tambah { background: #f97316; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap; }
    .dst-btn-tambah:hover { background: #ea580c; }

    .dst-filter { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; flex-wrap: wrap; }
    .dst-search { position: relative; flex: 1 1 280px; max-width: 420px; }
    .dst-search svg { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #64748b; }
    .dst-input { width: 100%; height: 42px !important; box-sizing: border-box; padding: 10px 14px 10px 40px !important; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px !important; color: #0f172a !important; background: #fff !important; outline: none; }
    .dst-input:focus { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,0.1); }
    .dst-btn-cari { height: 42px; padding: 0 20px; background: #1e293b; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; }
    .dst-btn-reset { height: 42px; padding: 0 18px; background: #e2e8f0; color: #475569; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: flex; align-items: center; }

    .dst-wrap { overflow-x: auto; border: 1px solid #f1e4d4; border-radius: 10px; }
    .dst-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
    .dst-table th { padding: 12px 14px; background: #fff7ec; color: #475569; font-weight: 600; border-bottom: 1px solid #f1e4d4; white-space: nowrap; }
    .dst-table td { padding: 13px 14px; border-bottom: 1px solid #f8efe3; vertical-align: middle; }
    .dst-table tbody tr:last-child td { border-bottom: none; }
    .dst-table tbody tr:hover { background: #fffaf5; }
    .dst-nama { font-weight: 600; color: #0f172a; }
    .dst-muted { color: #64748b; }

    .dst-aksi { display: flex; gap: 8px; justify-content: center; }
    .dst-icon { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none; transition: .15s; }
    .dst-icon-ubah { background: #fff7ed; color: #f97316; }
    .dst-icon-ubah:hover { background: #ffedd5; }
    .dst-icon-hapus { background: #fef2f2; color: #ef4444; }
    .dst-icon-hapus:hover { background: #fee2e2; }

    .dst-foot { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; gap: 12px; flex-wrap: wrap; }
    .dst-info { font-size: 13px; color: #64748b; }
    .dst-pages { display: flex; gap: 6px; }
    .dst-pages a, .dst-pages span { min-width: 34px; height: 34px; padding: 0 8px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; font-weight: 600; color: #475569; text-decoration: none; background: #fff; }
    .dst-pages a:hover { border-color: #f97316; color: #f97316; }
    .dst-pages .aktif { background: #f97316; border-color: #f97316; color: #fff; }
    .dst-pages .mati { opacity: .4; }
    .dst-kosong { padding: 36px; text-align: center; color: #64748b; }
</style>

<div class="dst-hias dst-hias-1"></div>
<div class="dst-hias dst-hias-2"></div>
<div class="dst-hias dst-hias-3"></div>

<div class="dst-card">
    <div class="dst-head">
        <div>
            <h2>Data Distributor</h2>
            <p>Kelola data distributor atau supplier barang.</p>
        </div>
        <a href="distributor-form.php" class="dst-btn-tambah">+ Tambah Distributor</a>
    </div>

    <?php if ($dstPesan !== ''): ?>
        <div style="padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; font-weight: 500; <?= $dstPesanOk ? 'background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;' ?>"><?= e($dstPesan) ?></div>
    <?php endif; ?>

    <form method="get" action="distributor.php" class="dst-filter">
        <div class="dst-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="text" name="q" class="dst-input" value="<?= e($dstKeyword) ?>" placeholder="Cari nama distributor...">
        </div>
        <button type="submit" class="dst-btn-cari">Cari</button>
        <a href="distributor.php" class="dst-btn-reset">Reset</a>
    </form>

    <div class="dst-wrap">
        <table class="dst-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Distributor</th>
                    <th>Kontak</th>
                    <th>Alamat</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarDistributor)): ?>
                    <tr><td colspan="5" class="dst-kosong">Data distributor tidak ditemukan.</td></tr>
                <?php else: ?>
                    <?php
                    $dstNo = $dstOffset + 1;
                    foreach ($daftarDistributor as $dst):
                        $dstId     = $dst['id_distributor'] ?? '';
                        $dstNama   = $dst['nama_distributor'] ?? '-';
                        $dstTelp   = trim((string)($dst['telp'] ?? ''));
                        $dstAlamat = trim((string)($dst['alamat'] ?? ''));
                        $dstKota   = trim((string)($dst['kota'] ?? ''));
                        $dstAlamatLengkap = trim($dstAlamat . ($dstAlamat !== '' && $dstKota !== '' ? ', ' : '') . $dstKota);
                    ?>
                        <tr>
                            <td class="dst-muted"><?= $dstNo++ ?></td>
                            <td class="dst-nama"><?= e($dstNama) ?></td>
                            <td class="dst-muted"><?= e($dstTelp !== '' ? $dstTelp : '-') ?></td>
                            <td class="dst-muted"><?= e($dstAlamatLengkap !== '' ? $dstAlamatLengkap : '-') ?></td>
                            <td>
                                <div class="dst-aksi">
                                    <a href="distributor-form.php?id=<?= urlencode((string)$dstId) ?>" class="dst-icon dst-icon-ubah" title="Ubah">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                    </a>
                                    <form method="post" action="distributor-delete.php" class="form-hapus" onsubmit="return confirm('Yakin ingin menghapus distributor ini?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$dstId) ?>"><button type="submit" class="dst-icon dst-icon-hapus" title="Hapus">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg>
                                    </button></form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="dst-foot">
        <div class="dst-info">Menampilkan <?= $dstDari ?> - <?= $dstSampai ?> dari <?= $dstTotal ?> data</div>
        <?php if ($dstTotalHal > 1): ?>
            <div class="dst-pages">
                <?php if ($dstHal > 1): ?><a href="<?= e($dstLink($dstHal - 1)) ?>">&lsaquo;</a><?php else: ?><span class="mati">&lsaquo;</span><?php endif; ?>
                <?php for ($n = $dstAwal; $n <= $dstAkhir; $n++): ?>
                    <?php if ($n === $dstHal): ?><span class="aktif"><?= $n ?></span><?php else: ?><a href="<?= e($dstLink($n)) ?>"><?= $n ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($dstHal < $dstTotalHal): ?><a href="<?= e($dstLink($dstHal + 1)) ?>">&rsaquo;</a><?php else: ?><span class="mati">&rsaquo;</span><?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>