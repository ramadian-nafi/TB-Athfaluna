(function () {
    'use strict';
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    /* ---- Sidebar (mobile) ---- */
    var toggle = $('#menuToggle'), scrim = $('#scrim');
    function setNav(open) {
        document.body.classList.toggle('nav-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (toggle) toggle.addEventListener('click', function () { setNav(!document.body.classList.contains('nav-open')); });
    if (scrim) scrim.addEventListener('click', function () { setNav(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });

    /* ---- Toast ---- */
    function closeToast(t) {
        t.classList.add('is-leaving');
        setTimeout(function () { t.remove(); }, 200);
    }
    $$('.toast').forEach(function (t) {
        var btn = $('.toast-close', t);
        if (btn) btn.addEventListener('click', function () { closeToast(t); });
        if (!t.classList.contains('toast-error')) setTimeout(function () { if (t.isConnected) closeToast(t); }, 5000);
    });

    /* ---- Filter bar: auto-submit pada perubahan select ---- */
    $$('form[data-autosubmit]').forEach(function (form) {
        $$('select', form).forEach(function (sel) {
            sel.addEventListener('change', function () {
                if (sel.name === 'country') {
                    var city = form.elements.city;
                    if (city) city.selectedIndex = 0;
                }
                form.submit();
            });
        });
    });

    /* ---- Dialog hapus ---- */
    var dlg = $('#deleteDialog');
    if (dlg && typeof dlg.showModal === 'function') {
        $$('[data-delete]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var orders = parseInt(btn.dataset.orders, 10) || 0;
                $('#deleteId').value = btn.dataset.id;
                var text = $('#deleteText');
                text.textContent = '';
                var strong = document.createElement('strong');
                strong.textContent = btn.dataset.name;
                if (orders > 0) {
                    text.append(strong, ' memiliki ' + orders + ' pesanan terkait sehingga tidak dapat dihapus.');
                    $('#deleteSubmit').hidden = true;
                } else {
                    text.append('Data ', strong, ' akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.');
                    $('#deleteSubmit').hidden = false;
                }
                dlg.showModal();
            });
        });
        $$('[data-close]', dlg).forEach(function (b) { b.addEventListener('click', function () { dlg.close(); }); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    }

    /* ---- Tampilkan / sembunyikan kata sandi ---- */
    $$('[data-toggle-password]').forEach(function (b) {
        b.addEventListener('click', function () {
            var input = document.getElementById(b.dataset.togglePassword);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            b.textContent = show ? 'Sembunyi' : 'Lihat';
        });
    });

    /* ---- Validasi sisi klien (server tetap sumber kebenaran) ---- */
    function messageFor(el) {
        var v = el.validity, label = (el.labels && el.labels[0] ? el.labels[0].textContent : 'Kolom ini').replace(/\(opsional\)/, '').trim();
        if (v.valueMissing) return label + ' wajib diisi.';
        if (v.typeMismatch && el.type === 'email') return 'Format email tidak valid.';
        if (v.tooShort) return label + ' minimal ' + el.minLength + ' karakter.';
        if (v.tooLong) return label + ' maksimal ' + el.maxLength + ' karakter.';
        if (v.patternMismatch) return 'Format ' + label.toLowerCase() + ' tidak valid.';
        return el.validationMessage;
    }
    function showError(el, msg) {
        var field = el.closest('.field');
        if (!field) return;
        var err = $('.field-error', field);
        if (msg) {
            field.classList.add('has-error');
            if (!err) {
                err = document.createElement('p');
                err.className = 'field-error';
                err.id = el.id + '-error';
                field.appendChild(err);
            }
            err.textContent = msg;
            el.setAttribute('aria-invalid', 'true');
            if (err.id) el.setAttribute('aria-describedby', err.id);
        } else {
            field.classList.remove('has-error');
            if (err) err.remove();
            el.removeAttribute('aria-invalid');
        }
    }
    $$('form[data-validate]').forEach(function (form) {
        var fields = $$('input:not([type=hidden]), select', form);
        fields.forEach(function (el) {
            el.addEventListener('blur', function () {
                if (el.value !== '' || el.hasAttribute('required')) showError(el, el.checkValidity() ? '' : messageFor(el));
            });
            el.addEventListener('input', function () {
                if (el.closest('.has-error') && el.checkValidity()) showError(el, '');
            });
        });
        form.addEventListener('submit', function (e) {
            var firstBad = null;
            fields.forEach(function (el) {
                var ok = el.checkValidity();
                showError(el, ok ? '' : messageFor(el));
                if (!ok && !firstBad) firstBad = el;
            });
            if (firstBad) { e.preventDefault(); firstBad.focus(); }
        });
    });
})();