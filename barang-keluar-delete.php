<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
csrf_post_only('barang-keluar.php');

$id = (int)input_str('id', 'POST');
if ($id <= 0) {
    redirect('barang-keluar.php');
    exit;
}

try {
    $data = db_one("SELECT NoNota, Tujuan FROM barang_keluar WHERE KeluarID = ?", [$id]);
    if ($data && baris_dari_kasir($data['Tujuan'])) {
        redirect('barang-keluar.php?status=kasir');
        exit;
    }
    if ($data) {
        // Stok otomatis kembali karena dihitung dari masuk - keluar (view stok_barang)
        db_exec("DELETE FROM barang_keluar WHERE KeluarID = ?", [$id]);
        log_activity('delete_barang_keluar', 'Menghapus barang keluar nota ' . $data['NoNota']);
    }
    redirect('barang-keluar.php?status=terhapus');
    exit;
} catch (PDOException $e) {
    redirect('barang-keluar.php?status=gagal');
    exit;
}