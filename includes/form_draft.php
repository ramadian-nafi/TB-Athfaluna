<?php
// Menyimpan isian form "tambah" selama masih dalam satu tab browser.
// Kalau pengguna pindah halaman lalu kembali, isian yang belum disimpan muncul lagi.
// Dipasang dengan: <?php require __DIR__ . '/includes/form_draft.php'; ?\>
// (letakkan sebelum layout_bottom.php)

// Mode ubah (ada ?id=) tidak memakai draft, karena isinya sudah dari database
if (!empty($_GET['id'])) {
    return;
}
$fdSudahPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
?>
<script>
(function () {
    var sudahPost = <?= $fdSudahPost ? 'true' : 'false' ?>;
    var kunci = 'draft:' + location.pathname;

    // Cari form isian (form POST yang punya kolom input)
    var form = null;
    var semuaForm = document.querySelectorAll('form');
    for (var i = 0; i < semuaForm.length; i++) {
        var f = semuaForm[i];
        if (f.method === 'post' && f.querySelector('input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea')) {
            form = f;
            break;
        }
    }
    if (!form) { return; }

    // Nama kolom: pakai name, kalau tidak ada pakai id
    function namaKolom(el) { return el.name || el.id; }

    // Kolom mana saja yang disimpan
    function bolehDisimpan(el) {
        if (!namaKolom(el)) { return false; }
        if (el.disabled || el.readOnly) { return false; }
        var tipe = (el.type || '').toLowerCase();
        if (['submit', 'button', 'reset', 'image', 'file', 'password'].indexOf(tipe) !== -1) { return false; }
        if (/csrf|token/i.test(namaKolom(el))) { return false; }
        return true;
    }

    function simpan() {
        var data = {};
        for (var i = 0; i < form.elements.length; i++) {
            var el = form.elements[i];
            if (!bolehDisimpan(el)) { continue; }
            if (el.type === 'checkbox' || el.type === 'radio') {
                data[namaKolom(el) + '|' + el.value] = el.checked;
            } else {
                data[namaKolom(el)] = el.value;
            }
        }
        try { sessionStorage.setItem(kunci, JSON.stringify(data)); } catch (e) {}
    }

    function pulihkan() {
        var data = null;
        try { data = JSON.parse(sessionStorage.getItem(kunci)); } catch (e) {}
        if (!data) { return; }
        for (var i = 0; i < form.elements.length; i++) {
            var el = form.elements[i];
            if (!bolehDisimpan(el)) { continue; }
            if (el.type === 'checkbox' || el.type === 'radio') {
                var k = namaKolom(el) + '|' + el.value;
                if (k in data) { el.checked = data[k]; }
            } else if (namaKolom(el) in data) {
                el.value = data[namaKolom(el)];
            }
        }
    }

    function hapus() {
        try { sessionStorage.removeItem(kunci); } catch (e) {}
    }

    if (sudahPost) {
        // Halaman hasil kirim form: isian sudah diisi ulang oleh server
        hapus();
    } else {
        pulihkan();
    }

    form.addEventListener('input', simpan);
    form.addEventListener('change', simpan);
    form.addEventListener('submit', hapus); // sudah dikirim, draft tidak diperlukan lagi

    // Tombol "Batal" berarti isian memang tidak dipakai, jadi draft dihapus
    var tautan = document.querySelectorAll('a');
    for (var j = 0; j < tautan.length; j++) {
        if (/^\s*batal/i.test(tautan[j].textContent)) {
            tautan[j].addEventListener('click', hapus);
        }
    }
})();
</script>