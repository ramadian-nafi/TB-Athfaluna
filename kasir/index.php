<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$kasir = require_kasir();
$appName = 'Toko Bangunan Athfaluna';

// ---- Daftar barang (dengan stok & harga jual) untuk dipilih kasir ----
$kBarang = [];
foreach (db_all("SELECT p.ProductID, p.ProductName, p.Unit, p.Price, p.Margin, c.CategoryName, COALESCE(sb.Stok, 0) AS stok
                 FROM products p
                 LEFT JOIN categories c ON c.CategoryID = p.CategoryID
                 LEFT JOIN stok_barang sb ON sb.ProductID = p.ProductID
                 ORDER BY p.ProductName") as $r) {
    $kBarang[] = [
        'id'    => (int)$r['ProductID'],
        'kode'  => 'BRG' . str_pad((string)$r['ProductID'], 3, '0', STR_PAD_LEFT),
        'nama'  => $r['ProductName'],
        'kat'   => $r['CategoryName'] ?? '',
        'satuan'=> $r['Unit'] ?? '',
        'harga' => round((float)$r['Price'] * (1 + ((float)$r['Margin'] / 100))),
        'stok'  => (int)$r['stok'],
    ];
}
$kAdmin = ($kasir['role'] === 'admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kasir · <?= e($appName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
    body { background: #fff7ec; color: #0f172a; height: 100vh; display: flex; flex-direction: column; overflow: hidden; }
    .atas { background: #1a2542; color: #fff; padding: 10px 20px; display: flex; align-items: center; gap: 14px; flex-shrink: 0; }
    .atas h1 { font-size: 17px; font-weight: 700; } .atas h1 span { color: #f97316; }
    .atas .kanan { margin-left: auto; display: flex; align-items: center; gap: 8px; font-size: 13px; flex-wrap: wrap; justify-content: flex-end; }
    .atas .kanan a { color: #fff; text-decoration: none; padding: 7px 12px; border-radius: 8px; background: rgba(255,255,255,.1); font-weight: 500; }
    .atas .kanan a:hover { background: rgba(255,255,255,.2); }
    .atas .siapa { opacity: .85; margin-right: 6px; }

    .badan { flex: 1; display: grid; grid-template-columns: minmax(0, 1fr) 420px; gap: 16px; padding: 16px; min-height: 0; }
    .kiri, .kanan-panel { background: #fff; border-radius: 14px; box-shadow: 0 4px 14px rgba(0,0,0,.05); display: flex; flex-direction: column; min-height: 0; }
    .kiri { padding: 16px; }
    .cari-baris { display: flex; gap: 10px; margin-bottom: 12px; }
    .cari-baris input { flex: 1; height: 44px; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0 14px; font-size: 15px; outline: none; }
    .cari-baris input:focus { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,.12); }
    .tab { display: flex; gap: 6px; }
    .tab button { height: 44px; padding: 0 18px; border: 1px solid #e2e8f0; background: #fff; border-radius: 10px; font-weight: 600; font-size: 14px; cursor: pointer; color: #475569; }
    .tab button.aktif { background: #f97316; border-color: #f97316; color: #fff; }
    .daftar { flex: 1; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 10px; align-content: start; padding: 2px; }
    .kartu { text-align: left; background: #fff; border: 1px solid #f1e4d4; border-radius: 12px; padding: 12px; cursor: pointer; display: flex; flex-direction: column; gap: 4px; font-family: inherit; transition: .12s; }
    .kartu:hover { border-color: #f97316; box-shadow: 0 4px 12px rgba(249,115,22,.15); transform: translateY(-1px); }
    .kartu[disabled] { opacity: .45; cursor: not-allowed; transform: none; box-shadow: none; border-color: #f1e4d4; }
    .kartu .nama { font-weight: 600; font-size: 14px; line-height: 1.3; }
    .kartu .kode { font-size: 11px; color: #94a3b8; }
    .kartu .harga { font-weight: 700; color: #16a34a; font-size: 15px; margin-top: 4px; }
    .kartu .stok { font-size: 12px; color: #64748b; } .kartu .stok.habis { color: #ef4444; font-weight: 600; } .kartu .stok.tipis { color: #d97706; font-weight: 600; }
    .kosong { grid-column: 1 / -1; text-align: center; color: #64748b; padding: 40px 10px; }

    .kanan-panel { overflow: hidden; }
    .kanan-panel h2 { font-size: 16px; padding: 14px 16px; border-bottom: 1px solid #f1e4d4; display: flex; justify-content: space-between; align-items: center; }
    .kosongkan { background: none; border: none; color: #ef4444; font-size: 12px; font-weight: 600; cursor: pointer; font-family: inherit; }
    .keranjang { flex: 1; overflow-y: auto; padding: 6px 12px; }
    .baris { padding: 10px 4px; border-bottom: 1px solid #f8efe3; }
    .baris .n { font-size: 14px; font-weight: 600; display: flex; justify-content: space-between; gap: 8px; }
    .baris .n button { background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 18px; line-height: 1; }
    .baris .n button:hover { color: #ef4444; }
    .baris .u { display: flex; align-items: center; justify-content: space-between; margin-top: 6px; font-size: 13px; color: #64748b; }
    .qty { display: inline-flex; align-items: center; gap: 4px; }
    .qty button { width: 28px; height: 28px; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer; font-size: 16px; font-weight: 700; color: #475569; }
    .qty button:hover { border-color: #f97316; color: #f97316; }
    .qty input { width: 54px; height: 28px; text-align: center; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; font-weight: 600; }
    .sub { font-weight: 700; color: #0f172a; font-size: 14px; }
    .kosong-krj { white-space: pre-line; text-align: center; color: #94a3b8; padding: 50px 10px; font-size: 14px; }

    .bayar { border-top: 1px solid #f1e4d4; padding: 14px 16px; background: #fffaf5; }
    .total-baris { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 10px; }
    .total-baris span { color: #64748b; font-size: 14px; } .total-baris strong { font-size: 26px; color: #0f172a; }
    .bayar label { font-size: 12px; color: #64748b; font-weight: 600; }
    .bayar input { width: 100%; height: 46px; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0 14px; font-size: 20px; font-weight: 700; margin: 4px 0 8px; outline: none; text-align: right; }
    .bayar input:focus { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,.12); }
    .cepat { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; }
    .cepat button { padding: 6px 10px; border-radius: 8px; border: 1px solid #fed7aa; background: #fff7ed; color: #c2410c; font-weight: 600; font-size: 12px; cursor: pointer; font-family: inherit; }
    .cepat button:hover { background: #ffedd5; }
    .kembali-baris { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 10px; }
    .kembali-baris span { font-size: 14px; color: #64748b; } .kembali-baris strong { font-size: 20px; color: #16a34a; } .kembali-baris strong.kurang { color: #ef4444; }
    .proses { width: 100%; height: 52px; border: none; border-radius: 12px; background: #f97316; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; font-family: inherit; }
    .proses:hover:not([disabled]) { background: #ea580c; } .proses[disabled] { background: #cbd5e1; cursor: not-allowed; }
    .pesan { margin-top: 8px; font-size: 13px; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 8px 10px; border-radius: 8px; display: none; }

    .modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,.55); z-index: 50; align-items: center; justify-content: center; padding: 16px; }
    .modal.buka { display: flex; }
    .modal .kotak { background: #fff; border-radius: 16px; padding: 28px; width: 100%; max-width: 400px; text-align: center; }
    .modal .ceklis { width: 56px; height: 56px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: inline-flex; align-items: center; justify-content: center; font-size: 30px; margin-bottom: 8px; }
    .modal h3 { font-size: 20px; } .modal .nota { color: #64748b; font-size: 13px; margin-bottom: 14px; }
    .modal .rincian { text-align: left; background: #fffaf5; border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; font-size: 14px; }
    .modal .rincian div { display: flex; justify-content: space-between; padding: 3px 0; }
    .modal .rincian .besar { font-size: 20px; font-weight: 700; color: #16a34a; border-top: 1px dashed #e2c9a8; margin-top: 6px; padding-top: 8px; }
    .modal .aksi { display: flex; gap: 10px; }
    .modal .aksi button, .modal .aksi a { flex: 1; height: 46px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; font-family: inherit; border: none; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; }
    .btn-struk { background: #1a2542; color: #fff; } .btn-baru { background: #f97316; color: #fff; }

    @media (max-width: 900px) {
        body { height: auto; overflow: auto; }
        .badan { grid-template-columns: minmax(0, 1fr); padding: 10px; }
        .badan > * { min-width: 0; }
        .kiri { max-height: 60vh; }
        .atas { flex-wrap: wrap; padding: 10px 14px; }
        .atas .kanan { margin-left: 0; width: 100%; justify-content: flex-start; }
        .cari-baris { flex-wrap: wrap; }
        .cari-baris input { min-width: 0; font-size: 16px; }
    }
</style>
</head>
<body>
<div class="atas">
    <h1>Kasir <span>Athfaluna</span></h1>
    <div class="kanan">
        <span class="siapa"><?= e($kasir['name']) ?> (<?= $kAdmin ? 'Admin' : 'Kasir' ?>)</span>
        <a href="riwayat.php">Riwayat</a>
        <?php if ($kAdmin): ?><a href="../dashboard.php">Menu Admin</a><?php endif; ?>
        <a href="../logout.php">Keluar</a>
    </div>
</div>

<div class="badan">
    <section class="kiri">
        <div class="cari-baris">
            <input type="text" id="cari" placeholder="Cari nama atau kode barang... (tekan / )" autocomplete="off" autofocus>
        </div>
        <div class="daftar" id="daftar"></div>
    </section>

    <aside class="kanan-panel">
        <h2>Keranjang <button type="button" class="kosongkan" id="kosongkan">Kosongkan</button></h2>
        <div class="keranjang" id="keranjang"></div>
        <div class="bayar">
            <div class="total-baris"><span>Total</span><strong id="total">Rp 0</strong></div>
            <label for="uang">Uang diterima (tunai)</label>
            <input type="text" id="uang" inputmode="numeric" placeholder="0" autocomplete="off">
            <div class="cepat" id="cepat"></div>
            <div class="kembali-baris"><span id="kembaliLabel">Kembalian</span><strong id="kembali">Rp 0</strong></div>
            <button type="button" class="proses" id="proses" disabled>Proses Pembayaran</button>
            <div class="pesan" id="pesan"></div>
        </div>
    </aside>
</div>

<div class="modal" id="modal">
    <div class="kotak">
        <div class="ceklis">&#10003;</div>
        <h3>Transaksi Berhasil</h3>
        <div class="nota" id="mNota"></div>
        <div class="rincian">
            <div><span>Total</span><span id="mTotal"></span></div>
            <div><span>Dibayar</span><span id="mBayar"></span></div>
            <div class="besar"><span>Kembalian</span><span id="mKembali"></span></div>
        </div>
        <div class="aksi">
            <a class="btn-struk" id="mStruk" href="#" target="_blank" rel="noopener">Cetak Struk</a>
            <button type="button" class="btn-baru" id="mBaru">Transaksi Baru</button>
        </div>
    </div>
</div>

<script>
(function () {
    var BARANG = <?= json_encode($kBarang, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var CSRF   = <?= json_encode(csrf_token()) ?>;

    var cart = [];          // {jenis, id, nama, satuan, harga, qty, maks}
    var sedangProses = false;

    var $ = function (id) { return document.getElementById(id); };
    var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
    function el(tag, cls, teks) { var e = document.createElement(tag); if (cls) e.className = cls; if (teks !== undefined) e.textContent = teks; return e; }

    // ---------- Daftar barang ----------
    function gambarDaftar() {
        var q = $('cari').value.trim().toLowerCase();
        var box = $('daftar'); box.innerHTML = '';
        var n = 0;
        BARANG.forEach(function (it) {
            var cocok = !q || it.nama.toLowerCase().indexOf(q) !== -1 || (it.kode && it.kode.toLowerCase().indexOf(q) !== -1) || (it.kat && it.kat.toLowerCase().indexOf(q) !== -1);
            if (!cocok) return;
            n++;
            var b = el('button', 'kartu'); b.type = 'button';
            b.appendChild(el('div', 'nama', it.nama));
            b.appendChild(el('div', 'kode', it.kode + (it.kat ? ' · ' + it.kat : '')));
            b.appendChild(el('div', 'harga', rp(it.harga) + ' / ' + it.satuan));
            var st = el('div', 'stok' + (it.stok <= 0 ? ' habis' : (it.stok <= 5 ? ' tipis' : '')), it.stok <= 0 ? 'Stok habis' : 'Stok: ' + it.stok);
            b.appendChild(st);
            if (it.stok <= 0) b.disabled = true;
            b.addEventListener('click', function () { tambah('barang', it); });
            box.appendChild(b);
        });
        if (!n) box.appendChild(el('div', 'kosong', 'Barang tidak ditemukan.'));
    }

    // ---------- Keranjang ----------
    function tambah(jenis, it) {
        var ada = cart.filter(function (c) { return c.jenis === jenis && c.id === it.id; })[0];
        var maks = it.stok;
        if (ada) {
            if (ada.qty < ada.maks) ada.qty++;
            else tampilPesan('Stok "' + it.nama + '" hanya ' + it.stok + '.');
        } else {
            cart.push({ jenis: jenis, id: it.id, nama: it.nama, satuan: it.satuan, harga: it.harga, qty: 1, maks: maks });
        }
        gambarKeranjang();
    }
    function total() { return cart.reduce(function (s, c) { return s + c.harga * c.qty; }, 0); }
    function ubahQty(c, q) {
        q = parseInt(q, 10); if (isNaN(q) || q < 1) q = 1;
        if (q > c.maks) { q = c.maks; tampilPesan('Stok "' + c.nama + '" hanya ' + c.maks + '.'); }
        c.qty = q; gambarKeranjang();
    }
    function gambarKeranjang() {
        var box = $('keranjang'); box.innerHTML = '';
        if (!cart.length) box.appendChild(el('div', 'kosong-krj', 'Keranjang masih kosong.\nPilih barang di sebelah kiri.'));
        cart.forEach(function (c, i) {
            var r = el('div', 'baris');
            var n = el('div', 'n'); n.appendChild(el('span', '', c.nama));
            var x = el('button', '', '×'); x.type = 'button'; x.title = 'Hapus';
            x.addEventListener('click', function () { cart.splice(i, 1); gambarKeranjang(); });
            n.appendChild(x); r.appendChild(n);
            var u = el('div', 'u');
            u.appendChild(el('span', '', rp(c.harga) + ' / ' + c.satuan));
            var q = el('span', 'qty');
            var m = el('button', '', '−'); m.type = 'button'; m.addEventListener('click', function () { if (c.qty > 1) { c.qty--; gambarKeranjang(); } else { cart.splice(i, 1); gambarKeranjang(); } });
            var inp = el('input'); inp.type = 'text'; inp.inputMode = 'numeric'; inp.value = c.qty;
            inp.addEventListener('change', function () { ubahQty(c, inp.value); });
            inp.addEventListener('focus', function () { inp.select(); });
            var p = el('button', '', '+'); p.type = 'button'; p.addEventListener('click', function () { ubahQty(c, c.qty + 1); });
            q.appendChild(m); q.appendChild(inp); q.appendChild(p); u.appendChild(q);
            u.appendChild(el('span', 'sub', rp(c.harga * c.qty)));
            r.appendChild(u); box.appendChild(r);
        });
        gambarBayar();
    }

    // ---------- Pembayaran ----------
    function uangDiterima() { return parseInt(($('uang').value || '').replace(/\D/g, ''), 10) || 0; }
    function gambarBayar() {
        var t = total(), u = uangDiterima();
        $('total').textContent = rp(t);
        var sel = u - t;
        var k = $('kembali');
        if (t > 0 && u > 0 && sel < 0) { $('kembaliLabel').textContent = 'Kurang'; k.textContent = rp(-sel); k.className = 'kurang'; }
        else { $('kembaliLabel').textContent = 'Kembalian'; k.textContent = rp(Math.max(0, sel)); k.className = ''; }
        $('proses').disabled = sedangProses || t <= 0 || u < t;
        var c = $('cepat'); c.innerHTML = '';
        if (t > 0) {
            var opsi = [{ t: 'Uang pas', v: t }];
            [5000, 10000, 20000, 50000, 100000].forEach(function (n) { var v = Math.ceil(t / n) * n; if (v >= t && !opsi.some(function (o) { return o.v === v; })) opsi.push({ t: rp(v).replace('Rp ', ''), v: v }); });
            opsi.slice(0, 5).forEach(function (o) {
                var b = el('button', '', o.t); b.type = 'button';
                b.addEventListener('click', function () { setUang(o.v); });
                c.appendChild(b);
            });
        }
    }
    function setUang(v) { $('uang').value = v ? Math.round(v).toLocaleString('id-ID') : ''; gambarBayar(); }
    $('uang').addEventListener('input', function () { setUang(uangDiterima()); });

    function tampilPesan(t) { var p = $('pesan'); p.textContent = t; p.style.display = t ? 'block' : 'none'; if (t) setTimeout(function () { if (p.textContent === t) p.style.display = 'none'; }, 5000); }

    $('proses').addEventListener('click', function () {
        if (sedangProses || !cart.length) return;
        sedangProses = true; $('proses').textContent = 'Memproses...'; gambarBayar(); tampilPesan('');
        var bayar = uangDiterima();
        fetch('simpan.php', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf: CSRF, bayar: bayar, items: cart.map(function (c) { return { jenis: c.jenis, id: c.id, qty: c.qty }; }) })
        }).then(function (r) { return r.json().catch(function () { return { ok: false, pesan: 'Respon server tidak valid.' }; }); })
          .then(function (d) {
            sedangProses = false; $('proses').textContent = 'Proses Pembayaran';
            if (!d.ok) { tampilPesan(d.pesan || 'Transaksi gagal.'); gambarBayar(); return; }
            // kurangi stok di layar supaya sesuai
            cart.forEach(function (c) { if (c.jenis === 'barang') BARANG.forEach(function (b) { if (b.id === c.id) b.stok -= c.qty; }); });
            $('mNota').textContent = d.nota; $('mTotal').textContent = rp(d.total); $('mBayar').textContent = rp(d.bayar); $('mKembali').textContent = rp(d.kembalian);
            $('mStruk').href = 'struk.php?id=' + d.id + '&print=1';
            $('modal').classList.add('buka');
          })
          .catch(function () { sedangProses = false; $('proses').textContent = 'Proses Pembayaran'; tampilPesan('Tidak dapat terhubung ke server.'); gambarBayar(); });
    });
    function transaksiBaru() { cart = []; setUang(0); $('modal').classList.remove('buka'); gambarKeranjang(); $('cari').value = ''; gambarDaftar(); $('cari').focus(); }
    $('mBaru').addEventListener('click', transaksiBaru);
    $('kosongkan').addEventListener('click', function () { if (cart.length && confirm('Kosongkan keranjang?')) { cart = []; gambarKeranjang(); } });

    // ---------- Pencarian, pintasan keyboard ----------
    $('cari').addEventListener('input', gambarDaftar);
    $('cari').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { var tombol = $('daftar').querySelectorAll('.kartu:not([disabled])'); if (tombol.length === 1) { tombol[0].click(); $('cari').select(); } }
    });
    document.addEventListener('keydown', function (e) {
        var tag = (document.activeElement || {}).tagName;
        if (e.key === '/' && tag !== 'INPUT') { e.preventDefault(); $('cari').focus(); $('cari').select(); }
        if (e.key === 'F9') { e.preventDefault(); $('uang').focus(); $('uang').select(); }
    });

    gambarDaftar(); gambarKeranjang();
})();
</script>
</body>
</html>
