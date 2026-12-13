/**
 * sesi.js — tombol Keluar. Elemen apa pun dengan atribut data-keluar akan memanggil
 * POST /api/auth/logout lalu pindah ke halaman masuk. Butuh <meta name="base-url">.
 */
(function () {
    'use strict';
    var metaBase = document.querySelector('meta[name="base-url"]');
    var BASE = (metaBase ? metaBase.getAttribute('content') || '' : '').replace(/\/$/, '');

    document.querySelectorAll('[data-keluar]').forEach(function (el) {
        el.addEventListener('click', function (ev) {
            ev.preventDefault();
            if (el.getAttribute('aria-busy') === 'true') { return; }
            el.setAttribute('aria-busy', 'true');
            fetch(BASE + '/api/auth/logout', { method: 'POST', headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .catch(function () { /* tetap lanjut ke halaman masuk */ })
                .then(function () { window.location.href = BASE + '/masuk'; });
        });
    });
})();
