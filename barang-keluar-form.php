<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Barang Keluar';
$active = 'barang-keluar';
date_default_timezone_set('Asia/Jakarta');

// Kalau ada ?id= berarti mode ubah, kalau tidak berarti tambah baru
$frmId   = (int)($_GET['id'] ?? 0);
$frmUbah = $frmId > 0;
$frmError = '';

// Nilai awal form
$frmNota    = '';
$frmTanggal = date('Y-m-d');
$frmBarang  = 0;
$frmTujuan  = '';
$frmJumlah  = '';

if ($frmUbah) {
    // Ambil data lama untuk diisi ke form
    $frmLama = db_all("SELECT * FROM barang_keluar WHERE KeluarID = ?", [$frmId]);
    if (empty($frmLama)) {
        header('Location: barang-keluar.php');
        exit;
    }
    if (baris_dari_kasir($frmLama[0]['Tujuan'])) {
        // Dibuat oleh kasir: ubah/batalkan lewat Riwayat Penjualan, bukan manual
        header('Location: barang-keluar.php?status=kasir');
        exit;
    }
    $frmNota    = $frmLama[0]['NoNota'];
    $frmTanggal = $frmLama[0]['TanggalKeluar'];
    $frmBarang  = (int)$frmLama[0]['ProductID'];
    $frmTujuan  = $frmLama[0]['Tujuan'];
    $frmJumlah  = $frmLama[0]['Jumlah'];
} else {
    // Nomor nota otomatis: BK001, BK002, dst.
    $frmNext = (int)db_value("SELECT COALESCE(MAX(KeluarID), 0) + 1 FROM barang_keluar");
    $frmNota = 'BK' . str_pad($frmNext, 3, '0', STR_PAD_LEFT);
    // Kalau nomor sudah dipakai (misalnya dari nota lama), naikkan sampai ketemu yang kosong
    while ((int)db_value("SELECT COUNT(*) FROM barang_keluar WHERE NoNota = ?", [$frmNota]) > 0) {
        $frmNext++;
        $frmNota = 'BK' . str_pad($frmNext, 3, '0', STR_PAD_LEFT);
    }
}

// Proses saat tombol Simpan ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // No. nota tidak diambil dari form, supaya tidak bisa diubah manual
    $frmTanggal = trim($_POST['tanggal'] ?? '');
    $frmBarang  = (int)($_POST['barang'] ?? 0);
    $frmTujuan  = trim($_POST['tujuan'] ?? '');
    $frmJumlah  = trim($_POST['jumlah'] ?? '');

    // Validasi
    if ($frmNota === '') {
        $frmError = 'No. nota wajib diisi.';
    } elseif (!strtotime($frmTanggal)) {
        $frmError = 'Tanggal keluar tidak valid.';
    } elseif ($frmTanggal > date('Y-m-d')) {
        $frmError = 'Tanggal keluar tidak boleh melewati hari ini.';
    } elseif ($frmBarang <= 0 || (int)db_value("SELECT COUNT(*) FROM products WHERE ProductID = ?", [$frmBarang]) === 0) {
        $frmError = 'Pilih barang terlebih dahulu.';
    } elseif ($frmTujuan === '') {
        $frmError = 'Tujuan wajib diisi.';
    } elseif (!ctype_digit($frmJumlah) || (int)$frmJumlah < 1) {
        $frmError = 'Jumlah harus berupa angka lebih dari 0.';
    } elseif ((int)db_value("SELECT COUNT(*) FROM barang_keluar WHERE NoNota = ? AND KeluarID <> ?", [$frmNota, $frmId]) > 0) {
        $frmError = 'No. nota sudah dipakai, gunakan nomor lain.';
    } else {
        // Stok tidak boleh jadi minus. Saat mengubah, jumlah lama barang yang sama dikembalikan dulu.
        $frmTersedia = stok_sekarang($frmBarang);
        if ($frmUbah && (int)$frmLama[0]['ProductID'] === $frmBarang) {
            $frmTersedia += (int)$frmLama[0]['Jumlah'];
        }
        if ((int)$frmJumlah > $frmTersedia) {
            $frmError = 'Stok tidak cukup. Stok tersedia: ' . $frmTersedia . '.';
        }
    }

    // Kalau tidak ada error, simpan ke database
    if ($frmError === '') {
        if ($frmUbah) {
            db_exec("UPDATE barang_keluar SET NoNota = ?, TanggalKeluar = ?, ProductID = ?, Tujuan = ?, Jumlah = ? WHERE KeluarID = ?",
                [$frmNota, $frmTanggal, $frmBarang, $frmTujuan, (int)$frmJumlah, $frmId]);
        } else {
            db_exec("INSERT INTO barang_keluar (NoNota, TanggalKeluar, ProductID, Tujuan, Jumlah) VALUES (?, ?, ?, ?, ?)",
                [$frmNota, $frmTanggal, $frmBarang, $frmTujuan, (int)$frmJumlah]);
        }
        header('Location: barang-keluar.php?status=tersimpan');
        exit;
    }
}

// Data untuk pilihan dropdown
$frmDaftarBarang = db_all("SELECT ProductID, ProductName FROM products ORDER BY ProductName");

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
</style>

<div class="frm-hias frm-hias-1"></div>
<div class="frm-hias frm-hias-2"></div>
<div class="frm-hias frm-hias-3"></div>

