<?php
declare(strict_types=1);

/**
 * Pendukung fitur Scan Nota: mencocokkan nama hasil bacaan AI dengan data di database,
 * dan menyimpan hasil yang sudah dicek pengguna.
 */

// ---------------------------------------------------------------------------
// Pencocokan nama
// ---------------------------------------------------------------------------

/** Huruf kecil, simbol jadi spasi, angka dan huruf dipisah: "Luby 12W" -> "luby 12 w". */
function ns_norm(string $s): string
{
    $s = mb_strtolower($s);
    $s = (string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);
    $s = (string)preg_replace('/(?<=\d)(?=\p{L})|(?<=\p{L})(?=\d)/u', ' ', $s);
    $s = trim((string)preg_replace('/\s+/u', ' ', $s));
    // Penulisan satuan yang berbeda tapi artinya sama: "15 watt" = "15w"
    static $sinonim = ['watt' => 'w', 'kilogram' => 'kg', 'kilo' => 'kg', 'liter' => 'ltr', 'lembar' => 'lbr',
                       'batang' => 'btg', 'meter' => 'm', 'buah' => 'pcs', 'biji' => 'pcs'];
    $kata = explode(' ', $s);
    foreach ($kata as $i => $k) {
        if (isset($sinonim[$k])) { $kata[$i] = $sinonim[$k]; }
    }
    return implode(' ', $kata);
}

/** @return string[] */
function ns_tokens(string $norm): array
{
    return $norm === '' ? [] : array_values(array_unique(explode(' ', $norm)));
}

/** Dua kata dianggap sama kalau identik, atau beda 1 huruf pada kata yang cukup panjang (salah baca). */
function ns_kata_sama(string $a, string $b): bool
{
    if ($a === $b) { return true; }
    if (ctype_digit($a) || ctype_digit($b)) { return false; } // angka harus persis
    if (strlen($a) < 5 || strlen($b) < 5) { return false; }
    return levenshtein($a, $b) <= 1;
}

/**
 * Nilai 0..1: seberapa mirip dua nama barang. Angka ukuran/watt yang beda menurunkan nilai.
 * $bobot: kata => bobot. Kata umum di katalog ("lampu", "w") bobotnya kecil, kata pembeda (merek) besar.
 */
function ns_skor(string $a, string $b, array $bobot = []): float
{
    $na = ns_norm($a);
    $nb = ns_norm($b);
    if ($na === '' || $nb === '') { return 0.0; }
    if ($na === $nb) { return 1.0; }
    if (str_replace(' ', '', $na) === str_replace(' ', '', $nb)) { return 0.98; }

    $ta = ns_tokens($na);
    $tb = ns_tokens($nb);
    $w = function (string $k) use ($bobot): float { return $bobot[$k] ?? 1.0; };

    // Hitung bobot kata yang cocok (satu kata hanya dipakai sekali)
    $pakai = [];
    $bobotCocok = 0.0;
    $cocok = 0;
    $tidakCocokA = [];
    foreach ($ta as $x) {
        $ketemu = false;
        foreach ($tb as $j => $y) {
            if (!isset($pakai[$j]) && ns_kata_sama($x, $y)) {
                $pakai[$j] = true;
                $bobotCocok += max($w($x), $w($y));
                $cocok++;
                $ketemu = true;
                break;
            }
        }
        if (!$ketemu) { $tidakCocokA[] = $x; }
    }
    $bobotA = array_sum(array_map($w, $ta));
    $bobotB = array_sum(array_map($w, $tb));
    $dice = $bobotCocok * 2 / max(0.0001, $bobotA + $bobotB);
    $minTok = min(count($ta), count($tb));
    $contain = $bobotCocok / max(0.0001, min($bobotA, $bobotB));

    $maks = max(strlen($na), strlen($nb));
    $lev = $maks <= 255 ? 1 - (levenshtein(substr($na, 0, 255), substr($nb, 0, 255)) / $maks) : 0.0;

    $skor = 0.65 * $dice + 0.35 * max(0.0, $lev);

    // Semua kata pada nama yang lebih pendek ada di nama yang lebih panjang
    // (contoh: "luby 12w" vs "lampu luby 12w"), cukup mirip untuk disarankan.
    if ($minTok >= 2 && $cocok === $minTok) {
        $skor = max($skor, 0.9);
    }

    // Angka (ukuran, watt, tipe) harus sama. Kalau beda, kemungkinan besar barang lain.
    $angkaA = array_values(array_filter($ta, 'ctype_digit'));
    $angkaB = array_values(array_filter($tb, 'ctype_digit'));
    sort($angkaA);
    sort($angkaB);
    if ($angkaA !== $angkaB) {
        $skor *= 0.55;
    }

    // Kata pembeda (merek/tipe yang dikenal di katalog) pada nota tidak ada di barang ini:
    // kemungkinan besar barang lain ("philips 15w" bukan "bestilife 15w").
    foreach ($tidakCocokA as $x) {
        if (!ctype_digit($x) && isset($bobot[$x]) && $bobot[$x] >= 1.5) { $skor *= 0.7; break; }
    }
    return min(1.0, $skor);
}

