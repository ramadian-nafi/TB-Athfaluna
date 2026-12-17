<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Barang Masuk';
$active = 'barang-masuk';
date_default_timezone_set('Asia/Jakarta');

// Kalau ada ?id= berarti mode ubah, kalau tidak berarti tambah baru
$frmId   = (int)($_GET['id'] ?? 0);
$frmUbah = $frmId > 0;
$frmError = '';

// Nilai awal form
$frmNota    = '';
$frmTanggal = date('Y-m-d');
$frmBarang  = 0;
$frmDist    = 0;
$frmJumlah  = '';

if ($frmUbah) {
    // Ambil data lama untuk diisi ke form
    $frmLama = db_all("SELECT * FROM barang_masuk WHERE MasukID = ?", [$frmId]);
    if (empty($frmLama)) {
        header('Location: barang-masuk.php');
        exit;
    }
    $frmNota    = $frmLama[0]['NoNota'];
    $frmTanggal = $frmLama[0]['TanggalMasuk'];
    $frmBarang  = (int)$frmLama[0]['ProductID'];
    $frmDist    = (int)$frmLama[0]['SupplierID'];
    $frmJumlah  = $frmLama[0]['Jumlah'];
} else {
    // Nomor nota otomatis: BM001, BM002, dst.
    $frmNext = (int)db_value("SELECT COALESCE(MAX(MasukID), 0) + 1 FROM barang_masuk");
    $frmNota = 'BM' . str_pad($frmNext, 3, '0', STR_PAD_LEFT);
    // Kalau nomor sudah dipakai (misalnya dari nota lama), naikkan sampai ketemu yang kosong
    while ((int)db_value("SELECT COUNT(*) FROM barang_masuk WHERE NoNota = ?", [$frmNota]) > 0) {
        $frmNext++;
        $frmNota = 'BM' . str_pad($frmNext, 3, '0', STR_PAD_LEFT);
    }
}

// Proses saat tombol Simpan ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // No. nota tidak diambil dari form, supaya tidak bisa diubah manual
    $frmTanggal = trim($_POST['tanggal'] ?? '');
    $frmBarang  = (int)($_POST['barang'] ?? 0);
    $frmDist    = (int)($_POST['distributor'] ?? 0);
    $frmJumlah  = trim($_POST['jumlah'] ?? '');

    // Validasi
    if ($frmNota === '') {
        $frmError = 'No. nota wajib diisi.';
    } elseif (!strtotime($frmTanggal)) {
        $frmError = 'Tanggal masuk tidak valid.';
    } elseif ($frmTanggal > date('Y-m-d')) {
        $frmError = 'Tanggal masuk tidak boleh melewati hari ini.';
    } elseif ($frmBarang <= 0 || (int)db_value("SELECT COUNT(*) FROM products WHERE ProductID = ?", [$frmBarang]) === 0) {
        $frmError = 'Pilih barang terlebih dahulu.';
    } elseif ($frmDist <= 0 || (int)db_value("SELECT COUNT(*) FROM suppliers WHERE SupplierID = ?", [$frmDist]) === 0) {
        $frmError = 'Pilih distributor terlebih dahulu.';
    } elseif (!ctype_digit($frmJumlah) || (int)$frmJumlah < 1) {
        $frmError = 'Jumlah harus berupa angka lebih dari 0.';
    } elseif ((int)db_value("SELECT COUNT(*) FROM barang_masuk WHERE NoNota = ? AND MasukID <> ?", [$frmNota, $frmId]) > 0) {
        $frmError = 'No. nota sudah dipakai, gunakan nomor lain.';
    } elseif ($frmUbah) {
        // Stok tidak boleh jadi minus setelah data masuk diubah
        $frmLamaBarang  = (int)$frmLama[0]['ProductID'];
        $frmLamaJumlah  = (int)$frmLama[0]['Jumlah'];
        if ($frmLamaBarang === $frmBarang) {
            $frmSisa = stok_sekarang($frmBarang) - $frmLamaJumlah + (int)$frmJumlah;
            if ($frmSisa < 0) {
                $frmError = 'Jumlah tidak bisa dikurangi segitu: stok barang akan menjadi minus (sebagian sudah terjual/keluar).';
            }
        } elseif (stok_sekarang($frmLamaBarang) - $frmLamaJumlah < 0) {
            $frmError = 'Barang tidak bisa diganti: stok barang yang lama akan menjadi minus (sebagian sudah terjual/keluar).';
        }
    }

    // Kalau tidak ada error, simpan ke database
    if ($frmError === '') {
        if ($frmUbah) {
            db_exec("UPDATE barang_masuk SET NoNota = ?, TanggalMasuk = ?, ProductID = ?, SupplierID = ?, Jumlah = ? WHERE MasukID = ?",
                [$frmNota, $frmTanggal, $frmBarang, $frmDist, (int)$frmJumlah, $frmId]);
        } else {
            db_exec("INSERT INTO barang_masuk (NoNota, TanggalMasuk, ProductID, SupplierID, Jumlah) VALUES (?, ?, ?, ?, ?)",
                [$frmNota, $frmTanggal, $frmBarang, $frmDist, (int)$frmJumlah]);
        }
        header('Location: barang-masuk.php?status=tersimpan');
        exit;
    }
}

