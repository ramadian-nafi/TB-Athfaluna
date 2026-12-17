</main>
    </div>
</div>
<script>
// Memberi label kolom pada setiap sel tabel, dipakai tampilan kartu di HP (tidak berpengaruh di komputer)
(function () {
    document.querySelectorAll('.content table').forEach(function (t) {
        var ths = t.querySelectorAll('thead th');
        if (!ths.length) { return; }
        var label = [].map.call(ths, function (th) { return th.textContent.trim(); });
        t.querySelectorAll('tbody tr').forEach(function (tr) {
            [].forEach.call(tr.children, function (td, i) {
                if (td.tagName === 'TD' && !td.hasAttribute('colspan')) { td.setAttribute('data-label', label[i] || ''); }
            });
        });
        t.classList.add('tbl-kartu');
    });
})();
</script>
</body>
</html>