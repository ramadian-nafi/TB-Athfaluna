<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Cetak Laporan';
$active = 'laporan';
date_default_timezone_set('Asia/Jakarta');

// Tanggal awal: tanggal 1 bulan ini, tanggal akhir: hari ini
$lapAwal  = date('Y-m-01');
$lapAkhir = date('Y-m-d');

require_once __DIR__ . '/includes/layout_top.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&display=swap" rel="stylesheet">
<style>
        /* Latar krem dan hiasan, sama seperti dashboard */
    .content { position: relative; background: #fff7ec; }
    .lap-hias { position: absolute; pointer-events: none; z-index: 0; }
    .lap-hias-1 { top: 0; right: 0; width: 200px; height: 200px; background: radial-gradient(circle at 100% 0, #fdba74 0, #fdba74 38%, transparent 39%); opacity: .55; }
    .lap-hias-2 { right: 0; bottom: 0; width: 240px; height: 150px; background: radial-gradient(circle at 100% 100%, #f97316 0, #f97316 40%, transparent 41%); opacity: .85; }
    .lap-hias-3 { display: none; }
    .lap-susunan { position: relative; z-index: 1; display: flex; align-items: flex-start; gap: 32px; }
    .lap-susunan .lap-card { flex: 0 1 640px; width: 100%; }
    .lap-ilustrasi { flex: 0 0 320px; margin-top: -10px; }
    @media (max-width: 1100px) { .lap-ilustrasi { display: none; } }
    .lap-card { position: relative; z-index: 1; background: #fff; padding: 24px 28px; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); max-width: 640px; }
    .lap-card h2 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; }
    .lap-card p { font-size: 13px; color: #64748b; margin: 0 0 20px 0; }
    .lap-baris { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
    .lap-grup label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; }
    .lap-input { width: 100%; height: 42px; box-sizing: border-box; padding: 0 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; color: #0f172a; background: #fff; }
    .lap-input:focus { outline: none; border-color: #f97316; }
    .lap-info { font-size: 12px; color: #94a3b8; margin: -8px 0 18px 0; }

    .lap-jenis { border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; }
    .lap-jenis-judul { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 10px; }
    .lap-pilihan { display: flex; align-items: center; gap: 10px; padding: 8px 0; font-size: 14px; color: #0f172a; cursor: pointer; }
    .lap-pilihan input { accent-color: #f97316; width: 16px; height: 16px; }
    .lap-pilihan small { color: #94a3b8; font-size: 12px; }

    .lap-btn { width: 100%; height: 44px; background: #f97316; color: #fff; border: none; border-radius: 10px; font-weight: 700; font-size: 15px; cursor: pointer; }
    .lap-btn:hover { background: #ea580c; }
</style>

<div class="lap-hias lap-hias-1"></div>
<div class="lap-hias lap-hias-2"></div>
<div class="lap-hias lap-hias-3"></div>

<div class="lap-susunan">
<div class="lap-card">
    <h2>Cetak Laporan</h2>
    <p>Atur periode dan jenis laporan yang ingin dicetak.</p>

    <form method="get" action="laporan-cetak.php">
        <div class="lap-baris">
            <div class="lap-grup">
                <label>Tanggal Awal</label>
                <input type="date" name="awal" id="lapAwal" class="lap-input" value="<?= e($lapAwal) ?>">
            </div>
            <div class="lap-grup">
                <label>Tanggal Akhir</label>
                <input type="date" name="akhir" id="lapAkhir" class="lap-input" value="<?= e($lapAkhir) ?>">
            </div>
        </div>

        <div class="lap-info" id="lapInfo"></div>

        <div class="lap-jenis">
            <div class="lap-jenis-judul">Jenis Laporan</div>
            <label class="lap-pilihan"><input type="radio" name="jenis" value="stok" checked> Laporan Stok Barang <small>(kondisi stok saat ini)</small></label>
            <label class="lap-pilihan"><input type="radio" name="jenis" value="masuk"> Laporan Barang Masuk</label>
            <label class="lap-pilihan"><input type="radio" name="jenis" value="keluar"> Laporan Barang Keluar</label>
            <label class="lap-pilihan"><input type="radio" name="jenis" value="distributor"> Laporan Distributor <small>(semua distributor)</small></label>
        </div>

        <button type="submit" class="lap-btn"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;margin-right:8px;"><path d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a2 2 0 012-2h14a2 2 0 012 2v6a1 1 0 01-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>Cetak Laporan</button>
    </form>
</div>
    <div class="lap-ilustrasi" aria-hidden="true">
        <svg viewBox="0 0 320 380" width="100%" fill="none">
            <!-- bentuk latar -->
            <path d="M120 120c20-40 90-55 130-20 40 36 40 95 5 140-35 45-110 60-150 25-40-34-5-105 15-145z" fill="#fdba74" opacity=".75"/>
            <path d="M200 70c30-12 80 5 90 45 8 32-20 60-55 62-35 2-60-25-55-60 2-20 8-38 20-47z" fill="#f97316" opacity=".9"/>
            <path d="M215 235c35-25 85-5 90 35 4 35-30 70-70 65-40-5-65-45-45-80 5-9 15-15 25-20z" fill="#b9e0db"/>
            <path d="M20 250c-10-35 15-65 45-60 30 5 35 45 20 75-15 28-55 30-65-15z" fill="#b9e0db" opacity=".8"/>
            <!-- titik -->
            <g fill="#f97316"><circle cx="262" cy="30" r="3"/><circle cx="282" cy="30" r="3"/><circle cx="302" cy="30" r="3"/><circle cx="262" cy="50" r="3"/><circle cx="282" cy="50" r="3"/><circle cx="302" cy="50" r="3"/><circle cx="262" cy="70" r="3"/><circle cx="282" cy="70" r="3"/><circle cx="302" cy="70" r="3"/></g>
            <!-- tulisan -->
            <g transform="rotate(-8 90 60)" fill="#1e4e8c" font-family="Caveat, 'Segoe Script', cursive" font-size="26" font-weight="700">
                <text x="40" y="40">Laporan</text>
                <text x="48" y="72">Lebih Mudah</text>
                <text x="70" y="104">&amp; Cepat !</text>
            </g>
            <!-- papan klip -->
            <rect x="38" y="150" width="150" height="190" rx="12" fill="#fff" stroke="#1e4e8c" stroke-width="6"/>
            <rect x="78" y="136" width="70" height="28" rx="8" fill="#1e4e8c"/>
            <circle cx="113" cy="147" r="5" fill="#fff"/>
            <g stroke="#1e4e8c" stroke-width="4" stroke-linecap="round">
                <path d="M58 190h50M58 208h50M58 226h50M58 244h50"/>
                <path d="M130 190h35"/>
            </g>
            <g>
                <rect x="124" y="205" width="14" height="38" rx="7" fill="#1e4e8c"/>
                <rect x="144" y="215" width="14" height="28" rx="7" fill="#f97316"/>
                <rect x="164" y="198" width="14" height="45" rx="7" fill="#60a5fa"/>
            </g>
            <g fill="#f97316"><rect x="56" y="268" width="14" height="14" rx="4"/><rect x="56" y="296" width="14" height="14" rx="4"/></g>
            <g stroke="#1e4e8c" stroke-width="4" stroke-linecap="round"><path d="M82 275h70M82 303h70"/></g>
            <!-- printer -->
            <rect x="120" y="262" width="168" height="84" rx="12" fill="#1e4e8c"/>
            <rect x="134" y="278" width="140" height="14" rx="5" fill="#173a6b"/>
            <rect x="140" y="300" width="128" height="46" rx="6" fill="#2563a8"/>
            <path d="M160 262l12-34h72l12 34z" fill="#4b5563"/>
            <rect x="178" y="214" width="60" height="22" rx="4" fill="#f97316" transform="rotate(-14 208 225)"/>
            <circle cx="268" cy="322" r="5" fill="#f97316"/>
        </svg>
    </div>
</div>

<script>
    // Tanggal selalu bisa dipilih; keterangan menyesuaikan jenis laporan
    var lapRadio = document.querySelectorAll('input[name="jenis"]');
    function aturKeterangan() {
        var jenis = document.querySelector('input[name="jenis"]:checked').value;
        var pakaiTanggal = (jenis === 'masuk' || jenis === 'keluar');
        document.getElementById('lapInfo').textContent = pakaiTanggal
            ? 'Laporan akan menampilkan transaksi pada periode ini.'
            : 'Periode hanya dipakai untuk laporan barang masuk dan keluar.';
    }
    for (var i = 0; i < lapRadio.length; i++) {
        lapRadio[i].addEventListener('change', aturKeterangan);
    }
    aturKeterangan();
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>