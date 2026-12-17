<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Data Barang';
$active = 'barang';

// ---------- Filter & halaman ----------
$brgKeyword = input_str('q', 'GET');
$brgKat     = input_str('kategori', 'GET');
$brgHal     = max(1, (int)input_str('hal', 'GET'));
$brgPerHal  = 10;

// Pesan hasil hapus (dikirim oleh barang-delete.php)
$brgStatus = input_str('status', 'GET');
$brgJumlah = (int)input_str('jumlah', 'GET');
$brgPesan = '';
$brgPesanOk = false;
if ($brgStatus === 'terhapus') { $brgPesan = 'Barang berhasil dihapus.'; $brgPesanOk = true; }
elseif ($brgStatus === 'ditambah') { $brgPesan = 'Barang baru berhasil ditambahkan.'; $brgPesanOk = true; }
elseif ($brgStatus === 'dipakai') { $brgPesan = 'Barang tidak bisa dihapus karena sudah punya ' . $brgJumlah . ' catatan barang masuk / keluar.'; }

$brgCond = [];
$brgParams = [];
if ($brgKeyword !== '') { $brgCond[] = 'p.ProductName ILIKE ?'; $brgParams[] = "%$brgKeyword%"; }
if ($brgKat !== '')     { $brgCond[] = 'p.CategoryID = ?';     $brgParams[] = $brgKat; }
$brgWhere = $brgCond ? 'WHERE ' . implode(' AND ', $brgCond) : '';

// Alias huruf kecil + nama variabel unik (brg...) supaya tidak bentrok dengan layout_top.php
// Stok diambil dari view stok_barang (total barang masuk - total barang keluar)
$brgSql = "SELECT 
            p.ProductID    AS id_barang, 
            p.ProductName  AS nama_barang, 
            c.CategoryName AS nama_kategori, 
            p.Unit         AS satuan_barang, 
            p.Price        AS harga_barang,
            p.Margin       AS margin_barang,
            p.beli_kosong  AS beli_kosong,
            COALESCE(sb.Stok, 0) AS stok_barang
        FROM products p 
        LEFT JOIN categories c ON p.CategoryID = c.CategoryID 
        LEFT JOIN stok_barang sb ON sb.ProductID = p.ProductID
        $brgWhere 
        ORDER BY p.ProductID DESC";
$brgSemua = db_all($brgSql, $brgParams);
$brgTotal = count($brgSemua);

$brgTotalHal = max(1, (int)ceil($brgTotal / $brgPerHal));
$brgHal      = min($brgHal, $brgTotalHal);
$brgOffset   = ($brgHal - 1) * $brgPerHal;
$daftarBarang = array_slice($brgSemua, $brgOffset, $brgPerHal);
$brgDari   = $brgTotal > 0 ? $brgOffset + 1 : 0;
$brgSampai = $brgOffset + count($daftarBarang);

// Isi dropdown filter
$brgListKat = db_all("SELECT CategoryID AS id_kat, CategoryName AS nama_kat FROM categories ORDER BY CategoryName");
$brgListNama = array_column(db_all("SELECT ProductName FROM products ORDER BY ProductName"), 'ProductName');

// Pembuat link halaman (menjaga filter tetap aktif)
$brgLink = function (int $n) use ($brgKeyword, $brgKat) {
    $q = array_filter(['q' => $brgKeyword, 'kategori' => $brgKat, 'hal' => $n > 1 ? $n : ''], fn($v) => $v !== '');
    return 'barang.php' . ($q ? '?' . http_build_query($q) : '');
};

