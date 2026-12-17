<?php
declare(strict_types=1);

/**
 * Membaca foto nota memakai Google Gemini (REST + cURL, tanpa library tambahan).
 * Hasilnya SELALU dicek manual oleh pengguna sebelum disimpan, jadi di sini hanya
 * mengekstrak dan merapikan data.
 */

/** Kesalahan yang pesannya aman ditampilkan ke pengguna. */
class GeminiError extends RuntimeException {}

function gemini_prompt(string $jenis): string
{
    $hari = date('Y-m-d');
    $pihak = $jenis === 'masuk'
        ? 'nama toko / distributor / supplier yang MENERBITKAN nota (biasanya di kop nota)'
        : 'nama pembeli, proyek, atau tujuan pengiriman barang (kalau tertulis), selain itu null';

    return <<<TXT
Kamu membaca foto NOTA / FAKTUR / SURAT JALAN toko bangunan di Indonesia. Nota bisa tulisan tangan, struk cetak, atau faktur, dan fotonya bisa miring atau kurang jelas.
Ambil hanya data yang benar-benar terlihat di foto. Jangan menebak atau mengarang. Kalau tidak terbaca, isi null.

Aturan:
- tanggal: tanggal nota, format YYYY-MM-DD. Urutan tanggal di Indonesia adalah hari/bulan/tahun. Hari ini {$hari}. Kalau tahun hanya 2 digit, anggap 20xx. Kalau tidak ada, null.
- nomor_nota: nomor nota/faktur yang tercetak atau tertulis di foto. Kalau tidak ada, null.
- pihak: {$pihak}.
- items: satu entri untuk setiap BARIS BARANG. Jangan masukkan baris total, subtotal, diskon, PPN, ongkos kirim, bayar, kembalian, atau tanda tangan.
  - nama: nama barang persis seperti tertulis (boleh dirapikan hurufnya), termasuk merek/ukuran/watt/tipe.
  - jumlah: angka jumlah barang pada baris itu.
  - satuan: satuan seperti tertulis (pcs, sak, dus, kg, m, btg, rol, lbr, ltr, dll), atau null.
  - harga_satuan: harga PER SATUAN dalam rupiah sebagai bilangan bulat tanpa titik/koma pemisah. "1.500" atau "1,500" berarti 1500. Kalau hanya ada total baris, bagi dengan jumlah. Kalau tidak ada harga, null.
- catatan: hal penting yang perlu dicek manusia (misalnya tulisan sulit dibaca, foto terpotong), atau null.
Kalau foto bukan nota atau tidak ada barang yang terbaca, kembalikan items berupa daftar kosong dan jelaskan di catatan.
TXT;
}

function gemini_schema(): array
{
    return [
        'type' => 'OBJECT',
        'properties' => [
            'tanggal'    => ['type' => 'STRING', 'nullable' => true],
            'nomor_nota' => ['type' => 'STRING', 'nullable' => true],
            'pihak'      => ['type' => 'STRING', 'nullable' => true],
            'catatan'    => ['type' => 'STRING', 'nullable' => true],
            'items' => [
                'type' => 'ARRAY',
                'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'nama'         => ['type' => 'STRING'],
                        'jumlah'       => ['type' => 'NUMBER'],
                        'satuan'       => ['type' => 'STRING', 'nullable' => true],
                        'harga_satuan' => ['type' => 'NUMBER', 'nullable' => true],
                    ],
                    'required' => ['nama', 'jumlah'],
                ],
            ],
        ],
        'required' => ['items'],
    ];
}

/**
 * Kirim satu foto ke Gemini dan kembalikan data nota yang sudah dirapikan:
 * ['tanggal'=>?, 'nomor_nota'=>?, 'pihak'=>?, 'catatan'=>?, 'items'=>[['nama','jumlah','satuan','harga','perlu_cek'],...]]
 *
 * @throws GeminiError dengan pesan yang aman dibaca pengguna
 */
