<?php
declare(strict_types=1);

/**
 * Batas percobaan password otorisasi (tambah akun / lupa password).
 * Dicatat di database per alamat IP, jadi menghapus cookie tidak mereset hitungan.
 * Kalau tabel percobaan_otorisasi belum dibuat, otomatis memakai hitungan per sesi.
 */

const OTOR_BATAS_IP    = 5;    // salah 5 kali dari satu IP -> tunggu
const OTOR_MENIT_IP    = 10;
const OTOR_BATAS_TOTAL = 30;   // salah 30 kali dari semua IP dalam 1 jam -> tunggu
const OTOR_MENIT_TOTAL = 60;

/** Mengembalikan sisa menit terkunci, atau 0 kalau boleh mencoba. */
function otor_sisa_kunci(): int
{
    try {
        $ip = client_ip();
        $n = (int)db_value("SELECT COUNT(*) FROM percobaan_otorisasi WHERE ip = ? AND created_at > now() - interval '" . OTOR_MENIT_IP . " minutes'", [$ip]);
        if ($n >= OTOR_BATAS_IP) {
            $tertua = db_value("SELECT EXTRACT(EPOCH FROM (min(created_at) + interval '" . OTOR_MENIT_IP . " minutes' - now())) FROM percobaan_otorisasi WHERE ip = ? AND created_at > now() - interval '" . OTOR_MENIT_IP . " minutes'", [$ip]);
            return max(1, (int)ceil(((float)$tertua) / 60));
        }
        $total = (int)db_value("SELECT COUNT(*) FROM percobaan_otorisasi WHERE created_at > now() - interval '" . OTOR_MENIT_TOTAL . " minutes'");
        if ($total >= OTOR_BATAS_TOTAL) {
            return OTOR_MENIT_TOTAL;
        }
        return 0;
    } catch (Throwable $e) {
        $kunci = (int)($_SESSION['akun_kunci'] ?? 0);
        return $kunci > time() ? (int)ceil(($kunci - time()) / 60) : 0;
    }
}

function otor_catat_gagal(): void
{
    try {
        db_exec('INSERT INTO percobaan_otorisasi (ip) VALUES (?)', [client_ip()]);
        db_exec("DELETE FROM percobaan_otorisasi WHERE created_at < now() - interval '1 day'");
    } catch (Throwable $e) {
        $_SESSION['akun_gagal'] = ($_SESSION['akun_gagal'] ?? 0) + 1;
        if ($_SESSION['akun_gagal'] >= OTOR_BATAS_IP) {
            $_SESSION['akun_kunci'] = time() + OTOR_MENIT_IP * 60;
            $_SESSION['akun_gagal'] = 0;
        }
    }
}

function otor_bersihkan(): void
{
    try {
        db_exec('DELETE FROM percobaan_otorisasi WHERE ip = ?', [client_ip()]);
    } catch (Throwable $e) {}
    unset($_SESSION['akun_gagal'], $_SESSION['akun_kunci']);
}
