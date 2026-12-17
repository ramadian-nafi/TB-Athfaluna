<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
csrf_post_only('barang.php');

$id = (int)input_str('id', 'POST');
if ($id > 0) {
    // Barang yang sudah punya catatan masuk/keluar tidak boleh dihapus
    $dipakai = (int)db_value("SELECT (SELECT COUNT(*) FROM barang_masuk WHERE ProductID = ?) + (SELECT COUNT(*) FROM barang_keluar WHERE ProductID = ?)", [$id, $id]);
    if ($dipakai > 0) {
        redirect('barang.php?status=dipakai&jumlah=' . $dipakai);
        exit;
    }
    db_exec("DELETE FROM products WHERE ProductID = ?", [$id]);
    log_activity('delete_barang', "Menghapus data barang ID: $id");
}
redirect('barang.php?status=terhapus');
