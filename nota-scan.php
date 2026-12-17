<?php
require_once __DIR__ . '/includes/bootstrap.php';
$admin = require_login();

$snJenis = input_str('jenis', 'GET');
if (!in_array($snJenis, ['masuk', 'keluar'], true)) {
    redirect('dashboard.php');
}
$snMasuk = $snJenis === 'masuk';
$pageTitle = 'Scan Nota ' . ($snMasuk ? 'Barang Masuk' : 'Barang Keluar');
$active = $snMasuk ? 'barang-masuk' : 'barang-keluar';
$snKembali = $snMasuk ? 'barang-masuk.php' : 'barang-keluar.php';

$snConfig = [
    'jenis' => $snJenis,
    'csrf'  => csrf_token(),
    'api'   => 'nota-scan-api.php',
    'kembali' => $snKembali,
    'hariIni' => date('Y-m-d'),
];
$snJsonOpsi = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

require_once __DIR__ . '/includes/layout_top.php';
?>

<style>
    .content { position: relative; background: #fff7ec; }
    .sn-hias { position: absolute; pointer-events: none; z-index: 0; }
    .sn-hias-1 { top: 0; right: 0; width: 200px; height: 200px; background: radial-gradient(circle at 100% 0, #fdba74 0, #fdba74 38%, transparent 39%); opacity: .55; }
    .sn-hias-2 { right: 0; bottom: 0; width: 240px; height: 150px; background: radial-gradient(circle at 100% 100%, #f97316 0, #f97316 40%, transparent 41%); opacity: .85; }
    .sn-card { position: relative; z-index: 1; background: #fff; padding: 24px 28px; border-radius: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); }
    .sn-card h2 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; }
    .sn-sub { font-size: 13px; color: #64748b; margin: 0 0 20px 0; }
    #snUpload { max-width: 720px; }
    #snReview { max-width: 1180px; display: none; }

    .sn-drop { border: 2px dashed #fdba74; border-radius: 14px; background: #fffaf5; padding: 34px 20px; text-align: center; cursor: pointer; transition: .15s; }
    .sn-drop:hover, .sn-drop.over { background: #fff3e3; border-color: #f97316; }
    .sn-drop svg { color: #f97316; }
    .sn-drop b { display: block; font-size: 15px; color: #0f172a; margin-top: 8px; }
    .sn-drop span { font-size: 12.5px; color: #64748b; }
    .sn-prev { display: none; margin-top: 16px; align-items: center; gap: 14px; }
    .sn-prev img { width: 84px; height: 84px; object-fit: cover; border-radius: 10px; border: 1px solid #e2e8f0; }
    .sn-prev .nm { font-size: 13px; color: #475569; flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .sn-btn { height: 42px; padding: 0 22px; border: none; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; font-family: inherit; }
    .sn-btn-p { background: #f97316; color: #fff; }
    .sn-btn-p:hover { background: #ea580c; }
    .sn-btn-p:disabled { background: #fdba74; cursor: not-allowed; }
    .sn-btn-g { background: #e2e8f0; color: #475569; }
    .sn-btn-g:hover { background: #cbd5e1; }
    .sn-aksi { display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap; }

    .sn-msg { padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; display: none; }
    .sn-msg.show { display: block; }
    .sn-err { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .sn-warn { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
    .sn-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

    .sn-spin { width: 16px; height: 16px; border: 2.5px solid rgba(255,255,255,.5); border-top-color: #fff; border-radius: 50%; animation: snspin .7s linear infinite; }
    @keyframes snspin { to { transform: rotate(360deg); } }

    /* Layar cek hasil */
    .sn-wrap { display: grid; grid-template-columns: 230px 1fr; gap: 24px; align-items: start; }
    .sn-foto { position: sticky; top: 16px; }
    .sn-foto img { width: 100%; border-radius: 10px; border: 1px solid #e2e8f0; display: block; cursor: zoom-in; }
    .sn-foto small { display: block; margin-top: 6px; font-size: 12px; color: #64748b; }
    .sn-atas { display: grid; grid-template-columns: 200px 1fr; gap: 14px; margin-bottom: 12px; }
    .sn-lbl { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; }
    .sn-in { width: 100%; height: 42px; box-sizing: border-box; padding: 0 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; color: #0f172a; background: #fff; font-family: inherit; }
    .sn-in:focus { outline: none; border-color: #f97316; }
    .sn-kecil { height: 36px; font-size: 13px; }
    .sn-judul { font-size: 15px; font-weight: 700; color: #0f172a; margin: 18px 0 10px; display: flex; justify-content: space-between; align-items: center; }
    .sn-judul small { font-weight: 500; color: #64748b; font-size: 12.5px; }

    .sn-row { border: 1px solid #f1e4d4; border-radius: 12px; padding: 12px 14px; margin-bottom: 10px; background: #fff; }
    .sn-row.off { opacity: .45; }
    .sn-row-top { display: flex; align-items: center; gap: 10px; }
    .sn-row-top input[type=checkbox] { width: 18px; height: 18px; accent-color: #f97316; flex-shrink: 0; cursor: pointer; }
    .sn-dibaca { flex: 1; min-width: 0; font-size: 13px; color: #64748b; }
    .sn-dibaca b { color: #0f172a; font-weight: 600; }
    .sn-badge { font-size: 11.5px; font-weight: 600; padding: 3px 9px; border-radius: 99px; white-space: nowrap; }
    .b-cocok { background: #dcfce7; color: #166534; }
    .b-mirip { background: #fef3c7; color: #92400e; }
    .b-baru { background: #dbeafe; color: #1e40af; }
    .b-manual { background: #f1f5f9; color: #475569; }
    .sn-row-grid { display: grid; grid-template-columns: 1fr 120px; gap: 10px; margin-top: 10px; }
    .sn-jml { display: flex; align-items: center; gap: 6px; }
    .sn-jml span { font-size: 12.5px; color: #64748b; white-space: nowrap; }
    .sn-hint { font-size: 12px; margin-top: 7px; color: #64748b; }
    .sn-hint.bad { color: #b91c1c; font-weight: 600; }
    .sn-hint.warn { color: #b45309; }
    .sn-panel { display: none; margin-top: 10px; padding: 12px; background: #eff6ff; border: 1px solid #dbeafe; border-radius: 10px; }
    .sn-panel.show { display: block; }
    .sn-panel-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    .sn-panel-grid .lebar { grid-column: span 2; }
    .sn-panel .sn-lbl { font-size: 12px; margin-bottom: 4px; }
    .sn-panel .ket { font-size: 12px; color: #1e40af; margin-bottom: 8px; font-weight: 600; }

    .sn-cb { position: relative; }
    .sn-cb-list { display: none; position: absolute; left: 0; right: 0; top: 46px; max-height: 260px; overflow-y: auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); z-index: 30; }
    .sn-cb-item { padding: 9px 12px; font-size: 14px; color: #0f172a; cursor: pointer; }
    .sn-cb-item small { color: #94a3b8; margin-left: 6px; }
    .sn-cb-item:hover, .sn-cb-aktif { background: #fff7ed; }
    .sn-cb-new { color: #1d4ed8; font-weight: 600; border-bottom: 1px solid #f1f5f9; }
    .sn-cb-kosong { padding: 10px 12px; font-size: 13px; color: #64748b; }
    .sn-in.is-baru { color: #1d4ed8; font-weight: 600; background: #eff6ff; border-color: #bfdbfe; }

    .sn-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px; padding-top: 16px; border-top: 1px solid #f1f5f9; flex-wrap: wrap; }
    .sn-foot .sn-aksi { margin: 0; }

    @media (max-width: 900px) {
        .sn-wrap { grid-template-columns: 1fr; }
        .sn-foto { position: static; max-width: 220px; }
        .sn-card { padding: 18px 16px; }
    }
    @media (max-width: 640px) {
        .sn-atas, .sn-panel-grid { grid-template-columns: 1fr 1fr; }
        .sn-atas > :nth-child(2) { grid-column: span 2; }
        .sn-row-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="sn-hias sn-hias-1"></div>
<div class="sn-hias sn-hias-2"></div>

<!-- Langkah 1: pilih foto -->
<div class="sn-card" id="snUpload">
    <h2>Scan Nota Barang <?= $snMasuk ? 'Masuk' : 'Keluar' ?></h2>
    <p class="sn-sub">Foto nota, AI membaca isinya, lalu kamu cek dulu sebelum disimpan.</p>

    <div class="sn-msg sn-err" id="snErr1"></div>

    <div class="sn-drop" id="snDrop" tabindex="0" role="button" aria-label="Pilih foto nota">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
        <b>Pilih atau seret foto nota</b>
        <span>JPG, PNG, atau WEBP. Dari HP bisa langsung ambil foto.</span>
    </div>
    <input type="file" id="snFile" accept="image/*" hidden>

    <div class="sn-prev" id="snPrev">
        <img id="snPrevImg" alt="Pratinjau nota">
        <div class="nm" id="snPrevNama"></div>
    </div>

    <div class="sn-aksi">
        <button type="button" class="sn-btn sn-btn-p" id="snBaca" disabled>Baca Nota</button>
        <a href="<?= e($snKembali) ?>" class="sn-btn sn-btn-g">Batal</a>
    </div>
</div>

<!-- Langkah 2: cek hasil -->
<div class="sn-card" id="snReview">
    <h2>Cek Hasil Bacaan</h2>
    <p class="sn-sub">Belum ada yang tersimpan. Periksa dan perbaiki dulu, lalu tekan Simpan.</p>

    <div class="sn-wrap">
        <div class="sn-foto">
            <a id="snFotoLink" href="#" target="_blank" rel="noopener"><img id="snFotoImg" alt="Foto nota"></a>
            <small>Klik foto untuk memperbesar.</small>
        </div>
        <div>
            <div class="sn-msg sn-warn" id="snDupe"></div>
            <div class="sn-msg sn-info" id="snCatatan"></div>

            <div class="sn-atas">
                <div>
                    <label class="sn-lbl">Tanggal <?= $snMasuk ? 'Masuk' : 'Keluar' ?></label>
                    <input type="date" class="sn-in" id="snTanggal">
                </div>
                <div id="snPihak"></div>
            </div>

            <div class="sn-judul"><span>Barang di nota</span><small id="snRingkas"></small></div>
            <div id="snBaris"></div>

            <div class="sn-msg sn-err" id="snErr2"></div>
            <div class="sn-foot">
                <small style="color:#64748b;font-size:12.5px;">Nomor nota sistem dibuat otomatis, seperti input manual.</small>
                <div class="sn-aksi">
                    <button type="button" class="sn-btn sn-btn-g" id="snUlang">Foto lain</button>
                    <button type="button" class="sn-btn sn-btn-p" id="snSimpan">Simpan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';
    const SN = <?= json_encode($snConfig, $snJsonOpsi) ?>;
    const MASUK = SN.jenis === 'masuk';
    const $ = (id) => document.getElementById(id);

    // Pembuat elemen kecil. Semua teks dari AI/database masuk lewat textContent, jadi aman dari injeksi HTML.
    function h(tag, attrs, ...kids) {
        const el = document.createElement(tag);
        for (const k in (attrs || {})) {
            const v = attrs[k];
            if (v === null || v === undefined || v === false) continue;
            if (k === 'class') el.className = v;
            else if (k === 'text') el.textContent = v;
            else if (k.slice(0, 2) === 'on') el.addEventListener(k.slice(2), v);
            else el.setAttribute(k, v === true ? '' : v);
        }
        kids.flat().forEach((c) => { if (c !== null && c !== undefined && c !== false) el.append(c); });
        return el;
    }
    const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    function pesan(el, teks) { el.textContent = teks || ''; el.classList.toggle('show', !!teks); }

    // ------------------------------------------------------------------ Langkah 1: foto
    let fotoBlob = null, fotoUrl = null, fotoNama = '';

    const drop = $('snDrop'), fileIn = $('snFile'), btnBaca = $('snBaca');
    drop.addEventListener('click', () => fileIn.click());
    drop.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileIn.click(); } });
    drop.addEventListener('dragover', (e) => { e.preventDefault(); drop.classList.add('over'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('over'));
    drop.addEventListener('drop', (e) => {
        e.preventDefault(); drop.classList.remove('over');
        if (e.dataTransfer.files && e.dataTransfer.files[0]) pilihFoto(e.dataTransfer.files[0]);
    });
    fileIn.addEventListener('change', () => { if (fileIn.files[0]) pilihFoto(fileIn.files[0]); });

    // Foto dikecilkan dulu di browser (maks 1800 px): upload cepat, hemat kuota, dan aman dari batas upload server
    async function siapkanFoto(file) {
        let bmp = null;
        try { bmp = await createImageBitmap(file, { imageOrientation: 'from-image' }); }
        catch (e) {
            try {
                bmp = await new Promise((ok, gagal) => {
                    const u = URL.createObjectURL(file), im = new Image();
                    im.onload = () => { URL.revokeObjectURL(u); ok(im); };
                    im.onerror = () => { URL.revokeObjectURL(u); gagal(); };
                    im.src = u;
                });
            } catch (e2) { bmp = null; }
        }
        if (!bmp) {
            if (file.size <= 8 * 1024 * 1024) return file; // format yang browser tidak bisa buka (mis. HEIC): kirim apa adanya
            throw new Error('Foto terlalu besar dan tidak bisa dikecilkan. Coba foto ulang.');
        }
        const w = bmp.width || bmp.naturalWidth, ht = bmp.height || bmp.naturalHeight;
        const skala = Math.min(1, 1800 / Math.max(w, ht));
        const c = document.createElement('canvas');
        c.width = Math.round(w * skala); c.height = Math.round(ht * skala);
        const g = c.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
        g.drawImage(bmp, 0, 0, c.width, c.height);
        if (bmp.close) bmp.close();
        const blob = await new Promise((ok) => c.toBlob(ok, 'image/jpeg', 0.85));
        if (!blob) throw new Error('Foto tidak bisa diproses. Coba foto lain.');
        return blob;
    }

    async function pilihFoto(file) {
        pesan($('snErr1'), '');
        if (!/^image\//.test(file.type) && !/\.(jpe?g|png|webp|heic|heif)$/i.test(file.name)) {
            pesan($('snErr1'), 'File harus berupa gambar (JPG, PNG, atau WEBP).');
            return;
        }
        btnBaca.disabled = true;
        try {
            fotoBlob = await siapkanFoto(file);
        } catch (e) {
            fotoBlob = null;
            pesan($('snErr1'), e.message);
            return;
        }
        if (fotoUrl) URL.revokeObjectURL(fotoUrl);
        fotoUrl = URL.createObjectURL(fotoBlob);
        fotoNama = file.name || 'nota.jpg';
        $('snPrevImg').src = fotoUrl;
        $('snPrevNama').textContent = fotoNama + ' · ' + Math.max(1, Math.round(fotoBlob.size / 1024)) + ' KB';
        $('snPrev').style.display = 'flex';
        btnBaca.disabled = false;
    }

    async function post(form) {
        form.append('csrf_token', SN.csrf);
        form.append('jenis', SN.jenis);
        const ctl = new AbortController();
        const t = setTimeout(() => ctl.abort(), 130000);
        try {
            const res = await fetch(SN.api, { method: 'POST', body: form, credentials: 'same-origin', signal: ctl.signal });
            const teks = await res.text();
            let j = null;
            try { j = JSON.parse(teks); } catch (e) {}
            if (!j) throw new Error('Server memberi respons yang tidak terduga (kode ' + res.status + '). Kalau terus terjadi, cek pengaturan PHP di server.');
            return j;
        } catch (e) {
            if (e.name === 'AbortError') throw new Error('Terlalu lama menunggu. Coba lagi.');
            throw e;
        } finally { clearTimeout(t); }
    }

    btnBaca.addEventListener('click', async () => {
        if (!fotoBlob) return;
        pesan($('snErr1'), '');
        btnBaca.disabled = true;
        const labelAwal = btnBaca.textContent;
        btnBaca.replaceChildren(h('span', { class: 'sn-spin' }), 'AI sedang membaca nota…');
        try {
            const f = new FormData();
            f.append('action', 'scan');
            f.append('foto', fotoBlob, fotoBlob.name || 'nota.jpg');
            const d = await post(f);
            if (!d.ok) throw new Error(d.pesan || 'Gagal membaca nota.');
            tampilkanHasil(d);
        } catch (e) {
            pesan($('snErr1'), e.message);
        } finally {
            btnBaca.textContent = labelAwal;
            btnBaca.disabled = false;
        }
    });

    $('snUlang').addEventListener('click', () => {
        $('snReview').style.display = 'none';
        $('snUpload').style.display = '';
        fileIn.value = '';
    });

    // ------------------------------------------------------------------ Kotak pencarian
    // opsi: items [{id,nama,sub}], placeholder, labelBaru (teks pilihan "baru"), onPilih(item | null untuk baru)
    function combo(opsi) {
        const input = h('input', { type: 'text', class: 'sn-in', autocomplete: 'off', placeholder: opsi.placeholder || '' });
        const list = h('div', { class: 'sn-cb-list' });
        const wrap = h('div', { class: 'sn-cb' }, input, list);
        let hasil = [], aktif = -1, label = '', baru = false;

        function tampil() {
            const kata = (baru ? '' : input.value).toLowerCase();
            hasil = opsi.items.filter((x) => x.nama.toLowerCase().indexOf(kata) !== -1).slice(0, 40);
            aktif = -1;
            list.replaceChildren();
            if (opsi.labelBaru) {
                list.append(h('div', { class: 'sn-cb-item sn-cb-new', onmousedown: (e) => { e.preventDefault(); pilihBaru(); } }, opsi.labelBaru));
            }
            if (!hasil.length) list.append(h('div', { class: 'sn-cb-kosong' }, 'Tidak ditemukan'));
            hasil.forEach((x, i) => {
                list.append(h('div', { class: 'sn-cb-item', 'data-i': i, onmousedown: (e) => { e.preventDefault(); pilih(x); } },
                    x.nama, x.sub ? h('small', null, x.sub) : null));
            });
            list.style.display = 'block';
        }
        function sorot() {
            const semua = list.querySelectorAll('.sn-cb-item:not(.sn-cb-new)');
            semua.forEach((el, i) => el.classList.toggle('sn-cb-aktif', i === aktif));
            if (semua[aktif]) semua[aktif].scrollIntoView({ block: 'nearest' });
        }
        function pilih(x) { set(x.nama, false); list.style.display = 'none'; opsi.onPilih(x); }
        function pilihBaru() { set(opsi.labelBaru, true); list.style.display = 'none'; opsi.onPilih(null); }
        function set(teks, isBaru) {
            label = teks; baru = !!isBaru;
            input.value = teks;
            input.classList.toggle('is-baru', baru);
        }

        input.addEventListener('focus', () => { input.select(); tampil(); });
        input.addEventListener('input', () => { baru = false; input.classList.remove('is-baru'); tampil(); });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (aktif < hasil.length - 1) { aktif++; sorot(); } }
            else if (e.key === 'ArrowUp') { e.preventDefault(); if (aktif > 0) { aktif--; sorot(); } }
            else if (e.key === 'Enter') {
                e.preventDefault();
                if (aktif >= 0) pilih(hasil[aktif]); else if (hasil.length === 1) pilih(hasil[0]);
            } else if (e.key === 'Escape') { list.style.display = 'none'; }
        });
        // Kalau pindah tanpa memilih, kembalikan ke pilihan terakhir
        input.addEventListener('blur', () => { list.style.display = 'none'; input.value = label; input.classList.toggle('is-baru', baru); });

        return { el: wrap, set };
    }

    // ------------------------------------------------------------------ Langkah 2: cek hasil
    let D = null, PMAP = null, S = null;

    function tampilkanHasil(d) {
        D = d;
        PMAP = new Map(d.produk.map((p) => [p.id, p]));
        S = { token: d.token, baris: [], pihak: { mode: 'ada', id: 0, nama: '' }, tujuan: '' };

        $('snUpload').style.display = 'none';
        const rv = $('snReview');
        rv.style.display = 'block';
        $('snFotoImg').src = fotoUrl;
        $('snFotoLink').href = fotoUrl;
        pesan($('snErr2'), '');

        // Peringatan nota ganda
        let dup = '';
        if (d.duplikat) {
            const w = d.duplikat.waktu ? ' pada ' + d.duplikat.waktu : '';
            dup = d.duplikat.alasan === 'foto'
                ? 'Foto yang sama sudah pernah disimpan' + w + ' (' + d.duplikat.jumlah + ' barang). Pastikan ini bukan nota yang sama.'
                : 'Nomor nota "' + d.nomor_nota + '" sudah pernah disimpan' + w + ' (' + d.duplikat.jumlah + ' barang). Pastikan ini bukan nota yang sama.';
        }
        pesan($('snDupe'), dup);
        pesan($('snCatatan'), d.catatan ? 'Catatan AI: ' + d.catatan : '');

        $('snTanggal').max = SN.hariIni;
        $('snTanggal').value = d.tanggal || SN.hariIni;

        buatPihak();

        const box = $('snBaris');
        box.replaceChildren();
        if (!d.items.length) {
            box.append(h('div', { class: 'sn-msg sn-warn show' }, 'Tidak ada barang yang terbaca dari foto ini. Coba foto yang lebih jelas dan tidak terpotong.'));
        }
        d.items.forEach((it) => box.append(buatBaris(it)));
        ringkas();
    }

    function buatPihak() {
        const box = $('snPihak');
        box.replaceChildren();
        if (!MASUK) {
            S.tujuan = D.pihak || '';
            const inp = h('input', { type: 'text', class: 'sn-in', placeholder: 'Contoh: Proyek Rumah', maxlength: 255, value: S.tujuan,
                oninput: () => { S.tujuan = inp.value; } });
            box.append(h('label', { class: 'sn-lbl' }, 'Tujuan'), inp);
            return;
        }
        const pc = D.pihak_cocok;
        const cb = combo({
            items: D.distributor, placeholder: 'Ketik untuk mencari distributor...', labelBaru: '＋ Distributor baru',
            onPilih: (x) => {
                if (x) { S.pihak = { mode: 'ada', id: x.id, nama: '' }; baruBox.style.display = 'none'; }
                else { S.pihak = { mode: 'baru', id: 0, nama: namaBaru.value }; baruBox.style.display = ''; }
            },
        });
        const namaBaru = h('input', { type: 'text', class: 'sn-in sn-kecil', placeholder: 'Nama distributor baru', maxlength: 255,
            oninput: () => { S.pihak.nama = namaBaru.value; } });
        const baruBox = h('div', { style: 'margin-top:6px;display:none' }, namaBaru);
        box.append(h('label', { class: 'sn-lbl' }, 'Distributor'), cb.el, baruBox);

        if (pc && pc.status !== 'baru') {
            const p = D.distributor.find((x) => x.id === pc.id);
            if (p) { cb.set(p.nama, false); S.pihak = { mode: 'ada', id: p.id, nama: '' }; }
            if (pc.status === 'mirip') box.append(h('div', { class: 'sn-hint warn' }, 'Di nota tertulis "' + D.pihak + '". Cek apakah sudah benar.'));
        } else if (D.pihak) {
            cb.set('＋ Distributor baru', true);
            namaBaru.value = D.pihak;
            S.pihak = { mode: 'baru', id: 0, nama: D.pihak };
            baruBox.style.display = '';
        }
    }

    const BADGE = {
        cocok:  ['b-cocok', 'Cocok'],
        mirip:  ['b-mirip', 'Mirip · cek'],
        baru:   ['b-baru', 'Belum ada · baru'],
        manual: ['b-manual', 'Dipilih'],
    };

    function buatBaris(it) {
        const c = it.cocok;
        const r = {
            sel: true, dibaca: it.nama, status: c.status,
            mode: c.status === 'baru' ? 'baru' : 'ada', id: c.id,
            jumlah: it.jumlah, jumlahAsli: it.jumlah_asli, jumlahSentuh: false, perluCek: !!it.perlu_cek,
            satuanNota: it.satuan || '',
            nama: it.nama, kategori: '', satuan: it.satuan || 'pcs',
            beli: MASUK && it.harga ? it.harga : '', margin: 20, jual: !MASUK && it.harga ? it.harga : '',
        };
        S.baris.push(r);

        const chk = h('input', { type: 'checkbox', checked: true, title: 'Ikut disimpan', onchange: () => { r.sel = chk.checked; update(); ringkas(); } });
        const badge = h('span', { class: 'sn-badge' });
        const cb = combo({
            items: D.produk.map((p) => ({ id: p.id, nama: p.nama, sub: p.satuan })),
            placeholder: 'Ketik untuk mencari barang...', labelBaru: '＋ Barang baru',
            onPilih: (x) => {
                if (x) { r.mode = 'ada'; r.id = x.id; } else { r.mode = 'baru'; r.id = 0; }
                r.status = 'manual'; update();
            },
        });
        const jml = h('input', { type: 'number', min: 1, step: 1, class: 'sn-in', value: r.jumlah,
            oninput: () => { r.jumlah = jml.value; r.jumlahSentuh = true; update(); } });
        const unit = h('span');
        const hint = h('div');

        // Panel isian barang baru
        const fNama = h('input', { type: 'text', class: 'sn-in sn-kecil', maxlength: 255, value: r.nama, oninput: () => { r.nama = fNama.value; } });
        const fKat = h('select', { class: 'sn-in sn-kecil', onchange: () => { r.kategori = fKat.value; } },
            h('option', { value: '' }, 'Pilih kategori'),
            D.kategori.map((k) => h('option', { value: k.id }, k.nama)));
        const fSat = h('input', { type: 'text', class: 'sn-in sn-kecil', maxlength: 50, value: r.satuan, oninput: () => { r.satuan = fSat.value; } });
        const jualInfo = h('div', { style: 'font-size:13px;color:#1e40af;padding-top:9px;font-weight:600' });
        const hitungJual = () => {
            const b = parseFloat(r.beli), m = parseFloat(r.margin);
            jualInfo.textContent = (b > 0 && m >= 0) ? rp(b * (1 + m / 100)) : '-';
        };
        const fBeli = h('input', { type: 'number', min: 0, step: 'any', class: 'sn-in sn-kecil', value: r.beli, placeholder: 'Rp', oninput: () => { r.beli = fBeli.value; hitungJual(); } });
        const fMar = h('input', { type: 'number', min: 0, step: 'any', class: 'sn-in sn-kecil', value: r.margin, oninput: () => { r.margin = fMar.value; hitungJual(); } });
        const fJual = h('input', { type: 'number', min: 0, step: 'any', class: 'sn-in sn-kecil', value: r.jual, placeholder: 'Rp', oninput: () => { r.jual = fJual.value; } });
        const fld = (lbl, el, cls) => h('div', { class: cls || '' }, h('label', { class: 'sn-lbl' }, lbl), el);
        const panel = h('div', { class: 'sn-panel' },
            h('div', { class: 'ket' }, 'Barang ini belum ada di Data Barang dan akan ditambahkan:'),
            h('div', { class: 'sn-panel-grid' },
                fld('Nama barang', fNama, 'lebar'),
                fld('Kategori', fKat),
                fld('Satuan', fSat),
                MASUK ? [fld('Harga beli (Rp)', fBeli), fld('Margin (%)', fMar), fld('Harga jual', jualInfo)]
                      : fld('Harga jual (Rp)', fJual)));

        const el = h('div', { class: 'sn-row' },
            h('div', { class: 'sn-row-top' }, chk,
                h('div', { class: 'sn-dibaca' }, 'Di nota: ', h('b', null, r.dibaca)), badge),
            h('div', { class: 'sn-row-grid' }, cb.el, h('div', { class: 'sn-jml' }, jml, unit)),
            hint, panel);

        function update() {
            el.classList.toggle('off', !r.sel);
            const b = BADGE[r.status] || BADGE.manual;
            badge.className = 'sn-badge ' + b[0];
            badge.textContent = b[1];
            panel.classList.toggle('show', r.mode === 'baru' && r.sel);

            const p = r.mode === 'ada' ? PMAP.get(r.id) : null;
            unit.textContent = p ? p.satuan : (r.satuan || '');
            hint.replaceChildren();
            const tambah = (kelas, teks) => hint.append(h('div', { class: 'sn-hint ' + kelas }, teks));
            if (p) {
                const jmlSekarang = parseInt(r.jumlah, 10) || 0;
                if (!MASUK && jmlSekarang > p.stok) tambah('bad', 'Stok tidak cukup: tersisa ' + p.stok + ' ' + p.satuan + '.');
                else tambah('', 'Stok sekarang: ' + p.stok + ' ' + p.satuan);
                if (r.satuanNota && p.satuan && r.satuanNota.toLowerCase() !== p.satuan.toLowerCase()) {
                    tambah('warn', 'Di nota satuannya "' + r.satuanNota + '", di Data Barang "' + p.satuan + '". Pastikan jumlahnya sudah sesuai.');
                }
            }
            if (r.perluCek && !r.jumlahSentuh) tambah('warn', 'Jumlah di nota ' + r.jumlahAsli + ', dibulatkan menjadi ' + r.jumlah + '.');
        }

        // Nilai awal kotak pencarian
        if (r.mode === 'ada') {
            const p = PMAP.get(r.id);
            if (p) cb.set(p.nama, false);
        } else {
            cb.set('＋ Barang baru', true);
        }
        hitungJual();
        update();
        r.el = el;
        return el;
    }

    function ringkas() {
        const n = S.baris.filter((r) => r.sel).length;
        $('snRingkas').textContent = S.baris.length ? n + ' dari ' + S.baris.length + ' barang akan disimpan' : '';
        $('snSimpan').textContent = n ? 'Simpan ' + n + ' barang' : 'Simpan';
    }

    // Mengembalikan {pesan, el} untuk kesalahan pertama, atau null kalau semuanya benar
    function validasi() {
        const t = $('snTanggal').value;
        if (!t) return { pesan: 'Tanggal wajib diisi.', el: $('snTanggal') };
        if (t > SN.hariIni) return { pesan: 'Tanggal tidak boleh melewati hari ini.', el: $('snTanggal') };
        if (MASUK) {
            if (S.pihak.mode === 'ada' && !S.pihak.id) return { pesan: 'Pilih distributor terlebih dahulu.', el: $('snPihak') };
            if (S.pihak.mode === 'baru' && !S.pihak.nama.trim()) return { pesan: 'Isi nama distributor baru.', el: $('snPihak') };
        } else if (!S.tujuan.trim()) {
            return { pesan: 'Tujuan wajib diisi.', el: $('snPihak') };
        }
        const dipilih = S.baris.filter((r) => r.sel);
        if (!dipilih.length) return { pesan: 'Pilih minimal satu barang untuk disimpan.', el: $('snBaris') };
        for (const r of dipilih) {
            const no = S.baris.indexOf(r) + 1;
            const j = Number(r.jumlah);
            if (!Number.isInteger(j) || j < 1) return { pesan: 'Baris ' + no + ': jumlah harus angka bulat lebih dari 0.', el: r.el };
            if (r.mode === 'ada' && !r.id) return { pesan: 'Baris ' + no + ': pilih barang terlebih dahulu.', el: r.el };
            if (r.mode === 'baru') {
                if (!r.nama.trim()) return { pesan: 'Baris ' + no + ': isi nama barang baru.', el: r.el };
                if (!r.kategori) return { pesan: 'Baris ' + no + ': pilih kategori untuk barang baru.', el: r.el };
                if (!r.satuan.trim()) return { pesan: 'Baris ' + no + ': isi satuan barang baru.', el: r.el };
                const harga = parseFloat(MASUK ? r.beli : r.jual);
                if (!(harga > 0)) return { pesan: 'Baris ' + no + ': isi ' + (MASUK ? 'harga beli' : 'harga jual') + ' barang baru.', el: r.el };
            }
        }
        return null;
    }

    $('snSimpan').addEventListener('click', async () => {
        const salah = validasi();
        if (salah) {
            pesan($('snErr2'), salah.pesan);
            salah.el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        pesan($('snErr2'), '');

        const payload = {
            tanggal: $('snTanggal').value,
            items: S.baris.filter((r) => r.sel).map((r) => ({
                jumlah: Number(r.jumlah),
                barang: r.mode === 'ada'
                    ? { mode: 'ada', id: r.id }
                    : { mode: 'baru', nama: r.nama.trim(), kategori: Number(r.kategori), satuan: r.satuan.trim(),
                        harga: Number(MASUK ? r.beli : r.jual), margin: Number(r.margin) },
            })),
        };
        if (MASUK) payload.distributor = S.pihak.mode === 'ada'
            ? { mode: 'ada', id: S.pihak.id } : { mode: 'baru', nama: S.pihak.nama.trim() };
        else payload.tujuan = S.tujuan.trim();

        const btn = $('snSimpan'), awal = btn.textContent;
        btn.disabled = true;
        btn.replaceChildren(h('span', { class: 'sn-spin' }), 'Menyimpan…');
        try {
            const f = new FormData();
            f.append('action', 'simpan');
            f.append('token', S.token);
            f.append('payload', JSON.stringify(payload));
            const d = await post(f);
            if (d.token) S.token = d.token;
            if (!d.ok) throw new Error(d.pesan || 'Gagal menyimpan.');
            window.__snSelesai = true; // supaya tidak muncul peringatan "tinggalkan halaman"
            window.location.href = d.redirect;
        } catch (e) {
            pesan($('snErr2'), e.message);
            btn.disabled = false;
            btn.textContent = awal;
        }
    });

    // Peringatan kalau halaman ditutup saat hasil scan belum disimpan
    window.addEventListener('beforeunload', (e) => {
        if ($('snReview').style.display === 'block' && D && !window.__snSelesai) { e.preventDefault(); e.returnValue = ''; }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
