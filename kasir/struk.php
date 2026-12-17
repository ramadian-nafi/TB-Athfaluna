<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$kasir = require_kasir();
$appName = 'Toko Bangunan Athfaluna';

$id = (int)input_str('id', 'GET');
$jual = $id > 0 ? db_one('SELECT * FROM penjualan WHERE penjualanid = ?', [$id]) : null;
// Kasir hanya boleh melihat struknya sendiri; admin boleh semua
if (!$jual || ($kasir['role'] === 'kasir' && (int)$jual['kasir_id'] !== (int)$kasir['id'])) {
    http_response_code(404);
    echo 'Nota tidak ditemukan.';
    exit;
}
$items = db_all('SELECT * FROM penjualan_item WHERE penjualanid = ? ORDER BY itemid', [$id]);
$rp = fn($n) => 'Rp ' . number_format((float)$n, 0, ',', '.');
$auto = input_str('print', 'GET') === '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Struk <?= e($jual['NoNota']) ?></title>
<style>
    * { box-sizing: border-box; }
    body { font-family: 'Courier New', monospace; background: #eee; margin: 0; padding: 20px; color: #000; }
    .aksi { max-width: 320px; margin: 0 auto 12px; display: flex; gap: 8px; }
    .aksi a, .aksi button { flex: 1; text-align: center; padding: 10px; border-radius: 8px; border: none; font-family: Arial, sans-serif; font-weight: 700; font-size: 14px; cursor: pointer; text-decoration: none; }
    .aksi button { background: #f97316; color: #fff; } .aksi a { background: #1a2542; color: #fff; }
    .struk { width: 320px; margin: 0 auto; background: #fff; padding: 18px 16px; font-size: 13px; line-height: 1.4; }
    .tengah { text-align: center; } .judul { font-size: 16px; font-weight: 700; }
    hr { border: none; border-top: 1px dashed #000; margin: 8px 0; }
    .item .nm { font-weight: 700; } .item .rn { display: flex; justify-content: space-between; }
    .baris { display: flex; justify-content: space-between; } .besar { font-weight: 700; font-size: 15px; }
    @page { size: 80mm auto; margin: 4mm; }
    @media print { body { background: #fff; padding: 0; } .aksi { display: none; } .struk { width: 100%; padding: 0; } }
</style>
</head>
<body>
<div class="aksi">
    <a href="index.php">Kembali ke Kasir</a>
    <button type="button" onclick="window.print()">Cetak</button>
</div>
<div class="struk">
    <div class="tengah judul"><?= e(mb_strtoupper($appName)) ?></div>
    <div class="tengah">Struk Penjualan</div>
    <hr>
    <div class="baris"><span>No</span><span><?= e($jual['NoNota']) ?></span></div>
    <div class="baris"><span>Tanggal</span><span><?= e(date('d-m-Y H:i', strtotime($jual['waktu']))) ?></span></div>
    <div class="baris"><span>Kasir</span><span><?= e($jual['kasir_nama']) ?></span></div>
    <hr>
    <?php foreach ($items as $it): ?>
        <div class="item">
            <div class="nm"><?= e($it['nama']) ?></div>
            <div class="rn"><span><?= (int)$it['Jumlah'] ?> <?= e($it['satuan']) ?> x <?= e(number_format((float)$it['harga'], 0, ',', '.')) ?></span><span><?= e(number_format((float)$it['subtotal'], 0, ',', '.')) ?></span></div>
        </div>
    <?php endforeach; ?>
    <hr>
    <div class="baris besar"><span>TOTAL</span><span><?= e($rp($jual['total'])) ?></span></div>
    <div class="baris"><span>Tunai</span><span><?= e($rp($jual['bayar'])) ?></span></div>
    <div class="baris"><span>Kembali</span><span><?= e($rp($jual['kembalian'])) ?></span></div>
    <hr>
    <div class="tengah">Terima kasih atas kunjungan Anda</div>
</div>
<?php if ($auto): ?><script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script><?php endif; ?>
</body>
</html>
