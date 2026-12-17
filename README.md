# 🏗️ Toko Bangunan Athfaluna

Aplikasi web manajemen toko bangunan untuk mengelola stok, barang masuk dan keluar, penjualan kasir, serta laporan, dilengkapi **scan nota otomatis berbasis AI**. Antarmuka berbahasa Indonesia dan responsif (nyaman di komputer kasir maupun HP).

## ✨ Fitur Utama

- **Dashboard**: ringkasan kondisi toko.
- **Data Barang**: produk, kategori, satuan, harga, stok, dan cetak daftar barang.
- **Distributor**: data pemasok yang terhubung ke barang masuk.
- **Barang Masuk & Keluar**: mutasi stok yang otomatis memperbarui jumlah barang.
- **Kasir (POS)**: keranjang, pembayaran, kembalian, cetak struk, riwayat penjualan.
- **Scan Nota dengan AI**: foto nota/faktur/surat jalan dibaca Google Gemini, lalu **selalu diperiksa manual** sebelum disimpan.
- **Cetak Laporan**: laporan stok dan transaksi siap cetak.
- **Manajemen Akun**: tambah akun dan reset password, dilindungi password otorisasi.
- **Log Aktivitas** untuk setiap aksi admin.

## 🔒 Keamanan

- Batas percobaan login (5 kali gagal, terkunci 10 menit).
- Batas percobaan password otorisasi per IP dan global.
- Sesi berakhir otomatis (2 jam) dan proteksi CSRF.
- Folder `config/`, `includes/`, `database/` diblokir lewat `.htaccess`.
- Kredensial tidak disimpan di repository (lihat Instalasi).

## 🛠️ Teknologi

PHP 8 (tanpa framework) · PostgreSQL (Supabase) · HTML/CSS/JavaScript · Google Gemini API

## 🚀 Instalasi

1. Clone repository ke server PHP 8+ (Apache, `.htaccess` aktif).
2. Buat project [Supabase](https://supabase.com), jalankan `database/supabase_schema.sql` di SQL Editor, lalu migrasi lain di folder `database/` bila perlu.
3. `cp config/config.example.php config/config.php` dan isi kredensial database serta API key Gemini.
4. `cp includes/config_akun.example.php includes/config_akun.php` dan isi hash password otorisasi.
5. Aktifkan ekstensi PHP `pdo_pgsql` dan `curl`.
6. Login dengan akun awal `admin111` / `admin111`, lalu **segera ganti passwordnya**.

## ☁️ Deploy ke Render.com

Render tidak menjalankan PHP secara bawaan, jadi proyek ini memakai `Dockerfile`.

1. Push repo ke GitHub.
2. Di Render: **New → Web Service** → hubungkan repo → **Runtime: Docker**.
3. Isi **Environment Variables**: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `GEMINI_API_KEY`, `OTORISASI_HASH`.
4. Klik **Create Web Service**. Setiap `git push` berikutnya otomatis ter-deploy.

## 📄 Lisensi

Dibuat untuk kebutuhan Toko Bangunan Athfaluna. Hak cipta dilindungi.
