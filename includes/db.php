<?php
declare(strict_types=1);

/** Koneksi PDO tunggal ke Supabase (PostgreSQL), prepared statement asli, mode exception. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = config('db');
    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
        $c['host'], $c['port'], $c['name'], $c['sslmode'] ?? 'require'
    );
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // Catatan: tidak perlu "SET TIME ZONE" (hemat 1 bolak-balik ke server). Kolom waktu di database
    // sudah memakai zona Asia/Jakarta lewat DEFAULT, dan PHP mengirim waktu Jakarta apa adanya.
    return $pdo;
}

/**
 * PostgreSQL mengembalikan nama kolom huruf kecil (productid), sedangkan kode lama
 * memakai $row['ProductID']. Fungsi ini mengembalikan nama kolom ke bentuk aslinya.
 */
function db_fix_keys(array $row): array
{
    static $map = null;
    if ($map === null) {
        $names = [
            'ProductID', 'ProductName', 'CategoryID', 'CategoryName', 'SupplierID', 'SupplierName',
            'Phone', 'Address', 'City', 'Unit', 'Price', 'Margin',
            'MasukID', 'KeluarID', 'NoNota', 'TanggalMasuk', 'TanggalKeluar', 'Tujuan', 'Jumlah',
        ];
        $map = [];
        foreach ($names as $n) {
            $map[strtolower($n)] = $n;
        }
    }
    $out = [];
    foreach ($row as $k => $v) {
        $out[$map[$k] ?? $k] = $v;
    }
    return $out;
}

function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return array_map('db_fix_keys', $st->fetchAll());
}

function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row === false ? null : db_fix_keys($row);
}

function db_value(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}
