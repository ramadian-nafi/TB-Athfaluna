<?php
require_once __DIR__ . '/includes/bootstrap.php';
$admin = require_login();

$id = input_str('id', 'GET');
$isEdit = $id !== '';
$pageTitle = $isEdit ? 'Ubah Distributor' : 'Tambah Distributor';
$active = 'distributor';
$error = '';

// Nama variabel diberi awalan "dst" agar tidak tertimpa oleh layout_top.php
$dstNama = ''; $dstTelp = ''; $dstAlamat = ''; $dstKota = '';

if ($isEdit) {
    $dstData = db_one("SELECT * FROM suppliers WHERE SupplierID = ?", [$id]);
    if (!$dstData) die('Distributor tidak ditemukan.');
    $dstData   = array_change_key_case($dstData, CASE_LOWER);
    $dstNama   = $dstData['suppliername'] ?? '';
    $dstTelp   = $dstData['phone'] ?? '';
    $dstAlamat = $dstData['address'] ?? '';
    $dstKota   = $dstData['city'] ?? '';
}

if (is_post()) {
    csrf_check();
    $dstNama   = trim(input_str('SupplierName'));
    $dstTelp   = trim(input_str('Phone'));
    $dstAlamat = trim(input_str('Address'));
    $dstKota   = trim(input_str('City'));

    if ($dstNama === '') {
        $error = 'Nama distributor wajib diisi.';
    } else {
        try {
            if ($isEdit) {
                db_exec("UPDATE suppliers SET SupplierName=?, Phone=?, Address=?, City=? WHERE SupplierID=?",
                    [$dstNama, $dstTelp, $dstAlamat, $dstKota, $id]);
            } else {
                $dstIdBaru = (int)db_value("SELECT MAX(SupplierID) FROM suppliers") + 1;
                db_exec("INSERT INTO suppliers (SupplierID, SupplierName, Phone, Address, City) VALUES (?, ?, ?, ?, ?)",
                    [$dstIdBaru, $dstNama, $dstTelp, $dstAlamat, $dstKota]);
            }
            redirect('distributor.php');
        } catch (PDOException $e) {
            $error = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}
require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    .dsf-wrapper { background: #fff; border-radius: 12px; padding: 22px 28px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; max-width: 1000px; margin: 0 auto; }
    .dsf-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
    .dsf-header h2 { font-size: 20px; font-weight: 700; color: #0f172a; margin: 0 0 2px 0; }
    .dsf-header p { color: #64748b; font-size: 13px; margin: 0; }
    .dsf-grid { display: grid; gap: 14px 24px; margin-bottom: 14px; }
    .dsf-1 { grid-template-columns: 1fr; }
    .dsf-2 { grid-template-columns: 1fr 1fr; }
    .dsf-label { display: block; font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 6px; }
    .dsf-input { display: block; width: 100%; box-sizing: border-box; height: 42px !important; line-height: 20px !important; padding: 10px 14px !important; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px !important; color: #0f172a !important; background: #fff !important; outline: none; }
    .dsf-input:focus { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,0.1); }
    .dsf-input::placeholder { color: #94a3b8; }
    .dsf-alert { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; font-weight: 500; }
    .dsf-footer { display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid #f1f5f9; margin-top: 4px; }
    .dsf-batal { padding: 10px 20px; color: #ef4444; border: 1px solid #ef4444; border-radius: 8px; font-weight: 600; font-size: 14px; text-decoration: none; background: #fff; }
    .dsf-batal:hover { background: #fef2f2; }
    .dsf-simpan { padding: 10px 20px; color: #fff; background: #f97316; border: none; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; }
    .dsf-simpan:hover { background: #ea580c; }
    @media (max-width: 800px) { .dsf-2 { grid-template-columns: 1fr; } }
</style>

<div class="dsf-wrapper">
    <div class="dsf-header">
        <div>
            <h2><?= e($pageTitle) ?></h2>
            <p>Silakan isi data distributor dengan lengkap dan benar.</p>
        </div>
    </div>

    <?php if ($error): ?><div class="dsf-alert"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="" autocomplete="off">
        <?= csrf_field() ?>
        <div class="dsf-grid dsf-1">
            <div>
                <label class="dsf-label">Nama Distributor <span style="color:#ef4444;">*</span></label>
                <input type="text" name="SupplierName" class="dsf-input" value="<?= e($dstNama) ?>" placeholder="Contoh: PT. Indocement" autofocus>
            </div>
        </div>

        <div class="dsf-grid dsf-2">
            <div>
                <label class="dsf-label">Telepon / Kontak</label>
                <input type="text" name="Phone" class="dsf-input" value="<?= e($dstTelp) ?>" placeholder="Contoh: 0821-1111-2222">
            </div>
            <div>
                <label class="dsf-label">Kota</label>
                <input type="text" name="City" class="dsf-input" value="<?= e($dstKota) ?>" placeholder="Contoh: Solo">
            </div>
        </div>

        <div class="dsf-grid dsf-1">
            <div>
                <label class="dsf-label">Alamat</label>
                <input type="text" name="Address" class="dsf-input" value="<?= e($dstAlamat) ?>" placeholder="Contoh: Jl. Raya Solo No. 10">
            </div>
        </div>

        <div class="dsf-footer">
            <a href="distributor.php" class="dsf-batal">Batal / Kembali</a>
            <button type="submit" class="dsf-simpan">Simpan Data</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
