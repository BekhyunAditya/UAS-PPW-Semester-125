/**
 * auth.js — menyambungkan halaman Masuk / Daftar ke API.
 * Dipakai oleh: Masuk, Daftar, Formulir_Masuk_Email, Formulir_Pendaftaran.
 *
 * Halaman yang memakai file ini harus punya di <head>:
 *   <meta name="base-url" content="{{base_url}}">
 *   <meta name="google-client-id" content="{{google_client_id}}">   (hanya Masuk dan Daftar)
 */
(function () {
    'use strict';

    function meta(nama) {
        var el = document.querySelector('meta[name="' + nama + '"]');
        return el ? el.getAttribute('content') || '' : '';
    }

    var BASE = meta('base-url').replace(/\/$/, '');

    // ---------- kirim JSON ke API ----------
    function kirim(path, payload) {
        return fetch(BASE + path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (body) {
                if (!body || typeof body !== 'object') { body = {}; }
                if (!body.message && !res.ok) { body.message = 'Server membalas dengan kesalahan (' + res.status + ').'; }
                return { ok: res.ok && body.success === true, status: res.status, body: body };
            });
        }).catch(function () {
            return { ok: false, status: 0, body: { message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.' } };
        });
    }

    // ---------- pesan kesalahan ----------
    function bersihkan(wadah) {
        wadah.querySelectorAll('.kl-error, .kl-alert').forEach(function (n) { n.remove(); });
    }

    function alertUmum(wadah, pesan, sebelum) {
        var kotak = document.createElement('div');
        kotak.className = 'kl-alert';
        kotak.setAttribute('role', 'alert');
        kotak.textContent = pesan;
        if (sebelum && sebelum.parentNode === wadah) {
            wadah.insertBefore(kotak, sebelum);
        } else {
            wadah.insertBefore(kotak, wadah.firstChild);
        }
    }

    function errorKolom(form, errors) {
        var adaTampil = false;
        Object.keys(errors || {}).forEach(function (nama) {
            var input = form.elements[nama];
            if (!input) { return; }
            var kotak = document.createElement('small');
            kotak.className = 'kl-error';
            kotak.textContent = errors[nama];
            var anchor = input.closest('.pw-wrapper') || input;
            anchor.parentNode.insertBefore(kotak, anchor.nextSibling);
            adaTampil = true;
        });
        return adaTampil;
    }

    // ---------- form login / daftar ----------
    function pasangForm(form) {
        var jenis = form.getAttribute('data-auth');
        var tombol = form.querySelector('button[type="submit"]');
        var labelAsli = tombol ? tombol.textContent : '';

        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            bersihkan(form);

            var nilai = function (n) { return form.elements[n] ? form.elements[n].value : ''; };
            var path, payload;
            if (jenis === 'login') {
                path = '/api/auth/login';
                payload = { email: nilai('email').trim(), password: nilai('password') };
            } else {
                path = '/api/auth/register';
                payload = {
                    nama: nilai('nama').trim(), email: nilai('email').trim(),
                    password: nilai('password'), no_hp: nilai('no_hp').trim()
                };
            }

            if (tombol) { tombol.disabled = true; tombol.textContent = 'Memproses...'; }

            kirim(path, payload).then(function (r) {
                var sukses = r.ok && r.body.data && r.body.data.redirect;
                if (sukses) {
                    window.location.href = r.body.data.redirect;
                    return;
                }
                if (tombol) { tombol.disabled = false; tombol.textContent = labelAsli; }
                var tampil = r.status === 422 ? errorKolom(form, r.body.errors) : false;
                if (!tampil) {
                    alertUmum(form, r.body.message || 'Terjadi kesalahan. Coba lagi.', form.firstElementChild);
                }
            });
        });
    }

    document.querySelectorAll('form[data-auth]').forEach(pasangForm);

    // ---------- tombol Google / Email (halaman Masuk dan Daftar) ----------
    var btnGoogle = document.getElementById('btnGoogle');
    var btnEmail = document.getElementById('btnEmail');
    var setuju = document.getElementById('setujuKetentuan');   // hanya ada di halaman Daftar
    var panel = (btnGoogle || btnEmail) ? (btnGoogle || btnEmail).parentNode : null;

    function wajibSetuju() {
        if (setuju && !setuju.checked) {
            bersihkan(panel);
            alertUmum(panel, 'Centang persetujuan Ketentuan Layanan dan Kebijakan Privasi terlebih dahulu.', btnGoogle);
            return false;
        }
        return true;
    }

    if (btnEmail) {
        btnEmail.addEventListener('click', function () {
            if (!wajibSetuju()) { return; }
            window.location.href = BASE + (setuju ? '/daftar/formulir' : '/masuk/email');
        });
    }

    if (btnGoogle) {
        var tokenClient = null;

        btnGoogle.addEventListener('click', function () {
            bersihkan(panel);
            if (!wajibSetuju()) { return; }

            var clientId = meta('google-client-id');
            if (!clientId) {
                alertUmum(panel, 'Client ID Google belum diatur di config/app.php.', btnGoogle);
                return;
            }
            if (!window.google || !google.accounts || !google.accounts.oauth2) {
                alertUmum(panel, 'Library Google belum termuat. Periksa koneksi internet dan buka lewat http://localhost.', btnGoogle);
                return;
            }

            if (!tokenClient) {
                tokenClient = google.accounts.oauth2.initTokenClient({
                    client_id: clientId,
                    scope: 'openid email profile',
                    callback: function (resp) {
                        if (!resp || resp.error || !resp.access_token) {
                            alertUmum(panel, 'Login Google dibatalkan atau gagal.', btnGoogle);
                            return;
                        }
                        btnGoogle.disabled = true;
                        kirim('/api/auth/google', { access_token: resp.access_token }).then(function (r) {
                            if (r.ok && r.body.data && r.body.data.redirect) {
                                window.location.href = r.body.data.redirect;
                                return;
                            }
                            btnGoogle.disabled = false;
                            alertUmum(panel, r.body.message || 'Login Google gagal.', btnGoogle);
                        });
                    },
                    error_callback: function (err) {
                        // popup ditutup pengguna: tidak perlu pesan
                        if (err && err.type !== 'popup_closed') {
                            alertUmum(panel, 'Tidak dapat membuka jendela Google. Izinkan pop-up untuk situs ini.', btnGoogle);
                        }
                    }
                });
            }
            tokenClient.requestAccessToken({ prompt: 'select_account' });
        });
    }
})();
