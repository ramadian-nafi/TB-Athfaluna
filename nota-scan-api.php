<?php
/**
 * Endpoint JSON untuk fitur Scan Nota.
 *   action=scan   : terima foto, baca dengan Gemini, kembalikan hasil untuk dicek pengguna
 *   action=simpan : simpan hasil yang sudah dicek
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/gemini.php';
require_once __DIR__ . '/includes/nota_scan.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function ns_json(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ns_json(['ok' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
}
$admin = current_admin();
if (!$admin) {
    ns_json(['ok' => false, 'pesan' => 'Sesi habis. Silakan login ulang.'], 401);
}
if (($admin['role'] ?? 'admin') !== 'admin') {
    ns_json(['ok' => false, 'pesan' => 'Fitur ini hanya untuk admin.'], 403);
}
$sent = $_POST['csrf_token'] ?? '';
if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
    ns_json(['ok' => false, 'pesan' => 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.'], 419);
}

$action = (string)($_POST['action'] ?? '');
$jenis  = (string)($_POST['jenis'] ?? '');
if (!in_array($jenis, ['masuk', 'keluar'], true)) {
    ns_json(['ok' => false, 'pesan' => 'Jenis nota tidak valid.'], 400);
}

// -------------------------------------------------------------------------
if ($action === 'scan') {
    // Batasi pemakaian supaya kuota Gemini tidak habis karena salah klik berulang
    $now = time();
    $riwayat = array_values(array_filter($_SESSION['scan_waktu'] ?? [], function ($t) use ($now) { return $t > $now - 600; }));
    if (count($riwayat) >= 15) {
        ns_json(['ok' => false, 'pesan' => 'Terlalu sering scan. Tunggu beberapa menit lalu coba lagi.'], 429);
    }
    $riwayat[] = $now;
    $_SESSION['scan_waktu'] = $riwayat;

    $f = $_FILES['foto'] ?? null;
    if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $kode = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        $pesan = ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE)
            ? 'Ukuran foto terlalu besar untuk server. Coba foto yang lebih kecil.'
            : 'Foto belum dipilih atau gagal diunggah.';
        ns_json(['ok' => false, 'pesan' => $pesan], 400);
    }
    if (!is_uploaded_file($f['tmp_name']) || $f['size'] > 8 * 1024 * 1024) {
        ns_json(['ok' => false, 'pesan' => 'Ukuran foto maksimal 8 MB.'], 400);
    }
    $bytes = (string)file_get_contents($f['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
    $boleh = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
    if (!in_array($mime, $boleh, true)) {
        ns_json(['ok' => false, 'pesan' => 'Format foto tidak didukung. Gunakan JPG, PNG, atau WEBP.'], 400);
    }
    if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) && @getimagesizefromstring($bytes) === false) {
        ns_json(['ok' => false, 'pesan' => 'File bukan gambar yang valid.'], 400);
    }
    $hash = hash('sha256', $bytes);

    // Panggilan ke Gemini bisa lama. Lepas kunci sesi supaya halaman lain tetap bisa dibuka.
    session_write_close();
    try {
        $hasil = gemini_baca_nota($bytes, $mime, $jenis);
    } catch (GeminiError $e) {
        ns_json(['ok' => false, 'pesan' => $e->getMessage()], 502);
    } catch (Throwable $e) {
        error_log('[nota-scan] ' . $e->getMessage());
        ns_json(['ok' => false, 'pesan' => 'Terjadi kesalahan saat membaca nota.'], 500);
    }

    try {
        $produk = ns_daftar_barang();
        $distributor = ns_daftar_distributor();
        $kategori = ns_daftar_kategori();

        foreach ($hasil['items'] as &$it) {
            $it['cocok'] = ns_cocokkan($it['nama'], $produk);
        }
        unset($it);

        $pihakCocok = null;
        if ($jenis === 'masuk' && $hasil['pihak']) {
            $pihakCocok = ns_cocokkan($hasil['pihak'], $distributor, 0);
        }
        $dupe = ns_cek_duplikat($jenis, $hash, $hasil['nomor_nota']);
    } catch (Throwable $e) {
        error_log('[nota-scan] db: ' . $e->getMessage());
        ns_json(['ok' => false, 'pesan' => 'Gagal mengambil data barang dari database.'], 500);
    }

    // Simpan identitas foto di sesi agar hanya foto yang benar-benar dibaca yang bisa dicatat saat simpan
    session_start();
    $token = bin2hex(random_bytes(16));
    $_SESSION['scan'] = array_slice(($_SESSION['scan'] ?? []) + [], -4, null, true);
    $_SESSION['scan'][$token] = ['hash' => $hash, 'jenis' => $jenis, 'nomor' => $hasil['nomor_nota']];
    session_write_close();

    ns_json([
        'ok'          => true,
        'token'       => $token,
        'jenis'       => $jenis,
        'tanggal'     => $hasil['tanggal'],
        'nomor_nota'  => $hasil['nomor_nota'],
        'pihak'       => $hasil['pihak'],
        'pihak_cocok' => $pihakCocok,
        'catatan'     => $hasil['catatan'],
        'items'       => $hasil['items'],
        'produk'      => $produk,
        'distributor' => $distributor,
        'kategori'    => $kategori,
        'duplikat'    => $dupe,
    ]);
}

// -------------------------------------------------------------------------
if ($action === 'simpan') {
    $payload = json_decode((string)($_POST['payload'] ?? ''), true);
    if (!is_array($payload)) {
        ns_json(['ok' => false, 'pesan' => 'Data tidak valid.'], 400);
    }
    $payload['jenis'] = $jenis;

    // Token sekali pakai: mencegah simpan ganda karena tombol ditekan dua kali
    $token = (string)($_POST['token'] ?? '');
    $info = $_SESSION['scan'][$token] ?? null;
    if (!$info || ($info['jenis'] ?? '') !== $jenis) {
        ns_json(['ok' => false, 'pesan' => 'Hasil scan ini sudah disimpan atau kedaluwarsa. Scan ulang fotonya.'], 409);
    }
    unset($_SESSION['scan'][$token]);
    $hash  = $info['hash'] ?? null;
    $nomor = $info['nomor'] ?? null;
    session_write_close();

    try {
        $r = ns_simpan($payload, $admin, $hash, $nomor);
    } catch (NotaScanError $e) {
        // Pesan validasi: kembalikan token supaya pengguna bisa memperbaiki lalu simpan lagi
        session_start();
        $_SESSION['scan'][$token] = $info;
        session_write_close();
        ns_json(['ok' => false, 'pesan' => $e->getMessage(), 'token' => $token], 422);
    } catch (Throwable $e) {
        error_log('[nota-scan] simpan: ' . $e->getMessage());
        session_start();
        $_SESSION['scan'][$token] = $info;
        session_write_close();
        $pesan = 'Gagal menyimpan ke database.' . (config('app.debug') ? ' ' . $e->getMessage() : '');
        ns_json(['ok' => false, 'pesan' => $pesan, 'token' => $token], 500);
    }

    $tujuan = $jenis === 'masuk' ? 'barang-masuk.php' : 'barang-keluar.php';
    ns_json(['ok' => true, 'jumlah' => $r['jumlah'], 'baru' => $r['baru'], 'redirect' => $tujuan . '?status=tersimpan']);
}

ns_json(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 400);