function gemini_baca_nota(string $bytes, string $mime, string $jenis): array
{
    $cfg = config('gemini', []);
    $key = (string)($cfg['api_key'] ?? '');
    if ($key === '' || strpos($key, 'ISI_API_KEY') === 0) {
        throw new GeminiError('API key Gemini belum diisi. Isi bagian "gemini" di config/config.php.');
    }
    if (!function_exists('curl_init')) {
        throw new GeminiError('Ekstensi PHP cURL belum aktif di server ini.');
    }

    $models = array_values(array_unique(array_filter([
        (string)($cfg['model'] ?? ''),
        (string)($cfg['fallback_model'] ?? ''),
    ])));
    if (!$models) {
        throw new GeminiError('Nama model Gemini belum diisi di config/config.php.');
    }
    $timeout = max(10, (int)($cfg['timeout'] ?? 90));

    $body = json_encode([
        'contents' => [[
            'parts' => [
                ['text' => gemini_prompt($jenis)],
                ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($bytes)]],
            ],
        ]],
        'generationConfig' => [
            'responseMimeType' => 'application/json',
            'responseSchema'   => gemini_schema(),
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $lastMsg = 'Gemini tidak merespons.';
    foreach ($models as $model) {
        [$code, $json, $errno, $err] = gemini_kirim($model, $body, $timeout);

        if ($errno !== 0) {
            error_log("[gemini] $model curl $errno: $err");
            $lastMsg = gemini_pesan_curl($errno, $err);
            continue;
        }
        if ($code >= 200 && $code < 300 && is_array($json)) {
            return gemini_rapikan($json);
        }

        $detail = is_array($json) ? (string)($json['error']['message'] ?? '') : '';
        error_log("[gemini] $model HTTP $code: " . mb_substr($detail, 0, 300));
        $teknis = config('app.debug') ? " [HTTP $code: " . mb_substr($detail, 0, 200) . ']' : '';

        if ($code === 400 && stripos($detail, 'API key') !== false) {
            throw new GeminiError('API key Gemini tidak valid. Periksa lagi isi config/config.php.' . $teknis);
        }
        if ($code === 401 || $code === 403) {
            throw new GeminiError('API key Gemini ditolak (belum aktif atau tidak punya izin).' . $teknis);
        }
        // Model tidak tersedia / kuota habis / server sibuk: coba model cadangan
        if ($code === 404) {
            $lastMsg = "Model \"$model\" tidak tersedia untuk API key ini." . $teknis;
        } elseif ($code === 429) {
            $lastMsg = 'Kuota Gemini sedang habis atau terlalu sering dipakai. Tunggu sebentar lalu coba lagi.' . $teknis;
        } elseif ($code >= 500) {
            $lastMsg = 'Server Gemini sedang sibuk. Coba lagi sebentar.' . $teknis;
        } else {
            $lastMsg = 'Gemini menolak permintaan (kode ' . $code . ').' . $teknis;
        }
    }
    throw new GeminiError($lastMsg);
}

/** Cari file sertifikat SSL (CA bundle). Banyak instalasi XAMPP di Windows belum mengatur ini sehingga cURL error 60. */
function gemini_ca_bundle(): ?string
{
    $cfg = (string)(config('gemini.ca_bundle') ?? '');
    if ($cfg !== '' && is_file($cfg)) { return $cfg; }
    if ((string)ini_get('curl.cainfo') !== '' || (string)ini_get('openssl.cafile') !== '') { return null; } // sudah diatur di php.ini
    foreach ([
        dirname(PHP_BINARY) . '/extras/ssl/cacert.pem',
        'C:/xampp/php/extras/ssl/cacert.pem',
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
    ] as $f) {
        if (@is_file($f)) { return $f; }
    }
    return null;
}

/** Satu panggilan generateContent. @return array{0:int,1:?array,2:int,3:string} [kode HTTP, json, errno cURL, pesan cURL] */
function gemini_kirim(string $model, string $body, int $timeout): array
{
    $cfg  = config('gemini', []);
    $base = rtrim((string)($cfg['endpoint'] ?? 'https://generativelanguage.googleapis.com/v1beta'), '/');
    $ch = curl_init($base . '/models/' . rawurlencode($model) . ':generateContent');
    $opt = [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        // Kunci dikirim lewat header, bukan di URL, supaya tidak masuk log server
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'x-goog-api-key: ' . (string)($cfg['api_key'] ?? '')],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT        => $timeout,
    ];
    if ($ca = gemini_ca_bundle()) { $opt[CURLOPT_CAINFO] = $ca; }
    curl_setopt_array($ch, $opt);
    $resp  = curl_exec($ch);
    $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errno = curl_errno($ch);
    $err   = curl_error($ch);
    curl_close($ch);
    return [$code, $resp === false ? null : json_decode((string)$resp, true), $errno, $err];
}

function gemini_pesan_curl(int $errno, string $err): string
{
    $teknis = config('app.debug') ? " [cURL $errno: $err]" : '';
    if ($errno === 60 || $errno === 77) {
        return 'PHP di server ini belum punya sertifikat SSL (cURL error ' . $errno . '). Atur curl.cainfo di php.ini atau isi "ca_bundle" di config/config.php.' . $teknis;
    }
    if ($errno === 6 || $errno === 7 || $errno === 28) {
        return 'Tidak bisa terhubung ke Gemini. Cek koneksi internet server (atau koneksi keluar diblokir hosting).' . $teknis;
    }
    return 'Tidak bisa terhubung ke Gemini.' . $teknis;
}