/**
 * Cari kandidat terbaik dari daftar [['id'=>..,'nama'=>..],...].
 * status: 'cocok' (yakin), 'mirip' (perlu dicek), 'baru' (tidak ada yang mirip)
 */
function ns_cocokkan(string $nama, array $daftar, int $maxAlt = 3): array
{
    // Bobot kata: makin jarang muncul di katalog, makin menentukan (merek lebih penting daripada "lampu")
    static $cacheKunci = null, $bobot = [];
    $kunci = md5(json_encode(array_column($daftar, 'nama')));
    if ($cacheKunci !== $kunci) {
        $cacheKunci = $kunci;
        $df = [];
        foreach ($daftar as $d) {
            foreach (ns_tokens(ns_norm((string)$d['nama'])) as $t) { $df[$t] = ($df[$t] ?? 0) + 1; }
        }
        $n = max(1, count($daftar));
        $bobot = [];
        foreach ($df as $t => $c) { $bobot[$t] = 0.3 + log(($n + 1) / ($c + 0.5)) ; }
    }

    $hasil = [];
    foreach ($daftar as $d) {
        $s = ns_skor($nama, (string)$d['nama'], $bobot);
        if ($s > 0.3) {
            $hasil[] = ['id' => (int)$d['id'], 'nama' => (string)$d['nama'], 'skor' => round($s, 3)];
        }
    }
    usort($hasil, function ($x, $y) { return $y['skor'] <=> $x['skor']; });

    $terbaik = $hasil[0] ?? null;
    $status = 'baru';
    if ($terbaik) {
        if ($terbaik['skor'] >= 0.88) { $status = 'cocok'; }
        elseif ($terbaik['skor'] >= 0.5) { $status = 'mirip'; }
        // Dua barang sama-sama mirip: jangan terlalu yakin, minta pengguna memilih
        if ($status === 'cocok' && $terbaik['skor'] < 1.0 && isset($hasil[1]) && $hasil[1]['skor'] >= $terbaik['skor'] - 0.05) {
            $status = 'mirip';
        }
    }
    return [
        'status' => $status,
        'id'     => $status === 'baru' ? 0 : $terbaik['id'],
        'skor'   => $terbaik['skor'] ?? 0.0,
        'alt'    => array_slice($hasil, 0, $maxAlt),
    ];
}

// ---------------------------------------------------------------------------
// Data pendukung untuk layar review
// ---------------------------------------------------------------------------

function ns_daftar_barang(): array
{
    $rows = db_all("SELECT p.ProductID, p.ProductName, p.Unit, COALESCE(sb.Stok, 0) AS stok
                    FROM products p
                    LEFT JOIN stok_barang sb ON sb.ProductID = p.ProductID
                    ORDER BY p.ProductName");
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id'     => (int)$r['ProductID'],
            'nama'   => (string)$r['ProductName'],
            'satuan' => (string)($r['Unit'] ?? ''),
            'stok'   => (int)$r['stok'],
        ];
    }
    return $out;
}

function ns_daftar_distributor(): array
{
    $out = [];
    foreach (db_all("SELECT SupplierID, SupplierName FROM suppliers ORDER BY SupplierName") as $r) {
        $out[] = ['id' => (int)$r['SupplierID'], 'nama' => (string)$r['SupplierName']];
    }
    return $out;
}

