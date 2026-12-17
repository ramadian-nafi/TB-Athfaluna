<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
date_default_timezone_set('Asia/Jakarta');

// ---- Pilihan dari tombol Cetak di halaman Data Barang ----
$ctkMode = input_str('mode', 'GET') === 'nama' ? 'nama' : 'kategori';
$ctkKat  = input_str('kategori', 'GET');
$ctkNama = input_str('q', 'GET');

function ctkTanggal($tgl) {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

$ctkWhere  = '';
$ctkParams = [];
$ctkJudul  = 'Daftar Semua Barang';

if ($ctkMode === 'nama') {
    if ($ctkNama === '') {
        redirect('barang.php');
        exit;
    }
    $ctkWhere    = 'WHERE p.ProductName ILIKE ?';
    $ctkParams[] = '%' . addcslashes($ctkNama, '\\%_') . '%';
    $ctkJudul    = 'Daftar Barang "' . $ctkNama . '"';
} elseif ($ctkKat !== '') {
    $ctkNamaKat = ctype_digit($ctkKat) ? db_value("SELECT CategoryName FROM categories WHERE CategoryID = ?", [(int)$ctkKat]) : null;
    if ($ctkNamaKat === null) {
        redirect('barang.php');
        exit;
    }
    $ctkWhere    = 'WHERE p.CategoryID = ?';
    $ctkParams[] = (int)$ctkKat;
    $ctkJudul    = 'Daftar Barang Kategori ' . $ctkNamaKat;
}

$ctkData = db_all("SELECT p.ProductID, p.ProductName, p.Price, p.Margin
                   FROM products p
                   $ctkWhere
                   ORDER BY p.ProductName", $ctkParams);

$ctkBaris = [];
$ctkNo = 1;
foreach ($ctkData as $d) {
    $beli   = (float)$d['Price'];
    $margin = (float)$d['Margin'];
    $jual   = $beli + ($beli * ($margin / 100));
    $ctkBaris[] = [
        $ctkNo++,
        'BRG' . str_pad((string)$d['ProductID'], 3, '0', STR_PAD_LEFT),
        $d['ProductName'],
        'Rp ' . number_format($jual, 0, ',', '.'),
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($ctkJudul) ?> - Toko Bangunan Athfaluna</title>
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
        .kanan { text-align: right; }
        .kosong { text-align: center; color: #64748b; padding: 22px; }
        .lap-catatan { font-size: 12.5px; margin-top: 12px; color: #334155; }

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
    <a href="barang.php" class="lap-kembali">&larr; Kembali</a>
    <button type="button" class="lap-cetak" onclick="window.print()"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;margin-right:6px;"><path d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a2 2 0 012-2h14a2 2 0 012 2v6a1 1 0 01-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>Cetak PDF</button>
</div>

<div class="lap-kertas">
    <div class="lap-kop">
        <h1>Toko Bangunan Athfaluna</h1>
        <p>Sistem Informasi Pengelolaan Stok Barang</p>
    </div>

    <div class="lap-judul">
        <h2><?= e($ctkJudul) ?></h2>
        <p>Per <?= e(ctkTanggal(date('Y-m-d'))) ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="tengah" style="width:50px;">No</th>
                <th style="width:120px;">Kode Barang</th>
                <th>Nama Barang</th>
                <th class="kanan" style="width:160px;">Harga Jual</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($ctkBaris)): ?>
                <tr><td colspan="4" class="kosong">Tidak ada barang yang sesuai.</td></tr>
            <?php else: ?>
                <?php foreach ($ctkBaris as $b): ?>
                    <tr>
                        <td class="tengah"><?= (int)$b[0] ?></td>
                        <td><?= e($b[1]) ?></td>
                        <td><?= e($b[2]) ?></td>
                        <td class="kanan"><?= e($b[3]) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="lap-catatan">Total jenis barang: <?= count($ctkBaris) ?></div>
</div>

</body>
</html>