<?php
/**
 * Halaman pemeriksaan fitur Scan Nota (khusus admin).
 * Buka: nota-scan-cek.php. Menampilkan apa yang sudah siap dan apa yang belum, tanpa menampilkan API key.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/gemini.php';
$admin = require_login();
if (($admin['role'] ?? 'admin') !== 'admin') { redirect('dashboard.php'); }
$hasil = gemini_diagnosa();
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cek Scan Nota</title>
<style>
body{font-family:system-ui,Segoe UI,sans-serif;background:#fff7ec;margin:0;padding:20px;color:#0f172a}
.box{max-width:720px;margin:0 auto;background:#fff;border-radius:14px;padding:22px;box-shadow:0 4px 14px rgba(0,0,0,.06)}
h1{font-size:20px;margin:0 0 4px}p{color:#64748b;font-size:13px;margin:0 0 16px}
.r{display:flex;gap:10px;padding:10px 0;border-top:1px solid #f1f5f9;font-size:14px}
.t{flex:0 0 22px;font-weight:700}.ok{color:#16a34a}.no{color:#dc2626}
.n{font-weight:600}.k{color:#475569;font-size:13px;word-break:break-word}
a{color:#f97316;font-weight:600;text-decoration:none}
</style></head><body><div class="box">
<h1>Cek Fitur Scan Nota</h1><p>Kalau ada tanda ✗, perbaiki bagian itu dulu. Muat ulang halaman ini setelah mengubah config.</p>
<?php foreach ($hasil as $h): ?>
<div class="r"><div class="t <?= $h['ok'] ? 'ok' : 'no' ?>"><?= $h['ok'] ? '✓' : '✗' ?></div>
<div><div class="n"><?= e($h['nama']) ?></div><div class="k"><?= e($h['ket']) ?></div></div></div>
<?php endforeach; ?>
<p style="margin-top:16px"><a href="barang-masuk.php">Kembali</a></p>
</div></body></html>
