<?php
require_once __DIR__ . '/includes/bootstrap.php';
$admin = require_login();
date_default_timezone_set('Asia/Jakarta');

// ---- Ambil pilihan dari halaman Cetak Laporan ----
$lapJenis = input_str('jenis', 'GET');
if (!in_array($lapJenis, ['stok', 'masuk', 'keluar', 'distributor'], true)) {
    $lapJenis = 'stok';
}

$lapAwal  = input_str('awal', 'GET');
$lapAkhir = input_str('akhir', 'GET');
if (!strtotime($lapAwal))  { $lapAwal  = date('Y-m-01'); }
if (!strtotime($lapAkhir)) { $lapAkhir = date('Y-m-d'); }
$lapAwal  = date('Y-m-d', strtotime($lapAwal));
$lapAkhir = date('Y-m-d', strtotime($lapAkhir));
if ($lapAwal > $lapAkhir) {
    $tukar = $lapAwal; $lapAwal = $lapAkhir; $lapAkhir = $tukar;
}

// Tanggal dalam bahasa Indonesia, contoh: 31 Oktober 2026
function lapTanggal($tgl) {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// Nama admin untuk tanda tangan
$lapAdmin = 'Administrator';
if (is_array($admin)) {
    $a = array_change_key_case($admin, CASE_LOWER);
    $lapAdmin = $a['name'] ?? $a['nama'] ?? $a['fullname'] ?? $a['full_name'] ?? $a['username'] ?? 'Administrator';
}

// ---- Siapkan judul, kolom, dan baris sesuai jenis laporan ----
$lapKolom = [];   // tiap kolom: [judul, rata] (rata: kiri / tengah)
$lapBaris = [];   // tiap baris: array nilai sesuai urutan kolom
$lapJudul = '';
$lapPeriode = '';
$lapCatatan = '';

if ($lapJenis === 'masuk') {
    $lapJudul   = 'Laporan Barang Masuk';
    $lapPeriode = 'Periode ' . lapTanggal($lapAwal) . ' - ' . lapTanggal($lapAkhir);
    $lapKolom = [['No', 'tengah'], ['No. Nota', 'kiri'], ['Tanggal Masuk', 'kiri'], ['Nama Barang', 'kiri'], ['Distributor', 'kiri'], ['Jumlah', 'tengah'], ['Satuan', 'kiri']];

    $data = db_all("SELECT m.NoNota, m.TanggalMasuk, p.ProductName, s.SupplierName, m.Jumlah, p.Unit
                    FROM barang_masuk m
                    JOIN products p ON p.ProductID = m.ProductID
                    JOIN suppliers s ON s.SupplierID = m.SupplierID
                    WHERE m.TanggalMasuk BETWEEN ? AND ?
                    ORDER BY m.TanggalMasuk, m.MasukID", [$lapAwal, $lapAkhir]);
    $no = 1;
    foreach ($data as $d) {
        $lapBaris[] = [$no++, $d['NoNota'], date('d-m-Y', strtotime($d['TanggalMasuk'])), $d['ProductName'], $d['SupplierName'], $d['Jumlah'], $d['Unit']];
    }
    $lapCatatan = 'Total transaksi: ' . count($lapBaris);

} elseif ($lapJenis === 'keluar') {
    $lapJudul   = 'Laporan Barang Keluar';
    $lapPeriode = 'Periode ' . lapTanggal($lapAwal) . ' - ' . lapTanggal($lapAkhir);
    $lapKolom = [['No', 'tengah'], ['No. Nota', 'kiri'], ['Tanggal Keluar', 'kiri'], ['Nama Barang', 'kiri'], ['Tujuan', 'kiri'], ['Jumlah', 'tengah'], ['Satuan', 'kiri']];

    $data = db_all("SELECT k.NoNota, k.TanggalKeluar, p.ProductName, k.Tujuan, k.Jumlah, p.Unit
                    FROM barang_keluar k
                    JOIN products p ON p.ProductID = k.ProductID
                    WHERE k.TanggalKeluar BETWEEN ? AND ?
                    ORDER BY k.TanggalKeluar, k.KeluarID", [$lapAwal, $lapAkhir]);
    $no = 1;
    foreach ($data as $d) {
        $lapBaris[] = [$no++, $d['NoNota'], date('d-m-Y', strtotime($d['TanggalKeluar'])), $d['ProductName'], $d['Tujuan'], $d['Jumlah'], $d['Unit']];
    }
    $lapCatatan = 'Total transaksi: ' . count($lapBaris);

} elseif ($lapJenis === 'distributor') {
    $lapJudul   = 'Laporan Distributor';
    $lapPeriode = 'Data per ' . lapTanggal(date('Y-m-d'));
    $lapKolom = [['No', 'tengah'], ['Nama Distributor', 'kiri'], ['Kontak', 'kiri'], ['Alamat', 'kiri'], ['Kota', 'kiri']];

    $data = db_all("SELECT SupplierName, Phone, Address, City FROM suppliers ORDER BY SupplierName");
    $no = 1;
    foreach ($data as $d) {
        $lapBaris[] = [$no++, $d['SupplierName'], $d['Phone'] ?: '-', $d['Address'] ?: '-', $d['City'] ?: '-'];
    }
    $lapCatatan = 'Total distributor: ' . count($lapBaris);

} else {
    // Laporan stok barang (memakai view stok_barang)
    $lapJudul   = 'Laporan Stok Barang';
    $lapPeriode = 'Per ' . lapTanggal(date('Y-m-d'));
    $lapKolom = [['No', 'tengah'], ['Kode Barang', 'kiri'], ['Nama Barang', 'kiri'], ['Kategori', 'kiri'], ['Satuan', 'kiri'], ['Masuk', 'tengah'], ['Keluar', 'tengah'], ['Stok', 'tengah']];

    $data = db_all("SELECT p.ProductID, p.ProductName, c.CategoryName, p.Unit,
                           COALESCE(sb.TotalMasuk, 0) AS masuk, COALESCE(sb.TotalKeluar, 0) AS keluar, COALESCE(sb.Stok, 0) AS stok
                    FROM products p
                    LEFT JOIN categories c ON c.CategoryID = p.CategoryID
                    LEFT JOIN stok_barang sb ON sb.ProductID = p.ProductID
                    ORDER BY p.ProductName");
    $no = 1;
    foreach ($data as $d) {
        $lapBaris[] = [$no++, 'BRG' . str_pad((string)$d['ProductID'], 3, '0', STR_PAD_LEFT), $d['ProductName'], $d['CategoryName'] ?: '-', $d['Unit'], $d['masuk'], $d['keluar'], $d['stok']];
    }
    $lapCatatan = 'Total jenis barang: ' . count($lapBaris);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($lapJudul) ?> - Toko Bangunan Athfaluna</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; background: #fff7ec; margin: 0; padding: 24px; }
        .lap-aksi { max-width: 900px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; }
        .lap-kembali { color: #475569; text-decoration: none; font-size: 14px; font-weight: 600; }
        .lap-kembali:hover { color: #f97316; }
        .lap-cetak { background: #f97316; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; }
        .lap-cetak:hover { background: #ea580c; }

        .lap-kertas { max-width: 900px; margin: 0 auto; background: #fff; padding: 36px 40px; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
        .lap-kop { text-align: center; border-bottom: 3px double #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
        .lap-kop h1 { font-size: 20px; margin: 0 0 2px 0; }
        .lap-kop p { font-size: 12px; color: #475569; margin: 0; }
        .lap-judul { text-align: center; margin-bottom: 18px; }
        .lap-judul h2 { font-size: 17px; margin: 0 0 4px 0; }
        .lap-judul p { font-size: 13px; color: #475569; margin: 0; }

        table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        th { background: #f1f5f9; border: 1px solid #94a3b8; padding: 8px 8px; text-align: left; }
        td { border: 1px solid #cbd5e1; padding: 7px 8px; }
        .tengah { text-align: center; }
        .kosong { text-align: center; color: #64748b; padding: 22px; }

        .lap-catatan { font-size: 12.5px; margin-top: 12px; color: #334155; }
        .lap-ttd { margin-top: 36px; margin-left: auto; width: 220px; text-align: center; font-size: 13px; }
        .lap-ttd .nama { margin-top: 64px; font-weight: 700; border-top: 1px solid #0f172a; padding-top: 4px; }

        @page { size: A4; margin: 14mm; }
        @media print {
            body { background: #fff; padding: 0; }
            .lap-aksi { display: none; }
            .lap-kertas { box-shadow: none; border-radius: 0; padding: 0; max-width: none; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>

<div class="lap-aksi">
    <a href="laporan.php" class="lap-kembali">&larr; Kembali</a>
    <button type="button" class="lap-cetak" onclick="window.print()"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;margin-right:6px;"><path d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a2 2 0 012-2h14a2 2 0 012 2v6a1 1 0 01-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>Cetak PDF</button>
</div>

<div class="lap-kertas">
    <div class="lap-kop">
        <h1>Toko Bangunan Athfaluna</h1>
        <p>Sistem Informasi Pengelolaan Stok Barang</p>
    </div>

    <div class="lap-judul">
        <h2><?= e($lapJudul) ?></h2>
        <p><?= e($lapPeriode) ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach ($lapKolom as $kol): ?>
                    <th class="<?= $kol[1] === 'tengah' ? 'tengah' : '' ?>"><?= e($kol[0]) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($lapBaris)): ?>
                <tr><td colspan="<?= count($lapKolom) ?>" class="kosong">Tidak ada data pada periode ini.</td></tr>
            <?php else: ?>
                <?php foreach ($lapBaris as $baris): ?>
                    <tr>
                        <?php foreach ($baris as $i => $isi): ?>
                            <td class="<?= $lapKolom[$i][1] === 'tengah' ? 'tengah' : '' ?>"><?= e((string)$isi) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="lap-catatan"><?= e($lapCatatan) ?></div>

    <div class="lap-ttd">
        <div>Solo, <?= e(lapTanggal(date('Y-m-d'))) ?></div>
        <div class="nama"><?= e($lapAdmin) ?></div>
    </div>
</div>

</body>
</html>