// Data untuk kotak pencarian barang dan distributor
$frmDaftarBarang = db_all("SELECT ProductID, ProductName FROM products ORDER BY ProductName");
$frmDaftarDist   = db_all("SELECT SupplierID, SupplierName FROM suppliers ORDER BY SupplierName");

$frmNamaBarang = '';
$frmDataBarang = [];
foreach ($frmDaftarBarang as $b) {
    $frmDataBarang[] = ['id' => (int)$b['ProductID'], 'nama' => $b['ProductName']];
    if ((int)$b['ProductID'] === (int)$frmBarang) { $frmNamaBarang = $b['ProductName']; }
}

$frmNamaDist = '';
$frmDataDist = [];
foreach ($frmDaftarDist as $d) {
    $frmDataDist[] = ['id' => (int)$d['SupplierID'], 'nama' => $d['SupplierName']];
    if ((int)$d['SupplierID'] === (int)$frmDist) { $frmNamaDist = $d['SupplierName']; }
}

// Opsi supaya aman dimasukkan ke dalam <script>
$frmJsonOpsi = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    /* Latar krem dan hiasan, sama seperti dashboard */
    .content { position: relative; background: #fff7ec; }
    .frm-hias { position: absolute; pointer-events: none; z-index: 0; }
    .frm-hias-1 { top: 0; right: 0; width: 200px; height: 200px; background: radial-gradient(circle at 100% 0, #fdba74 0, #fdba74 38%, transparent 39%); opacity: .55; }
    .frm-hias-2 { right: 0; bottom: 0; width: 240px; height: 150px; background: radial-gradient(circle at 100% 100%, #f97316 0, #f97316 40%, transparent 41%); opacity: .85; }
    .frm-hias-3 { top: 20px; right: 34%; width: 110px; height: 80px; background-image: radial-gradient(#f97316 2.5px, transparent 3px); background-size: 18px 18px; opacity: .55; }
    .frm-card { position: relative; z-index: 1; background: #fff; padding: 24px 28px; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); max-width: 720px; }
    .frm-card h2 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; }
    .frm-card p { font-size: 13px; color: #64748b; margin: 0 0 20px 0; }
    .frm-baris { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .frm-grup { margin-bottom: 16px; }
    .frm-grup label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; }
    .frm-input { width: 100%; height: 42px; box-sizing: border-box; padding: 0 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; color: #0f172a; background: #fff; }
    .frm-input:focus { outline: none; border-color: #f97316; }
    .frm-tombol { display: flex; gap: 10px; margin-top: 8px; }
    .frm-simpan { height: 42px; padding: 0 24px; background: #f97316; color: #fff; border: none; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; }
    .frm-simpan:hover { background: #ea580c; }
    .frm-batal { height: 42px; padding: 0 22px; background: #e2e8f0; color: #475569; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: flex; align-items: center; }
    .frm-error { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

    /* Kotak pencarian (barang & distributor) */
    .cb-wrap { position: relative; }
    .cb-list { display: none; position: absolute; left: 0; right: 0; top: 46px; max-height: 240px; overflow-y: auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,0.08); z-index: 20; }
    .cb-item { padding: 9px 12px; font-size: 14px; color: #0f172a; cursor: pointer; }
    .cb-item:hover, .cb-aktif { background: #fff7ed; }
    .cb-kosong { padding: 10px 12px; font-size: 13px; color: #64748b; }
</style>

<div class="frm-hias frm-hias-1"></div>
<div class="frm-hias frm-hias-2"></div>
<div class="frm-hias frm-hias-3"></div>

<div class="frm-card">
    <h2><?= $frmUbah ? 'Ubah Barang Masuk' : 'Tambah Barang Masuk' ?></h2>
    <p>Isi data barang yang masuk ke toko.</p>

    <?php if ($frmError !== ''): ?>
        <div class="frm-error"><?= e($frmError) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <div class="frm-baris">
            <div class="frm-grup">
                <label>No. Nota (otomatis)</label>
                <input type="text" class="frm-input" value="<?= e($frmNota) ?>" readonly style="background: #f1f5f9; color: #64748b;">
            </div>
            <div class="frm-grup">
                <label>Tanggal Masuk</label>
                <input type="date" name="tanggal" class="frm-input" value="<?= e($frmTanggal) ?>" max="<?= date('Y-m-d') ?>">
            </div>
        </div>

        <div class="frm-grup">
            <label>Nama Barang</label>
            <div class="cb-wrap">
                <input type="text" id="cbBarang" class="frm-input" placeholder="Ketik untuk mencari barang..." autocomplete="off" value="<?= e($frmNamaBarang) ?>">
                <input type="hidden" name="barang" id="cbBarangId" value="<?= (int)$frmBarang ?>">
                <div class="cb-list" id="cbBarangList"></div>
            </div>
        </div>

        <div class="frm-grup">
            <label>Distributor</label>
            <div class="cb-wrap">
                <input type="text" id="cbDist" class="frm-input" placeholder="Ketik untuk mencari distributor..." autocomplete="off" value="<?= e($frmNamaDist) ?>">
                <input type="hidden" name="distributor" id="cbDistId" value="<?= (int)$frmDist ?>">
                <div class="cb-list" id="cbDistList"></div>
            </div>
        </div>

        <div class="frm-grup">
            <label>Jumlah</label>
            <input type="number" name="jumlah" min="1" class="frm-input" value="<?= e((string)$frmJumlah) ?>">
        </div>

        <div class="frm-tombol">
            <button type="submit" class="frm-simpan">Simpan</button>
            <a href="barang-masuk.php" class="frm-batal">Batal</a>
        </div>
    </form>
</div>

<script>
    // Satu fungsi untuk kotak pencarian, dipakai untuk barang dan distributor.
    // Pengguna harus memilih dari daftar, tidak bisa mengetik manual.
    function buatPencarian(idInput, idHidden, idList, data) {
        var input = document.getElementById(idInput);
        var hidden = document.getElementById(idHidden);
        var list = document.getElementById(idList);
        var hasil = [];
        var pilih = -1;

        // Tampilkan data yang cocok dengan kata yang diketik
        function tampil() {
            var kata = input.value.toLowerCase();
            hasil = [];
            for (var i = 0; i < data.length; i++) {
                if (data[i].nama.toLowerCase().indexOf(kata) !== -1) { hasil.push(data[i]); }
            }
            pilih = -1;
            list.innerHTML = '';
            if (hasil.length === 0) {
                list.innerHTML = '<div class="cb-kosong">Data tidak ditemukan</div>';
            } else {
                for (var j = 0; j < hasil.length && j < 50; j++) {
                    var item = document.createElement('div');
                    item.className = 'cb-item';
                    item.textContent = hasil[j].nama;
                    item.setAttribute('data-i', j);
                    item.onmousedown = function (ev) {
                        ev.preventDefault();
                        ambil(hasil[this.getAttribute('data-i')]);
                    };
                    list.appendChild(item);
                }
            }
            list.style.display = 'block';
        }

        // Data dipilih dari daftar
        function ambil(item) {
            input.value = item.nama;
            hidden.value = item.id;
            list.style.display = 'none';
        }

        // Menyorot pilihan saat memakai tombol panah
        function sorot() {
            var semua = list.getElementsByClassName('cb-item');
            for (var i = 0; i < semua.length; i++) {
                semua[i].className = (i === pilih) ? 'cb-item cb-aktif' : 'cb-item';
            }
            if (semua[pilih]) { semua[pilih].scrollIntoView({ block: 'nearest' }); }
        }

        input.addEventListener('focus', function () { this.select(); tampil(); });
        input.addEventListener('input', function () {
            hidden.value = 0; // mengetik berarti belum memilih
            tampil();
        });
        input.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowDown') { ev.preventDefault(); if (pilih < hasil.length - 1) { pilih++; sorot(); } }
            if (ev.key === 'ArrowUp') { ev.preventDefault(); if (pilih > 0) { pilih--; sorot(); } }
            if (ev.key === 'Enter' && list.style.display === 'block') {
                ev.preventDefault();
                if (pilih >= 0) { ambil(hasil[pilih]); }
                else if (hasil.length === 1) { ambil(hasil[0]); }
            }
        });
        // Kalau pindah tanpa memilih dari daftar, kotak dikosongkan
        input.addEventListener('blur', function () {
            list.style.display = 'none';
            if (parseInt(hidden.value) === 0) { input.value = ''; }
        });
    }

    buatPencarian('cbBarang', 'cbBarangId', 'cbBarangList', <?= json_encode($frmDataBarang, $frmJsonOpsi) ?>);
    buatPencarian('cbDist', 'cbDistId', 'cbDistList', <?= json_encode($frmDataDist, $frmJsonOpsi) ?>);
</script>

<?php require __DIR__ . '/includes/form_draft.php'; ?>
<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>