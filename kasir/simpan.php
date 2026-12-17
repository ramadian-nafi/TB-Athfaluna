<?php
// Menyimpan satu transaksi kasir. Dipanggil lewat fetch() dari kasir/index.php.
// Harga SELALU diambil dari database (bukan dari browser), dan stok diperiksa ulang di sini.
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$kasir = require_kasir(true);

class PesanKasir extends Exception {}

function jawab(array $data, int $kode = 200): void
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_post()) {
    jawab(['ok' => false, 'pesan' => 'Metode tidak valid.'], 405);
}
$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) {
    jawab(['ok' => false, 'pesan' => 'Data tidak valid.'], 400);
}
$sent = $in['csrf'] ?? '';
if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
    jawab(['ok' => false, 'pesan' => 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.'], 419);
}

// ---- Rapikan isi keranjang (gabungkan item yang sama) ----
$minta = [];
$items = is_array($in['items'] ?? null) ? $in['items'] : [];
if (count($items) < 1 || count($items) > 200) {
    jawab(['ok' => false, 'pesan' => 'Keranjang kosong.'], 400);
}
foreach ($items as $it) {
    $id    = is_array($it) ? (int)($it['id'] ?? 0) : 0;
    $qty   = is_array($it) ? (int)($it['qty'] ?? 0) : 0;
    // Halaman kasir lama (masih terbuka sebelum update) bisa mengirim item jasa: tolak, jangan dianggap barang
    if (is_array($it) && isset($it['jenis']) && $it['jenis'] !== 'barang') {
        jawab(['ok' => false, 'pesan' => 'Halaman kasir sudah diperbarui. Muat ulang halaman lalu ulangi transaksi.'], 400);
    }
    if ($id <= 0 || $qty <= 0 || $qty > 99999) {
        jawab(['ok' => false, 'pesan' => 'Ada item keranjang yang tidak valid.'], 400);
    }
    $minta[$id] = ($minta[$id] ?? 0) + $qty;
}
$bayar = $in['bayar'] ?? null;
if (!is_numeric($bayar) || (float)$bayar < 0 || (float)$bayar > 1e12) {
    jawab(['ok' => false, 'pesan' => 'Jumlah uang bayar tidak valid.'], 400);
}
$bayar = round((float)$bayar);

$pdo = db();
try {
    $pdo->beginTransaction();
    // Satu transaksi dalam satu waktu: nomor nota tidak akan kembar
    $pdo->exec('SELECT pg_advisory_xact_lock(7001)');

    $baris = [];      // baris nota yang akan disimpan
    $total = 0.0;

    // ---- Barang: kunci barisnya, cek stok, ambil harga jual ----
    if ($minta) {
        $ids = array_keys($minta);
        $ph  = implode(',', array_fill(0, count($ids), '?'));
        db_all("SELECT ProductID FROM products WHERE ProductID IN ($ph) ORDER BY ProductID FOR UPDATE", $ids);
        $rows = db_all("SELECT p.ProductID, p.ProductName, p.Unit, p.Price, p.Margin, COALESCE(sb.Stok, 0) AS stok
                        FROM products p
                        LEFT JOIN stok_barang sb ON sb.ProductID = p.ProductID
                        WHERE p.ProductID IN ($ph)", $ids);
        $peta = [];
        foreach ($rows as $r) { $peta[(int)$r['ProductID']] = $r; }
        foreach ($minta as $id => $qty) {
            if (!isset($peta[$id])) {
                throw new PesanKasir('Ada barang yang sudah tidak ada di database.');
            }
            $r = $peta[$id];
            if ((int)$r['stok'] < $qty) {
                throw new PesanKasir('Stok "' . $r['ProductName'] . '" tidak cukup (sisa ' . (int)$r['stok'] . ').');
            }
            $harga = round((float)$r['Price'] * (1 + ((float)$r['Margin'] / 100)));
            $baris[] = ['barang', $id, null, $r['ProductName'], $r['Unit'], $harga, $qty];
            $total += $harga * $qty;
        }
    }

    if ($bayar < $total) {
        throw new PesanKasir('Uang bayar kurang Rp ' . number_format($total - $bayar, 0, ',', '.') . '.');
    }
    $kembalian = $bayar - $total;

    // ---- Nomor nota: TRXyymmdd-0001 ----
    $hari = date('Y-m-d');
    $urut = (int)db_value('SELECT COUNT(*) FROM penjualan WHERE DATE(waktu) = ?', [$hari]) + 1;
    do {
        $nota = 'TRX' . date('ymd') . '-' . str_pad((string)$urut, 4, '0', STR_PAD_LEFT);
        $urut++;
    } while ((int)db_value('SELECT COUNT(*) FROM penjualan WHERE NoNota = ?', [$nota]) > 0);

    $penjualanId = (int)db_value(
        'INSERT INTO penjualan (nonota, kasir_id, kasir_nama, total, bayar, kembalian) VALUES (?, ?, ?, ?, ?, ?) RETURNING penjualanid',
        [$nota, $kasir['id'], $kasir['name'], $total, $bayar, $kembalian]
    );

    $n = 1;
    foreach ($baris as [$jenis, $productId, $jasaId, $nama, $satuan, $harga, $qty]) {
        db_exec(
            'INSERT INTO penjualan_item (penjualanid, jenis, productid, jasaid, nama, satuan, harga, jumlah, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$penjualanId, $jenis, $productId, $jasaId, $nama, $satuan, $harga, $qty, $harga * $qty]
        );
        if ($jenis === 'barang') {
            // Dicatat sebagai barang keluar -> stok otomatis berkurang (stok = masuk - keluar)
            db_exec(
                'INSERT INTO barang_keluar (NoNota, TanggalKeluar, ProductID, Tujuan, Jumlah) VALUES (?, ?, ?, ?, ?)',
                [$nota . '-' . $n, $hari, $productId, 'Penjualan kasir ' . $nota, $qty]
            );
            $n++;
        }
    }

    $pdo->commit();
    log_activity('penjualan', 'Penjualan ' . $nota . ' total Rp ' . number_format($total, 0, ',', '.'), 'penjualan', $penjualanId, $kasir);
    jawab(['ok' => true, 'id' => $penjualanId, 'nota' => $nota, 'total' => $total, 'bayar' => $bayar, 'kembalian' => $kembalian]);
} catch (PesanKasir $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    jawab(['ok' => false, 'pesan' => $e->getMessage()], 422);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    jawab(['ok' => false, 'pesan' => 'Transaksi gagal disimpan.' . (config('app.debug') ? ' (' . $e->getMessage() . ')' : '')], 500);
}
