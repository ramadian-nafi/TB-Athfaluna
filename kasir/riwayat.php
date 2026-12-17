<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$kasir = require_kasir();
$appName = 'Toko Bangunan Athfaluna';
$kAdmin = ($kasir['role'] === 'admin');

$tgl = input_str('tanggal', 'GET');
if (!$tgl || !strtotime($tgl)) { $tgl = date('Y-m-d'); }
$tgl = date('Y-m-d', strtotime($tgl));

// Kasir hanya melihat penjualannya sendiri; admin melihat semua
$kondisi = 'WHERE DATE(p.waktu) = ?';
$param = [$tgl];
if (!$kAdmin) { $kondisi .= ' AND p.kasir_id = ?'; $param[] = (int)$kasir['id']; }

$data = db_all("SELECT p.penjualanid, p.nonota, p.waktu, p.kasir_nama, p.total,
                       (SELECT COALESCE(SUM(i.jumlah), 0) FROM penjualan_item i WHERE i.penjualanid = p.penjualanid) AS jml_item
                FROM penjualan p $kondisi ORDER BY p.waktu DESC, p.penjualanid DESC", $param);
$omzet = 0.0; foreach ($data as $d) { $omzet += (float)$d['total']; }
$rp = fn($n) => 'Rp ' . number_format((float)$n, 0, ',', '.');
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$t = strtotime($tgl);
$tglIndo = date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Riwayat Penjualan · <?= e($appName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
    body { background: #fff7ec; color: #0f172a; }
    .atas { background: #1a2542; color: #fff; padding: 10px 20px; display: flex; align-items: center; gap: 14px; }
    .atas h1 { font-size: 17px; font-weight: 700; } .atas h1 span { color: #f97316; }
    .atas .kanan { margin-left: auto; display: flex; gap: 8px; }
    .atas .kanan a { color: #fff; text-decoration: none; padding: 7px 12px; border-radius: 8px; background: rgba(255,255,255,.1); font-size: 13px; font-weight: 500; }
    .wrap { max-width: 1000px; margin: 22px auto; padding: 0 16px; }
    .kartu { background: #fff; border-radius: 14px; padding: 20px 22px; box-shadow: 0 4px 14px rgba(0,0,0,.05); }
    h2 { font-size: 22px; margin-bottom: 2px; } .sub { color: #64748b; font-size: 13px; margin-bottom: 16px; }
    form { display: flex; gap: 8px; align-items: center; margin-bottom: 16px; flex-wrap: wrap; }
    input[type=date] { height: 40px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0 12px; font-size: 14px; }
    button { height: 40px; padding: 0 18px; border: none; border-radius: 8px; background: #1e293b; color: #fff; font-weight: 600; cursor: pointer; font-family: inherit; }
    .ringkas { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
    .ringkas div { flex: 1 1 200px; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 12px; padding: 12px 16px; }
    .ringkas small { color: #9a3412; font-size: 12px; } .ringkas strong { display: block; font-size: 22px; color: #c2410c; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th { text-align: left; background: #fff7ec; padding: 10px 12px; color: #475569; border-bottom: 1px solid #f1e4d4; }
    td { padding: 11px 12px; border-bottom: 1px solid #f8efe3; }
    .kanan-teks { text-align: right; } .kosong { text-align: center; color: #64748b; padding: 30px; }
    td a { color: #f97316; font-weight: 600; text-decoration: none; }
    .tbl { overflow-x: auto; }
</style>
</head>
<body>
<div class="atas">
    <h1>Riwayat <span>Penjualan</span></h1>
    <div class="kanan">
        <a href="index.php">Kasir</a>
        <?php if ($kAdmin): ?><a href="../dashboard.php">Menu Admin</a><?php endif; ?>
        <a href="../logout.php">Keluar</a>
    </div>
</div>
<div class="wrap">
    <div class="kartu">
        <h2>Penjualan <?= e($tglIndo) ?></h2>
        <div class="sub"><?= $kAdmin ? 'Semua kasir' : 'Penjualan Anda' ?></div>
        <form method="get">
            <input type="date" name="tanggal" value="<?= e($tgl) ?>" max="<?= e(date('Y-m-d')) ?>">
            <button type="submit">Tampilkan</button>
        </form>
        <div class="ringkas">
            <div><small>Jumlah transaksi</small><strong><?= count($data) ?></strong></div>
            <div><small>Total penjualan</small><strong><?= e($rp($omzet)) ?></strong></div>
        </div>
        <div class="tbl">
        <table>
            <thead><tr><th>No. Nota</th><th>Jam</th><?php if ($kAdmin): ?><th>Kasir</th><?php endif; ?><th class="kanan-teks">Item</th><th class="kanan-teks">Total</th><th></th></tr></thead>
            <tbody>
            <?php if (!$data): ?>
                <tr><td colspan="<?= $kAdmin ? 6 : 5 ?>" class="kosong">Belum ada penjualan pada tanggal ini.</td></tr>
            <?php else: foreach ($data as $d): ?>
                <tr>
                    <td><?= e($d['NoNota']) ?></td>
                    <td><?= e(date('H:i', strtotime($d['waktu']))) ?></td>
                    <?php if ($kAdmin): ?><td><?= e($d['kasir_nama']) ?></td><?php endif; ?>
                    <td class="kanan-teks"><?= (int)$d['jml_item'] ?></td>
                    <td class="kanan-teks"><?= e($rp($d['total'])) ?></td>
                    <td class="kanan-teks"><a href="struk.php?id=<?= (int)$d['penjualanid'] ?>" target="_blank" rel="noopener">Struk</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body>
</html>
