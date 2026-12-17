<?php
require_once __DIR__ . '/includes/bootstrap.php';
$admin = require_login();

$id = input_str('id', 'GET');
$isEdit = $id !== '';
$pageTitle = $isEdit ? 'Ubah Barang' : 'Tambah Barang';
$active = 'barang';

$success = '';
$error = '';

$formKosong = ['productname' => '', 'supplierid' => '', 'categoryid' => '', 'unit' => '', 'price' => '', 'sell' => '', 'margin' => '20'];

// Angka tanpa nol di belakang koma, contoh: 40.0000 -> 40, 49.0100 -> 49.01
function fmtAngka($n): string { return rtrim(rtrim(number_format((float)$n, 4, '.', ''), '0'), '.'); }
$form = $formKosong;

// Mode ubah: isi form dengan data barang yang ada
if ($isEdit) {
    $dataBarang = db_one("SELECT * FROM products WHERE ProductID = ?", [$id]);
    if (!$dataBarang) die('Barang tidak ditemukan.');

    $dataBarang = array_change_key_case($dataBarang, CASE_LOWER);
    $form = [
        'productname' => $dataBarang['productname'] ?? '',
        'supplierid'  => $dataBarang['supplierid'] ?? '',
        'categoryid'  => $dataBarang['categoryid'] ?? '',
        'unit'        => $dataBarang['unit'] ?? '',
        'price'       => round((float)($dataBarang['price'] ?? 0)),
        'margin'      => fmtAngka($dataBarang['margin'] ?? 20),
    ];
    $form['sell'] = round((float)$form['price'] * (1 + ((float)$form['margin'] / 100)));
    if (!empty($dataBarang['beli_kosong'])) {
        // Harga beli memang dikosongkan: tampilkan kosong, hanya harga jual yang terisi
        $form['price']  = '';
        $form['margin'] = '';
    }
}

