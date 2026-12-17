-- OPSIONAL: hapus tabel Data Jasa yang sudah tidak dipakai.
-- Jalankan di Supabase > SQL Editor kalau kamu yakin tidak butuh data jasa lagi.
-- Nota penjualan lama tetap utuh (nama dan harga tersimpan di tabel penjualan_item).
DROP TABLE IF EXISTS jasa;