function ns_daftar_kategori(): array
{
    $out = [];
    foreach (db_all("SELECT CategoryID, CategoryName FROM categories ORDER BY CategoryName") as $r) {
        $out[] = ['id' => (int)$r['CategoryID'], 'nama' => (string)$r['CategoryName']];
    }
    return $out;
}

/**
 * Cek apakah foto / nomor nota ini pernah disimpan. Tabel nota_scan bersifat opsional:
 * kalau migrasinya belum dijalankan, pengecekan dilewati tanpa error.
 */
function ns_cek_duplikat(string $jenis, string $hash, ?string $nomor): ?array
{
    try {
        $r = db_one("SELECT created_at, nomor_nota, jumlah_item FROM nota_scan WHERE jenis = ? AND file_hash = ? LIMIT 1", [$jenis, $hash]);
        if ($r) {
            return ['alasan' => 'foto', 'waktu' => (string)$r['created_at'], 'jumlah' => (int)$r['jumlah_item']];
        }
        if ($nomor !== null && $nomor !== '') {
            $r = db_one("SELECT created_at, jumlah_item FROM nota_scan WHERE jenis = ? AND lower(nomor_nota) = lower(?) ORDER BY id DESC LIMIT 1", [$jenis, $nomor]);
            if ($r) {
                return ['alasan' => 'nomor', 'waktu' => (string)$r['created_at'], 'jumlah' => (int)$r['jumlah_item']];
            }
        }
    } catch (Throwable $e) {
        // tabel belum ada: abaikan
    }
    return null;
}

// ---------------------------------------------------------------------------
// Menyimpan hasil review
// ---------------------------------------------------------------------------

class NotaScanError extends RuntimeException {}

function ns_int($v, int $min, int $max, string $pesan): int
{
    if (is_string($v)) { $v = trim($v); }
    if (!is_numeric($v) || (float)$v != floor((float)$v)) { throw new NotaScanError($pesan); }
    $n = (int)$v;
    if ($n < $min || $n > $max) { throw new NotaScanError($pesan); }
    return $n;
}

function ns_teks($v, int $maxLen, string $pesanKosong): string
{
    $s = mb_substr(normalize_space(is_scalar($v) ? (string)$v : ''), 0, $maxLen);
    if ($s === '') { throw new NotaScanError($pesanKosong); }
    return $s;
}

/** Nomor nota otomatis berikutnya yang belum dipakai, sama seperti pada form manual (BM001 / BK001). */
function ns_nomor_berikut(string $prefix, string $tabel, string $kolomId, int &$cursor): string
{
    if ($cursor === 0) {
        $cursor = (int)db_value("SELECT COALESCE(MAX($kolomId), 0) FROM $tabel");
    }
    do {
        $cursor++;
        $nota = $prefix . str_pad((string)$cursor, 3, '0', STR_PAD_LEFT);
    } while ((int)db_value("SELECT COUNT(*) FROM $tabel WHERE NoNota = ?", [$nota]) > 0);
    return $nota;
}

/**
 * Simpan semua baris yang sudah dicek. Semuanya dalam satu transaksi: kalau ada yang gagal,
 * tidak ada data yang masuk setengah-setengah.
 *
 * $p = [
 *   'jenis' => 'masuk'|'keluar', 'tanggal' => 'YYYY-MM-DD',
 *   'distributor' => ['mode'=>'ada','id'=>1] | ['mode'=>'baru','nama'=>'..']   (masuk)
 *   'tujuan' => '..'                                                           (keluar)
 *   'items' => [ ['barang'=>['mode'=>'ada','id'=>5] | ['mode'=>'baru','nama','kategori','satuan','harga','margin'], 'jumlah'=>3], ... ]
 * ]
 * @return array{jumlah:int, baru:int}
 */