if (is_post()) {
    csrf_check();
    $aksi = input_str('action');

    $form['productname'] = trim(input_str('ProductName'));
    $form['unit']        = trim(input_str('Unit'));
    $form['price']       = trim(input_str('Price'));
    $form['margin']      = trim(input_str('Margin'));
    $form['sell']        = trim(input_str('SellPrice'));

    $catId  = trim(input_str('CategoryID'));
    $newCat = trim(input_str('NewCategory'));
    $supId  = trim(input_str('SupplierID'));
    $newSup = trim(input_str('NewSupplier'));

    try {
        if ($aksi === 'add_category') {
            // Tombol "Tambah Kategori": hanya simpan kategori baru, data barang tetap di form
            if ($newCat === '') {
                $error = 'Ketik nama kategori baru terlebih dahulu.';
            } else {
                $catId = (string)((int)db_value("SELECT MAX(CategoryID) FROM categories") + 1);
                db_exec("INSERT INTO categories (CategoryID, CategoryName) VALUES (?, ?)", [$catId, $newCat]);
                $success = 'Kategori "' . $newCat . '" ditambahkan dan sudah dipilih.';
            }
        } elseif ($aksi === 'add_supplier') {
            // Tombol "Tambah Distributor": hanya simpan distributor baru, data barang tetap di form
            if ($newSup === '') {
                $error = 'Ketik nama distributor baru terlebih dahulu.';
            } else {
                $supId = (string)((int)db_value("SELECT MAX(SupplierID) FROM suppliers") + 1);
                db_exec("INSERT INTO suppliers (SupplierID, SupplierName) VALUES (?, ?)", [$supId, $newSup]);
                $success = 'Distributor "' . $newSup . '" ditambahkan dan sudah dipilih.';
            }
        } else {
            // Tombol "Simpan Data"
            $kurang = [];
            if ($form['productname'] === '') $kurang[] = 'Nama Barang';
            if ($catId === '' && $newCat === '') $kurang[] = 'Kategori';
            if ($supId === '' && $newSup === '') $kurang[] = 'Distributor';
            if ($form['unit'] === '') $kurang[] = 'Satuan';
            // Harga Beli boleh dikosongkan. Kalau kosong, Harga Jual wajib diisi.
            $beliKosong = $form['price'] === '';
            $jualAda    = $form['sell'] !== '' && is_numeric($form['sell']) && (float)$form['sell'] > 0;
            if (!$beliKosong && !is_numeric($form['price'])) $kurang[] = 'Harga Beli';
            if ($beliKosong && !$jualAda) $kurang[] = 'Harga Beli atau Harga Jual';
            // Margin boleh dikosongkan kalau Harga Jual diisi (margin dihitung otomatis dari harga jual)
            $adaJual = !$beliKosong && $jualAda && is_numeric($form['price']) && (float)$form['price'] > 0;
            if (!$beliKosong && !$adaJual && ($form['margin'] === '' || !is_numeric($form['margin']))) $kurang[] = 'Margin atau Harga Jual';

            // Hitung margin: dari harga jual kalau diisi, kalau tidak pakai margin yang diketik
            $harga  = is_numeric($form['price']) ? (float)$form['price'] : 0.0;
            $margin = 0.0;
            if (!$kurang) {
                if ($beliKosong) {
                    // Tanpa harga beli: simpan harga jual sebagai dasar harga dengan margin 0%
                    $harga  = (float)$form['sell'];
                    $margin = 0.0;
                } else {
                    $margin = $adaJual
                        ? round(((float)$form['sell'] - $harga) / $harga * 100, 4)
                        : round((float)$form['margin'], 4);
                }
            }

            if ($kurang) {
                $error = 'Data belum lengkap: ' . implode(', ', $kurang) . '.';
            } elseif ($margin < 0) {
                $error = 'Harga jual tidak boleh lebih kecil dari harga beli.';
            } else {
                // Kalau kategori/distributor baru diketik tapi belum ditambah, tambahkan otomatis
                if ($newCat !== '') {
                    $catId = (string)((int)db_value("SELECT MAX(CategoryID) FROM categories") + 1);
                    db_exec("INSERT INTO categories (CategoryID, CategoryName) VALUES (?, ?)", [$catId, $newCat]);
                }
                if ($newSup !== '') {
                    $supId = (string)((int)db_value("SELECT MAX(SupplierID) FROM suppliers") + 1);
                    db_exec("INSERT INTO suppliers (SupplierID, SupplierName) VALUES (?, ?)", [$supId, $newSup]);
                }
                $form['margin'] = fmtAngka($margin);

                if ($isEdit) {
                    db_exec(
                        "UPDATE products SET ProductName=?, CategoryID=?, SupplierID=?, Unit=?, Price=?, Margin=?, beli_kosong=? WHERE ProductID=?",
                        [$form['productname'], $catId, $supId, $form['unit'], $harga, $margin, $beliKosong ? 'true' : 'false', $id]
                    );
                    $success = 'Data barang berhasil diperbarui.';
                    $form['categoryid'] = $catId;
                    $form['supplierid'] = $supId;
                } else {
                    $newId = (int)db_value("SELECT MAX(ProductID) FROM products") + 1;
                    db_exec(
                        "INSERT INTO products (ProductID, ProductName, CategoryID, SupplierID, Unit, Price, Margin, beli_kosong) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                        [$newId, $form['productname'], $catId, $supId, $form['unit'], $harga, $margin, $beliKosong ? 'true' : 'false']
                    );
                    // Setelah tambah barang, kembali ke halaman awal Data Barang
                    redirect('barang.php?status=ditambah');
                    exit;
                }
            }
        }
    } catch (PDOException $e) {
        // Pesan asli ditampilkan agar mudah dicari penyebabnya (hapus bagian getMessage() kalau sudah live)
        $error = 'Gagal menyimpan data: ' . $e->getMessage();
    }

    $form['categoryid'] = $catId;
    $form['supplierid'] = $supId;
}