// Rentang nomor halaman yang ditampilkan
$brgAwal  = max(1, $brgHal - 2);
$brgAkhir = min($brgTotalHal, $brgAwal + 4);
$brgAwal  = max(1, $brgAkhir - 4);

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    /* Latar krem dan hiasan, sama seperti dashboard */
    .content { position: relative; background: #fff7ec; }
    .brg-hias { position: absolute; pointer-events: none; z-index: 0; }
    .brg-hias-1 { top: 0; right: 0; width: 200px; height: 200px; background: radial-gradient(circle at 100% 0, #fdba74 0, #fdba74 38%, transparent 39%); opacity: .55; }
    .brg-hias-2 { right: 0; bottom: 0; width: 240px; height: 150px; background: radial-gradient(circle at 100% 100%, #f97316 0, #f97316 40%, transparent 41%); opacity: .85; }
    .brg-hias-3 { top: 20px; right: 34%; width: 110px; height: 80px; background-image: radial-gradient(#f97316 2.5px, transparent 3px); background-size: 18px 18px; opacity: .55; }
    .brg-card { position: relative; z-index: 1; background: #fff; padding: 22px 24px; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); }
    .brg-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px; gap: 12px; }
    .brg-head h2 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 3px 0; }
    .brg-head p { font-size: 13px; color: #64748b; margin: 0; }
    .brg-btn-tambah { background: #f97316; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap; }
    .brg-btn-tambah:hover { background: #ea580c; }
    .brg-head-aksi { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; justify-content: flex-end; }
    .brg-btn-cetak { background: #1e293b; color: #fff; padding: 10px 18px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 14px; white-space: nowrap; display: inline-flex; align-items: center; gap: 7px; font-family: inherit; }
    .brg-btn-cetak:hover { background: #0f172a; }
    .ctk-modal { display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15,23,42,.45); align-items: center; justify-content: center; padding: 16px; }
    .ctk-modal.buka { display: flex; }
    .ctk-box { background: #fff; border-radius: 14px; width: 100%; max-width: 420px; padding: 22px 24px; box-shadow: 0 10px 30px rgba(0,0,0,.2); }
    .ctk-box h3 { margin: 0 0 4px 0; font-size: 18px; color: #0f172a; }
    .ctk-box p { margin: 0 0 16px 0; font-size: 13px; color: #64748b; }
    .ctk-pilih { display: flex; gap: 8px; margin-bottom: 14px; }
    .ctk-pilih label { flex: 1; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; cursor: pointer; font-size: 14px; font-weight: 600; color: #475569; display: flex; align-items: center; gap: 8px; }
    .ctk-pilih label:has(input:checked) { border-color: #f97316; background: #fff7ed; color: #c2410c; }
    .ctk-box select, .ctk-box input[type=text] { width: 100%; height: 42px; box-sizing: border-box; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0 12px; font-size: 14px; color: #0f172a; background: #fff; }
    .ctk-box select:focus, .ctk-box input[type=text]:focus { border-color: #f97316; outline: none; box-shadow: 0 0 0 3px rgba(249,115,22,.1); }
    .ctk-tombol { display: flex; gap: 10px; justify-content: flex-end; margin-top: 18px; }
    .ctk-batal { height: 40px; padding: 0 18px; border: none; border-radius: 8px; background: #e2e8f0; color: #475569; font-weight: 600; cursor: pointer; font-family: inherit; }
    .ctk-ok { height: 40px; padding: 0 20px; border: none; border-radius: 8px; background: #f97316; color: #fff; font-weight: 700; cursor: pointer; font-family: inherit; }
    .ctk-ok:hover { background: #ea580c; }

    .brg-filter { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; flex-wrap: wrap; }
    .brg-search { position: relative; flex: 1 1 280px; min-width: 220px; }
    .brg-search svg { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #64748b; }
    .brg-input, .brg-select {
        height: 42px !important; line-height: 20px !important; box-sizing: border-box;
        border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px !important;
        color: #0f172a !important; background-color: #fff !important; outline: none;
    }
    .brg-input { width: 100%; padding: 10px 14px 10px 40px !important; }
    .brg-select {
        -webkit-appearance: none; appearance: none; width: 210px !important; flex: 0 0 210px; padding: 10px 36px 10px 14px !important; cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important; background-position: right 12px center !important;
    }
    .brg-input:focus, .brg-select:focus { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,0.1); }
    .brg-btn-cari { height: 42px; padding: 0 20px; background: #1e293b; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; }
    .brg-btn-reset { height: 42px; padding: 0 18px; background: #e2e8f0; color: #475569; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: flex; align-items: center; }

    .brg-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
    .table-wrap { border: 1px solid #f1e4d4; border-radius: 10px; }
    .brg-table th { padding: 12px 14px; background: #fff7ec; color: #475569; font-weight: 600; border-bottom: 1px solid #f1e4d4; white-space: nowrap; }
    .brg-table td { padding: 13px 14px; border-bottom: 1px solid #f8efe3; vertical-align: middle; }
    .brg-table tbody tr:last-child td { border-bottom: none; }
    .brg-table tbody tr:hover { background: #fffaf5; }
    .brg-kode { color: #64748b; font-weight: 500; letter-spacing: .3px; }
    .brg-nama { font-weight: 600; color: #0f172a; }
    .brg-muted { color: #64748b; }
    .brg-stok { font-weight: 700; color: #0f172a; }
    .brg-stok-habis { font-weight: 700; color: #ef4444; }

    .brg-jual { font-size: 15px; font-weight: 700; color: #16a34a; line-height: 1.2; }
    .brg-jual small { font-size: 11px; font-weight: 500; color: #94a3b8; margin-left: 4px; }
    .brg-beli { font-size: 14px; color: #111827; }

    .brg-aksi { display: flex; gap: 8px; justify-content: center; }
    .brg-icon { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none; transition: .15s; }
    .brg-icon-ubah { background: #fff7ed; color: #f97316; }
    .brg-icon-ubah:hover { background: #ffedd5; }
    .brg-icon-hapus { background: #fef2f2; color: #ef4444; }
    .brg-icon-hapus:hover { background: #fee2e2; }

    .brg-foot { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; gap: 12px; flex-wrap: wrap; }
    .brg-info { font-size: 13px; color: #64748b; }
    .brg-pages { display: flex; gap: 6px; }
    .brg-pages a, .brg-pages span { min-width: 34px; height: 34px; padding: 0 8px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; font-weight: 600; color: #475569; text-decoration: none; background: #fff; }
    .brg-pages a:hover { border-color: #f97316; color: #f97316; }
    .brg-pages .aktif { background: #f97316; border-color: #f97316; color: #fff; }
    .brg-pages .mati { opacity: .4; }
    .brg-kosong { padding: 36px; text-align: center; color: #64748b; }
    .table-wrap { overflow-x: auto; }
</style>

<div class="brg-hias brg-hias-1"></div>
<div class="brg-hias brg-hias-2"></div>
<div class="brg-hias brg-hias-3"></div>

<div class="brg-card">
    <div class="brg-head">
        <div>
            <h2>Data Barang</h2>
            <p>Kelola data barang yang tersedia di toko.</p>
        </div>
        <div class="brg-head-aksi">
            <a href="barang-form.php" class="brg-btn-tambah">+ Tambah Barang</a>
            <button type="button" class="brg-btn-cetak" id="ctkBuka">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a2 2 0 012-2h14a2 2 0 012 2v6a1 1 0 01-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>
                Cetak
            </button>
        </div>
    </div>

    <?php if ($brgPesan !== ''): ?>
        <div style="padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; font-weight: 500; <?= $brgPesanOk ? 'background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;' : 'background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;' ?>"><?= e($brgPesan) ?></div>
    <?php endif; ?>

    <form method="get" action="barang.php" class="brg-filter">
        <div class="brg-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="text" name="q" class="brg-input" value="<?= e($brgKeyword) ?>" placeholder="Cari nama barang...">
        </div>

        <select name="kategori" class="brg-select" onchange="this.form.submit()">
            <option value="">Semua Kategori</option>
            <?php foreach ($brgListKat as $k): ?>
                <option value="<?= e($k['id_kat']) ?>" <?= ((string)$k['id_kat'] === (string)$brgKat) ? 'selected' : '' ?>><?= e($k['nama_kat']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="brg-btn-cari">Cari</button>
        <a href="barang.php" class="brg-btn-reset">Reset</a>
    </form>

    <div class="table-wrap">
        <table class="brg-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Satuan</th>
                    <th>Harga Beli</th>
                    <th>Harga Jual</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarBarang)): ?>
                    <tr><td colspan="9" class="brg-kosong">Data barang tidak ditemukan.</td></tr>
                <?php else: ?>
                    <?php
                    $brgNo = $brgOffset + 1;
                    foreach ($daftarBarang as $brg):
                        $brgId        = $brg['id_barang'] ?? '';
                        $brgKode      = 'BRG' . str_pad((string)$brgId, 3, '0', STR_PAD_LEFT);
                        $brgNama      = $brg['nama_barang'] ?? '-';
                        $brgKategori  = $brg['nama_kategori'] ?? '-';
                        $brgSatuan    = $brg['satuan_barang'] ?? '-';
                        $brgStok      = (int)($brg['stok_barang'] ?? 0);
                        $brgHargaBeli = (float)($brg['harga_barang'] ?? 0);
                        $brgMargin    = isset($brg['margin_barang']) ? (float)$brg['margin_barang'] : 20.0;
                        $brgHargaJual = $brgHargaBeli + ($brgHargaBeli * ($brgMargin / 100));
                        $brgBeliKosong = !empty($brg['beli_kosong']);
                    ?>
                        <tr>
                            <td class="brg-muted"><?= $brgNo++ ?></td>
                            <td class="brg-kode"><?= e($brgKode) ?></td>
                            <td class="brg-nama"><?= e($brgNama) ?></td>
                            <td class="brg-muted"><?= e($brgKategori) ?></td>
                            <td class="<?= $brgStok <= 0 ? 'brg-stok-habis' : 'brg-stok' ?>"><?= $brgStok ?></td>
                            <td class="brg-muted"><?= e($brgSatuan) ?></td>
                            <td class="brg-beli"><?= $brgBeliKosong ? '-' : 'Rp ' . number_format($brgHargaBeli, 0, ',', '.') ?></td>
                            <td>
                                <div class="brg-jual">
                                    Rp <?= number_format($brgHargaJual, 0, ',', '.') ?>
                                    <?php if (!$brgBeliKosong): ?><small>(+<?= rtrim(rtrim(number_format($brgMargin, 2, '.', ''), '0'), '.') ?>%)</small><?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="brg-aksi">
                                    <a href="barang-form.php?id=<?= urlencode((string)$brgId) ?>" class="brg-icon brg-icon-ubah" title="Ubah">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                    </a>
                                    <form method="post" action="barang-delete.php" class="form-hapus" onsubmit="return confirm('Yakin ingin menghapus?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$brgId) ?>"><button type="submit" class="brg-icon brg-icon-hapus" title="Hapus">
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

    <div class="brg-foot">
        <div class="brg-info">Menampilkan <?= $brgDari ?> - <?= $brgSampai ?> dari <?= $brgTotal ?> data</div>
        <?php if ($brgTotalHal > 1): ?>
            <div class="brg-pages">
                <?php if ($brgHal > 1): ?><a href="<?= e($brgLink($brgHal - 1)) ?>">&lsaquo;</a><?php else: ?><span class="mati">&lsaquo;</span><?php endif; ?>
                <?php for ($n = $brgAwal; $n <= $brgAkhir; $n++): ?>
                    <?php if ($n === $brgHal): ?><span class="aktif"><?= $n ?></span><?php else: ?><a href="<?= e($brgLink($n)) ?>"><?= $n ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($brgHal < $brgTotalHal): ?><a href="<?= e($brgLink($brgHal + 1)) ?>">&rsaquo;</a><?php else: ?><span class="mati">&rsaquo;</span><?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="ctk-modal" id="ctkModal">
    <form class="ctk-box" method="get" action="barang-cetak.php">
        <h3>Cetak Data Barang</h3>
        <p>Pilih barang yang ingin dicetak.</p>

        <div class="ctk-pilih">
            <label><input type="radio" name="mode" value="kategori" checked> Kategori</label>
            <label><input type="radio" name="mode" value="nama"> Nama Barang</label>
        </div>

        <div id="ctkKategori">
            <select name="kategori">
                <option value="">Semua Kategori</option>
                <?php foreach ($brgListKat as $k): ?>
                    <option value="<?= e($k['id_kat']) ?>"><?= e($k['nama_kat']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="ctkNama" style="display:none;">
            <input type="text" name="q" list="ctkDaftarNama" placeholder="Ketik nama barang..." autocomplete="off" disabled>
            <datalist id="ctkDaftarNama">
                <?php foreach ($brgListNama as $n): ?><option value="<?= e($n) ?>"></option><?php endforeach; ?>
            </datalist>
        </div>

        <div class="ctk-tombol">
            <button type="button" class="ctk-batal" id="ctkTutup">Batal</button>
            <button type="submit" class="ctk-ok">Cetak</button>
        </div>
    </form>
</div>

<script>
(function () {
    var modal = document.getElementById('ctkModal');
    var radios = modal.querySelectorAll('input[name=mode]');
    var boxKat = document.getElementById('ctkKategori');
    var boxNama = document.getElementById('ctkNama');
    var selKat = boxKat.querySelector('select');
    var inpNama = boxNama.querySelector('input');

    function ganti() {
        var nama = modal.querySelector('input[name=mode]:checked').value === 'nama';
        boxKat.style.display = nama ? 'none' : '';
        boxNama.style.display = nama ? '' : 'none';
        selKat.disabled = nama;
        inpNama.disabled = !nama;
        inpNama.required = nama;
    }
    for (var i = 0; i < radios.length; i++) { radios[i].addEventListener('change', ganti); }
    document.getElementById('ctkBuka').addEventListener('click', function () { modal.classList.add('buka'); ganti(); });
    document.getElementById('ctkTutup').addEventListener('click', function () { modal.classList.remove('buka'); });
    modal.addEventListener('click', function (e) { if (e.target === modal) { modal.classList.remove('buka'); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { modal.classList.remove('buka'); } });
})();
</script>
<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>