<div class="frm-card">
    <h2><?= $frmUbah ? 'Ubah Barang Keluar' : 'Tambah Barang Keluar' ?></h2>
    <p>Isi data barang yang keluar dari toko.</p>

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
                <label>Tanggal Keluar</label>
                <input type="date" name="tanggal" class="frm-input" value="<?= e($frmTanggal) ?>" max="<?= date('Y-m-d') ?>">
            </div>
        </div>

        <?php
        // Nama barang yang sedang terpilih (untuk mode ubah / form yang gagal disimpan)
        $frmNamaBarang = '';
        foreach ($frmDaftarBarang as $b) {
            if ((int)$b['ProductID'] === (int)$frmBarang) { $frmNamaBarang = $b['ProductName']; }
        }
        $frmDataBarang = [];
        foreach ($frmDaftarBarang as $b) {
            $frmDataBarang[] = ['id' => (int)$b['ProductID'], 'nama' => $b['ProductName']];
        }
        ?>
        <style>
            .cb-wrap { position: relative; }
            .cb-list { display: none; position: absolute; left: 0; right: 0; top: 46px; max-height: 240px; overflow-y: auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,0.08); z-index: 20; }
            .cb-item { padding: 9px 12px; font-size: 14px; color: #0f172a; cursor: pointer; }
            .cb-item:hover, .cb-aktif { background: #fff7ed; }
            .cb-kosong { padding: 10px 12px; font-size: 13px; color: #64748b; }
        </style>

        <div class="frm-grup">
            <label>Nama Barang</label>
            <div class="cb-wrap">
                <input type="text" id="cbInput" class="frm-input" placeholder="Ketik untuk mencari barang..." autocomplete="off" value="<?= e($frmNamaBarang) ?>">
                <input type="hidden" name="barang" id="cbId" value="<?= (int)$frmBarang ?>">
                <div class="cb-list" id="cbList"></div>
            </div>
        </div>

        <script>
            // Daftar barang dari database
            var cbData = <?= json_encode($frmDataBarang, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
            var cbInput = document.getElementById('cbInput');
            var cbId = document.getElementById('cbId');
            var cbList = document.getElementById('cbList');
            var cbHasil = [];
            var cbPilih = -1;

            // Tampilkan barang yang cocok dengan kata yang diketik
            function cbTampil() {
                var kata = cbInput.value.toLowerCase();
                cbHasil = [];
                for (var i = 0; i < cbData.length; i++) {
                    if (cbData[i].nama.toLowerCase().indexOf(kata) !== -1) { cbHasil.push(cbData[i]); }
                }
                cbPilih = -1;
                cbList.innerHTML = '';
                if (cbHasil.length === 0) {
                    cbList.innerHTML = '<div class="cb-kosong">Barang tidak ditemukan</div>';
                } else {
                    for (var j = 0; j < cbHasil.length && j < 50; j++) {
                        var item = document.createElement('div');
                        item.className = 'cb-item';
                        item.textContent = cbHasil[j].nama;
                        item.setAttribute('data-i', j);
                        item.onmousedown = function (ev) {
                            ev.preventDefault();
                            cbAmbil(cbHasil[this.getAttribute('data-i')]);
                        };
                        cbList.appendChild(item);
                    }
                }
                cbList.style.display = 'block';
            }

            // Barang dipilih dari daftar
            function cbAmbil(barang) {
                cbInput.value = barang.nama;
                cbId.value = barang.id;
                cbList.style.display = 'none';
            }

            // Menyorot pilihan saat memakai tombol panah
            function cbSorot() {
                var semua = cbList.getElementsByClassName('cb-item');
                for (var i = 0; i < semua.length; i++) {
                    semua[i].className = (i === cbPilih) ? 'cb-item cb-aktif' : 'cb-item';
                }
                if (semua[cbPilih]) { semua[cbPilih].scrollIntoView({ block: 'nearest' }); }
            }

            cbInput.addEventListener('focus', function () { this.select(); cbTampil(); });
            cbInput.addEventListener('input', function () {
                cbId.value = 0; // mengetik berarti belum memilih
                cbTampil();
            });
            cbInput.addEventListener('keydown', function (ev) {
                if (ev.key === 'ArrowDown') { ev.preventDefault(); if (cbPilih < cbHasil.length - 1) { cbPilih++; cbSorot(); } }
                if (ev.key === 'ArrowUp') { ev.preventDefault(); if (cbPilih > 0) { cbPilih--; cbSorot(); } }
                if (ev.key === 'Enter' && cbList.style.display === 'block') {
                    ev.preventDefault();
                    if (cbPilih >= 0) { cbAmbil(cbHasil[cbPilih]); }
                    else if (cbHasil.length === 1) { cbAmbil(cbHasil[0]); }
                }
            });
            // Kalau pindah tanpa memilih dari daftar, kotak dikosongkan
            cbInput.addEventListener('blur', function () {
                cbList.style.display = 'none';
                if (parseInt(cbId.value) === 0) { cbInput.value = ''; }
            });
        </script>

        <div class="frm-grup">
            <label>Tujuan</label>
            <input type="text" name="tujuan" class="frm-input" placeholder="Contoh: Proyek Rumah" value="<?= e($frmTujuan) ?>">
        </div>

        <div class="frm-grup">
            <label>Jumlah</label>
            <input type="number" name="jumlah" min="1" class="frm-input" value="<?= e((string)$frmJumlah) ?>">
        </div>

        <div class="frm-tombol">
            <button type="submit" class="frm-simpan">Simpan</button>
            <a href="barang-keluar.php" class="frm-batal">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/form_draft.php'; ?>
<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>