// Ambil daftar kategori & distributor SETELAH proses simpan, supaya yang baru langsung muncul
$daftarKategori = db_all("SELECT * FROM categories ORDER BY CategoryName");
$daftarSupplier = db_all("SELECT * FROM suppliers ORDER BY SupplierName");

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    .form-wrapper { background: #ffffff; border-radius: 12px; padding: 22px 28px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; max-width: 1000px; margin: 0 auto; }
    .form-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
    .form-header-text h2 { font-size: 20px; font-weight: 700; color: #0f172a; margin: 0 0 2px 0; }
    .form-header-text p { color: #64748b; font-size: 13px; margin: 0; }
    .header-icon { color: #f97316; opacity: 0.9; }

    .form-grid { display: grid; gap: 14px 24px; margin-bottom: 14px; }
    .grid-1 { grid-template-columns: 1fr; }
    .grid-2 { grid-template-columns: 1fr 1fr; }
    .grid-3 { grid-template-columns: 1fr 1fr 1fr; }
    .grid-4 { grid-template-columns: 1fr 1fr 1fr 1fr; }
    .hint-harga { margin: -4px 0 14px 0; font-size: 12.5px; color: #64748b; }
    .form-group { min-width: 0; }

    .ui-label { display: flex; align-items: center; gap: 8px; font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 6px; }
    .ui-label svg { color: #334155; stroke-width: 2.2; flex-shrink: 0; }

    .ui-input, .ui-select {
        display: block; width: 100%; box-sizing: border-box;
        height: 42px !important; line-height: 20px !important;
        padding: 10px 14px !important;
        border: 1px solid #e2e8f0; border-radius: 8px;
        font-size: 14px !important; color: #0f172a !important;
        background-color: #fff !important; outline: none; transition: 0.2s;
    }
    .ui-select {
        -webkit-appearance: none; appearance: none;
        padding-right: 36px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 12px center !important;
    }
    .ui-select option { color: #0f172a; background: #fff; }
    .ui-input:focus, .ui-select:focus { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1); }
    .ui-input::placeholder { color: #94a3b8; }

    .input-addon-group { display: flex; gap: 8px; margin-top: 8px; }
    .btn-add { background: #f97316; color: white; border: none; padding: 0 14px; height: 42px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; transition: 0.2s; }
    .btn-add:hover { background: #ea580c; }

    .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; font-weight: 500; }
    .alert-error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .alert-ok { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }

    .form-footer { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding-top: 16px; border-top: 1px solid #f1f5f9; margin-top: 4px; }
    .footer-info { display: flex; align-items: center; gap: 8px; color: #64748b; font-size: 13px; background: #fff7ed; padding: 10px 14px; border-radius: 8px; border: 1px solid #ffedd5; }
    .footer-actions { display: flex; gap: 10px; }
    .btn-outline { padding: 10px 20px; color: #ef4444; border: 1px solid #ef4444; border-radius: 8px; font-weight: 600; font-size: 14px; text-decoration: none; background: white; display: flex; align-items: center; gap: 6px; transition: 0.2s; }
    .btn-outline:hover { background: #fef2f2; }
    .btn-primary { padding: 10px 20px; color: white; background: #f97316; border: none; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: 0.2s; }
    .btn-primary:hover { background: #ea580c; }

    @media (max-width: 800px) {
        .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
        .form-footer { flex-direction: column; align-items: stretch; }
        .footer-actions { justify-content: flex-end; }
    }
</style>

<div class="form-wrapper">
    <div class="form-header">
        <div class="form-header-text">
            <h2><?= e($pageTitle) ?></h2>
            <p>Silakan isi data barang dengan lengkap dan benar.</p>
        </div>
        <div class="header-icon">
            <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-ok"><?= e($success) ?></div><?php endif; ?>

    <form method="post" action="" autocomplete="off">
        <?= csrf_field() ?>
        <!-- Tombol tersembunyi: supaya tekan Enter = Simpan Data, bukan Tambah Kategori -->
        <button type="submit" name="action" value="save" tabindex="-1" aria-hidden="true" style="position:absolute; left:-9999px; width:1px; height:1px; opacity:0;"></button>

        <!-- Baris 1: Nama Barang -->
        <div class="form-grid grid-1">
            <div class="form-group">
                <label class="ui-label">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
                    Nama Barang <span style="color: #ef4444;">*</span>
                </label>
                <input type="text" name="ProductName" class="ui-input" value="<?= e($form['productname']) ?>" placeholder="Contoh: Semen 50kg" autofocus>
            </div>
        </div>

        <!-- Baris 2: Kategori | Distributor -->
        <div class="form-grid grid-2">
            <div class="form-group">
                <label class="ui-label">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                    Kategori <span style="color: #ef4444;">*</span>
                </label>
                <select name="CategoryID" class="ui-select">
                    <option value="">Pilih kategori</option>
                    <?php foreach ($daftarKategori as $kat):
                        $k = array_change_key_case($kat, CASE_LOWER); ?>
                        <option value="<?= e($k['categoryid']) ?>" <?= ((string)$k['categoryid'] === (string)$form['categoryid']) ? 'selected' : '' ?>><?= e($k['categoryname']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="input-addon-group">
                    <input type="text" name="NewCategory" class="ui-input" placeholder="Atau ketik kategori baru">
                    <button type="submit" name="action" value="add_category" class="btn-add">＋ Tambah</button>
                </div>
            </div>

            <div class="form-group">
                <label class="ui-label">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    Distributor (Supplier) <span style="color: #ef4444;">*</span>
                </label>
                <select name="SupplierID" class="ui-select">
                    <option value="">Pilih distributor</option>
                    <?php foreach ($daftarSupplier as $sup):
                        $s = array_change_key_case($sup, CASE_LOWER); ?>
                        <option value="<?= e($s['supplierid']) ?>" <?= ((string)$s['supplierid'] === (string)$form['supplierid']) ? 'selected' : '' ?>><?= e($s['suppliername']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="input-addon-group">
                    <input type="text" name="NewSupplier" class="ui-input" placeholder="Atau ketik distributor baru">
                    <button type="submit" name="action" value="add_supplier" class="btn-add">＋ Tambah</button>
                </div>
            </div>
        </div>

        <!-- Baris 3: Satuan | Harga Beli | Harga Jual | Margin -->
        <div class="form-grid grid-4">
            <div class="form-group">
                <label class="ui-label">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
                    Satuan <span style="color: #ef4444;">*</span>
                </label>
                <input type="text" name="Unit" class="ui-input" value="<?= e($form['unit']) ?>" placeholder="Contoh: sak" autocomplete="off">
            </div>

            <div class="form-group">
                <label class="ui-label">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"></circle><path d="M12 8v8"></path><path d="M8 12h8"></path></svg>
                    Harga Beli
                </label>
                <input type="number" step="any" min="0" name="Price" id="inpBeli" class="ui-input" value="<?= e($form['price']) ?>" placeholder="Harga beli">
            </div>

            <div class="form-group">
                <label class="ui-label">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"></circle><path d="M12 8v8"></path><path d="M8 12h8"></path></svg>
                    Harga Jual
                </label>
                <input type="number" step="any" min="0" name="SellPrice" id="inpJual" class="ui-input" value="<?= e($form['sell']) ?>" placeholder="Harga jual">
            </div>

            <div class="form-group">
                <label class="ui-label">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="19" y1="5" x2="5" y2="19"></line><circle cx="6.5" cy="6.5" r="2.5"></circle><circle cx="17.5" cy="17.5" r="2.5"></circle></svg>
                    Margin (%)
                </label>
                <input type="number" step="any" name="Margin" id="inpMargin" class="ui-input" value="<?= e($form['margin']) ?>" placeholder="Margin (%)">
            </div>
        </div>
        <p class="hint-harga">Isi <strong>Harga Jual</strong> maka margin terisi otomatis, atau isi <strong>Margin</strong> maka harga jual terisi otomatis.</p>

        <!-- Footer -->
        <div class="form-footer">
            <div class="footer-info">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f97316" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                Pastikan semua data sudah sesuai sebelum menyimpan.
            </div>
            <div class="footer-actions">
                <a href="barang.php" class="btn-outline">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    Batal / kembali
                </a>
                <button type="submit" name="action" value="save" class="btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    Simpan Data
                </button>
            </div>
        </div>
    </form>
</div>

<script>
// Harga Beli, Harga Jual, dan Margin saling terhubung
(function () {
    var beli = document.getElementById('inpBeli');
    var jual = document.getElementById('inpJual');
    var mar  = document.getElementById('inpMargin');
    if (!beli || !jual || !mar) { return; }

    function angka(el) { var v = parseFloat(el.value); return isNaN(v) ? null : v; }

    // margin -> harga jual
    function hitungJual() {
        var b = angka(beli), m = angka(mar);
        if (b === null || m === null) { return; }
        jual.value = Math.round(b * (1 + m / 100));
    }
    // harga jual -> margin
    function hitungMargin() {
        var b = angka(beli), j = angka(jual);
        if (b === null || b <= 0 || j === null) { return; }
        mar.value = Math.round(((j - b) / b * 100) * 100) / 100;
    }

    mar.addEventListener('input', hitungJual);
    jual.addEventListener('input', hitungMargin);
    beli.addEventListener('input', function () {
        if (angka(mar) !== null) { hitungJual(); } else { hitungMargin(); }
    });
})();
</script>

<?php require __DIR__ . '/includes/form_draft.php'; ?>
<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>