function ns_simpan(array $p, ?array $admin, ?string $hash, ?string $nomorNota): array
{
    $jenis = $p['jenis'] ?? '';
    if (!in_array($jenis, ['masuk', 'keluar'], true)) {
        throw new NotaScanError('Jenis nota tidak valid.');
    }
    $tanggal = (string)($p['tanggal'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal) { throw new NotaScanError('Tanggal tidak valid.'); }
    if ($tanggal > date('Y-m-d')) { throw new NotaScanError('Tanggal tidak boleh melewati hari ini.'); }

    $items = $p['items'] ?? null;
    if (!is_array($items) || count($items) === 0) { throw new NotaScanError('Belum ada barang yang dipilih.'); }
    if (count($items) > 100) { throw new NotaScanError('Terlalu banyak barang dalam satu nota (maksimal 100).'); }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Kunci tabel supaya nomor ID / nomor nota tidak bentrok kalau ada yang menyimpan bersamaan
        $pdo->exec("LOCK TABLE products, suppliers, categories, barang_masuk, barang_keluar IN SHARE ROW EXCLUSIVE MODE");

        // ---- Distributor (barang masuk) / tujuan (barang keluar) ----
        $supplierId = 0;
        $tujuan = '';
        if ($jenis === 'masuk') {
            $dist = $p['distributor'] ?? [];
            if (($dist['mode'] ?? '') === 'ada') {
                $supplierId = ns_int($dist['id'] ?? 0, 1, PHP_INT_MAX, 'Pilih distributor terlebih dahulu.');
                if ((int)db_value("SELECT COUNT(*) FROM suppliers WHERE SupplierID = ?", [$supplierId]) === 0) {
                    throw new NotaScanError('Distributor yang dipilih tidak ditemukan.');
                }
            } elseif (($dist['mode'] ?? '') === 'baru') {
                $namaDist = ns_teks($dist['nama'] ?? '', 255, 'Nama distributor baru wajib diisi.');
                $ada = db_value("SELECT SupplierID FROM suppliers WHERE lower(SupplierName) = lower(?) LIMIT 1", [$namaDist]);
                if ($ada) {
                    $supplierId = (int)$ada;
                } else {
                    $supplierId = (int)db_value("SELECT COALESCE(MAX(SupplierID), 0) + 1 FROM suppliers");
                    db_exec("INSERT INTO suppliers (SupplierID, SupplierName) VALUES (?, ?)", [$supplierId, $namaDist]);
                }
            } else {
                throw new NotaScanError('Pilih distributor terlebih dahulu.');
            }
        } else {
            $tujuan = ns_teks($p['tujuan'] ?? '', 255, 'Tujuan wajib diisi.');
        }

        // ---- Barang ----
        $baruDibuat = [];   // nama ternormalisasi => ProductID, supaya nama sama dalam satu nota tidak jadi dobel
        $jumlahBaru = 0;
        $cursor = 0;
        $prefix = $jenis === 'masuk' ? 'BM' : 'BK';
        $tabel  = $jenis === 'masuk' ? 'barang_masuk' : 'barang_keluar';
        $kolomId = $jenis === 'masuk' ? 'MasukID' : 'KeluarID';

        foreach ($items as $no => $it) {
            $baris = 'Baris ' . ($no + 1) . ': ';
            if (!is_array($it)) { throw new NotaScanError($baris . 'data tidak valid.'); }
            try {
                $jumlah = ns_int($it['jumlah'] ?? 0, 1, 1000000, 'jumlah harus angka bulat lebih dari 0.');
                $b = $it['barang'] ?? [];

                if (($b['mode'] ?? '') === 'ada') {
                    $productId = ns_int($b['id'] ?? 0, 1, PHP_INT_MAX, 'pilih barang terlebih dahulu.');
                    if ((int)db_value("SELECT COUNT(*) FROM products WHERE ProductID = ?", [$productId]) === 0) {
                        throw new NotaScanError('barang yang dipilih tidak ditemukan.');
                    }
                } elseif (($b['mode'] ?? '') === 'baru') {
                    $namaBaru = ns_teks($b['nama'] ?? '', 255, 'nama barang baru wajib diisi.');
                    $kunci = ns_norm($namaBaru);

                    if (isset($baruDibuat[$kunci])) {
                        $productId = $baruDibuat[$kunci];
                    } else {
                        $ada = db_value("SELECT ProductID FROM products WHERE lower(ProductName) = lower(?) LIMIT 1", [$namaBaru]);
                        if ($ada) {
                            $productId = (int)$ada; // nama persis sama sudah ada: pakai yang lama
                        } else {
                            $kategori = ns_int($b['kategori'] ?? 0, 1, PHP_INT_MAX, 'pilih kategori untuk barang baru.');
                            if ((int)db_value("SELECT COUNT(*) FROM categories WHERE CategoryID = ?", [$kategori]) === 0) {
                                throw new NotaScanError('kategori tidak ditemukan.');
                            }
                            $satuan = ns_teks($b['satuan'] ?? '', 50, 'satuan barang baru wajib diisi.');
                            $harga = $b['harga'] ?? '';
                            if (!is_numeric($harga) || (float)$harga <= 0 || (float)$harga > 9999999999) {
                                throw new NotaScanError($jenis === 'masuk' ? 'harga beli barang baru wajib diisi.' : 'harga jual barang baru wajib diisi.');
                            }
                            $harga = round((float)$harga, 2);

                            if ($jenis === 'masuk') {
                                $margin = $b['margin'] ?? 20;
                                if (!is_numeric($margin) || (float)$margin < 0 || (float)$margin > 1000) {
                                    throw new NotaScanError('margin tidak valid.');
                                }
                                $margin = round((float)$margin, 4);
                                $beliKosong = 'false';
                                $supBarang = $supplierId;
                            } else {
                                // Barang keluar tanpa harga beli: harga dari nota dipakai sebagai harga jual (margin 0),
                                // sama seperti pilihan "harga beli kosong" di form Data Barang.
                                $margin = 0.0;
                                $beliKosong = 'true';
                                $supBarang = null;
                            }

                            $productId = (int)db_value("SELECT COALESCE(MAX(ProductID), 0) + 1 FROM products");
                            db_exec(
                                "INSERT INTO products (ProductID, ProductName, CategoryID, SupplierID, Unit, Price, Margin, beli_kosong) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                                [$productId, $namaBaru, $kategori, $supBarang, $satuan, $harga, $margin, $beliKosong]
                            );
                            $jumlahBaru++;
                        }
                        $baruDibuat[$kunci] = $productId;
                    }
                } else {
                    throw new NotaScanError('pilih barang terlebih dahulu.');
                }
            } catch (NotaScanError $e) {
                throw new NotaScanError($baris . $e->getMessage());
            }

            // Barang keluar tidak boleh membuat stok minus (barang baru dari nota ini dikecualikan,
            // karena memang belum punya catatan masuk). Baris sebelumnya di nota ini sudah terhitung.
            if ($jenis === 'keluar' && !in_array($productId, $baruDibuat, true)) {
                $tersedia = stok_sekarang($productId);
                if ($jumlah > $tersedia) {
                    $namaBrg = (string)db_value("SELECT ProductName FROM products WHERE ProductID = ?", [$productId]);
                    throw new NotaScanError($baris . 'stok "' . $namaBrg . '" tidak cukup (tersedia ' . $tersedia . ').');
                }
            }

            $nota = ns_nomor_berikut($prefix, $tabel, $kolomId, $cursor);
            if ($jenis === 'masuk') {
                db_exec("INSERT INTO barang_masuk (NoNota, TanggalMasuk, ProductID, SupplierID, Jumlah) VALUES (?, ?, ?, ?, ?)",
                    [$nota, $tanggal, $productId, $supplierId, $jumlah]);
            } else {
                db_exec("INSERT INTO barang_keluar (NoNota, TanggalKeluar, ProductID, Tujuan, Jumlah) VALUES (?, ?, ?, ?, ?)",
                    [$nota, $tanggal, $productId, $tujuan, $jumlah]);
            }
        }

        // Catat foto yang sudah diproses (opsional, untuk peringatan nota ganda)
        if ($hash !== null) {
            try {
                $pdo->exec("SAVEPOINT sp_nota_scan");
                db_exec("INSERT INTO nota_scan (jenis, file_hash, nomor_nota, jumlah_item, admin_name) VALUES (?, ?, ?, ?, ?) ON CONFLICT (jenis, file_hash) DO NOTHING",
                    [$jenis, $hash, $nomorNota, count($items), (string)($admin['name'] ?? '')]);
                $pdo->exec("RELEASE SAVEPOINT sp_nota_scan");
            } catch (Throwable $e) {
                $pdo->exec("ROLLBACK TO SAVEPOINT sp_nota_scan"); // tabel belum dibuat: lewati saja
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }

    log_activity('scan_nota', 'Scan nota barang ' . $jenis . ': ' . count($items) . ' baris' . ($jumlahBaru ? ", $jumlahBaru barang baru" : ''), $tabel, null, $admin);
    return ['jumlah' => count($items), 'baru' => $jumlahBaru];
}
