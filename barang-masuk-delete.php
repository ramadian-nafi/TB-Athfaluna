<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
csrf_post_only('barang-masuk.php');

$id = (int)input_str('id', 'POST');
if ($id <= 0) {
    redirect('barang-masuk.php');
    exit;
}

try {
    $data = db_one("SELECT NoNota, ProductID, Jumlah FROM barang_masuk WHERE MasukID = ?", [$id]);
    if ($data) {
        // Menghapus catatan masuk mengurangi stok; tolak kalau hasilnya minus
        if (stok_sekarang((int)$data['ProductID']) - (int)$data['Jumlah'] < 0) {
            redirect('barang-masuk.php?status=stokkurang');
            exit;
        }
        // Yang dihapus hanya catatan barang masuk. Data barang tetap ada, stok otomatis kembali
        // seperti sebelum catatan ini diinput (stok = total masuk - total keluar).
        db_exec("DELETE FROM barang_masuk WHERE MasukID = ?", [$id]);
        log_activity('delete_barang_masuk', 'Menghapus barang masuk nota ' . $data['NoNota']);
    }
    redirect('barang-masuk.php?status=terhapus');
    exit;
} catch (PDOException $e) {
    redirect('barang-masuk.php?status=gagal');
    exit;
}