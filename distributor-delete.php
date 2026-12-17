<?php
require_once __DIR__ . '/includes/bootstrap.php';
$admin = require_login();
csrf_post_only('distributor.php');

$dstId = input_str('id', 'POST');
if ($dstId === '') {
    redirect('distributor.php');
    exit;
}

try {
    // Distributor yang masih dipakai oleh barang tidak boleh dihapus
    $dstDipakai = (int)db_value("SELECT COUNT(*) FROM products WHERE SupplierID = ?", [$dstId]);
    if ($dstDipakai > 0) {
        redirect('distributor.php?status=dipakai&jumlah=' . $dstDipakai);
        exit;
    }

    db_exec("DELETE FROM suppliers WHERE SupplierID = ?", [$dstId]);
    redirect('distributor.php?status=terhapus');
    exit;
} catch (PDOException $e) {
    redirect('distributor.php?status=gagal');
    exit;
}