/** Pemeriksaan untuk halaman nota-scan-cek.php. @return array<int,array{nama:string,ok:bool,ket:string}> */
function gemini_diagnosa(): array
{
    $cfg = config('gemini', []);
    $out = [];
    $add = function (string $nama, bool $ok, string $ket) use (&$out) { $out[] = ['nama' => $nama, 'ok' => $ok, 'ket' => $ket]; };

    $add('Versi PHP', version_compare(PHP_VERSION, '7.4', '>='), PHP_VERSION);
    $add('Ekstensi cURL', function_exists('curl_init'), function_exists('curl_init') ? 'aktif' : 'belum aktif: aktifkan extension=curl di php.ini');
    $add('Ekstensi fileinfo', class_exists('finfo'), class_exists('finfo') ? 'aktif' : 'belum aktif: aktifkan extension=fileinfo di php.ini');
    $add('Ekstensi pdo_pgsql', extension_loaded('pdo_pgsql'), 'dipakai untuk database Supabase');
    $up = (string)ini_get('upload_max_filesize'); $post = (string)ini_get('post_max_size');
    $add('Batas upload PHP', true, "upload_max_filesize=$up, post_max_size=$post (foto otomatis dikecilkan di browser, jadi cukup)");
    $ca = gemini_ca_bundle();
    $add('Sertifikat SSL', true, $ca ? "memakai $ca" : 'memakai pengaturan bawaan PHP');

    $key = (string)($cfg['api_key'] ?? '');
    $keyOk = $key !== '' && strpos($key, 'ISI_API_KEY') !== 0;
    $add('API key terisi', $keyOk, $keyOk ? 'terisi (' . strlen($key) . ' karakter)' : 'belum diisi di config/config.php');
    if (!$keyOk || !function_exists('curl_init')) { return $out; }

    $body = json_encode(['contents' => [['parts' => [['text' => 'Balas dengan satu kata: OK']]]]]);
    foreach (array_unique(array_filter([(string)($cfg['model'] ?? ''), (string)($cfg['fallback_model'] ?? '')])) as $model) {
        [$code, $json, $errno, $err] = gemini_kirim($model, $body, 40);
        if ($errno !== 0) {
            $add("Tes model $model", false, "cURL $errno: $err");
        } elseif ($code >= 200 && $code < 300) {
            $add("Tes model $model", true, 'berhasil dipanggil');
        } else {
            $add("Tes model $model", false, "HTTP $code: " . mb_substr((string)($json['error']['message'] ?? ''), 0, 250));
        }
    }
    return $out;
}

/** Ubah angka dari AI jadi float. Menangani teks gaya Indonesia: "22.000" = 22000, "2,5" = 2.5. */
function gemini_angka($v): ?float
{
    if (is_int($v) || is_float($v)) { return (float)$v; }
    if (!is_string($v)) { return null; }
    $s = (string)preg_replace('/[^\d.,]/', '', $v);
    if ($s === '') { return null; }
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) {
        $s = str_replace(',', '.', str_replace('.', '', $s));
    } elseif (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $s)) {
        $s = str_replace(',', '', $s);
    } else {
        $s = str_replace(',', '.', $s);
    }
    return is_numeric($s) ? (float)$s : null;
}

/** Ambil teks JSON dari respons Gemini lalu bersihkan isinya. */
function gemini_rapikan(array $resp): array
{
    $block = $resp['promptFeedback']['blockReason'] ?? null;
    if ($block) {
        throw new GeminiError('Foto ditolak oleh filter Gemini. Coba foto lain.');
    }
    $text = '';
    foreach (($resp['candidates'][0]['content']['parts'] ?? []) as $part) {
        if (isset($part['text']) && empty($part['thought'])) {
            $text .= $part['text'];
        }
    }
    $data = json_decode(trim($text), true);
    if (!is_array($data)) {
        throw new GeminiError('Hasil bacaan AI tidak bisa dipahami. Coba foto ulang yang lebih jelas.');
    }

    $items = [];
    foreach ((array)($data['items'] ?? []) as $it) {
        if (!is_array($it)) { continue; }
        $nama = mb_substr(normalize_space((string)($it['nama'] ?? '')), 0, 255);
        if ($nama === '') { continue; }

        $qty = gemini_angka($it['jumlah'] ?? 0) ?? 0.0;
        if ($qty <= 0) { continue; }
        $bulat    = max(1, (int)round($qty));
        $perluCek = abs($qty - round($qty)) > 0.0001; // kolom jumlah di database bilangan bulat

        $harga = gemini_angka($it['harga_satuan'] ?? null);
        $harga = ($harga !== null && $harga > 0) ? (int)round($harga) : null;

        $satuan = mb_substr(normalize_space((string)($it['satuan'] ?? '')), 0, 50);

        $items[] = [
            'nama'      => $nama,
            'jumlah'    => min($bulat, 1000000),
            'jumlah_asli' => $qty,
            'satuan'    => $satuan,
            'harga'     => $harga,
            'perlu_cek' => $perluCek,
        ];
        if (count($items) >= 100) { break; }
    }

    $tanggal = null;
    $t = (string)($data['tanggal'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $t);
    if ($d && $d->format('Y-m-d') === $t && $t <= date('Y-m-d') && $t >= '2000-01-01') {
        $tanggal = $t;
    }

    return [
        'tanggal'    => $tanggal,
        'nomor_nota' => mb_substr(normalize_space((string)($data['nomor_nota'] ?? '')), 0, 100) ?: null,
        'pihak'      => mb_substr(normalize_space((string)($data['pihak'] ?? '')), 0, 255) ?: null,
        'catatan'    => mb_substr(normalize_space((string)($data['catatan'] ?? '')), 0, 300) ?: null,
        'items'      => $items,
    ];
}
