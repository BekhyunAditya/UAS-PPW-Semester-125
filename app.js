(function () {
    'use strict';

    var FLASH_KEY = 'laporrt_flash_v2';
    var csrfTokenCache = '';

    function setFlash(type, message) {
        sessionStorage.setItem(FLASH_KEY, JSON.stringify({ type: type, message: message }));
    }

    function popFlash() {
        var raw = sessionStorage.getItem(FLASH_KEY);
        if (!raw) return null;
        sessionStorage.removeItem(FLASH_KEY);
        try {
            return JSON.parse(raw);
        } catch (e) {
            return null;
        }
    }

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatTanggalIndo(dateStr) {
        if (!dateStr) return '-';
        var bulan = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        var parts = String(dateStr).split(' ')[0].split('-');
        if (parts.length !== 3) return dateStr;
        var y = parts[0];
        var m = parseInt(parts[1], 10) - 1;
        var d = parseInt(parts[2], 10);
        return d + ' ' + (bulan[m] || parts[1]) + ' ' + y;
    }

    function formatTanggalSingkat(dateStr) {
        if (!dateStr) return '-';
        var dateObj = new Date(String(dateStr).replace(' ', 'T'));
        if (isNaN(dateObj.getTime())) return dateStr;
        var bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return dateObj.getDate() + ' ' + bulan[dateObj.getMonth()] + ' ' + dateObj.getFullYear();
    }

    function formatTanggalJam(dateStr) {
        if (!dateStr) return '-';
        var dateObj = new Date(String(dateStr).replace(' ', 'T'));
        if (isNaN(dateObj.getTime())) return dateStr;
        var bulan = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        var hh = String(dateObj.getHours()).padStart(2, '0');
        var mm = String(dateObj.getMinutes()).padStart(2, '0');
        return dateObj.getDate() + ' ' + bulan[dateObj.getMonth()] + ' ' + dateObj.getFullYear() + ', ' + hh + '.' + mm;
    }

    function showBanner(container, type, message) {
        if (!container) return;
        var existing = container.querySelector('.rt-alert');
        if (existing) existing.remove();

        var div = document.createElement('div');
        div.className = 'rt-alert';
        var isErr = type === 'error';
        div.style.cssText = [
            'padding: 10px 14px',
            'border-radius: 6px',
            'font-size: 13px',
            'margin-bottom: 14px',
            'border: 1px solid ' + (isErr ? '#fecaca' : '#bbf7d0'),
            'background: ' + (isErr ? '#fef2f2' : '#f0fdf4'),
            'color: ' + (isErr ? '#b91c1c' : '#15803d')
        ].join(';');
        div.textContent = message;
        container.insertBefore(div, container.firstChild);
    }

    function badgeClass(status) {
        var s = (status || '').toLowerCase();
        if (s.indexOf('selesai') !== -1) return 'selesai';
        if (s.indexOf('proses') !== -1) return 'proses';
        if (s.indexOf('tolak') !== -1) return 'ditolak';
        return 'validasi';
    }

    function getCurrentPage() {
        var path = window.location.pathname.split('/').pop();
        return path || 'index.html';
    }

    function getCsrfToken(forceRefresh) {
        if (csrfTokenCache && !forceRefresh) {
            return Promise.resolve(csrfTokenCache);
        }
        return fetch('api/index.php?path=csrf', {
            method: 'GET',
            credentials: 'same-origin'
        })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                csrfTokenCache = (json && json.data && json.data.csrf_token) ? json.data.csrf_token : '';
                return csrfTokenCache;
            });
    }

    function apiRequest(path, options) {
        var opts = options || {};
        var method = (opts.method || 'GET').toUpperCase();
        var isMutation = method !== 'GET' && method !== 'HEAD';

        var send = function (token) {
            var headers = Object.assign({}, opts.headers || {});
            var body = opts.body;

            if (isMutation && token) {
                headers['X-CSRF-TOKEN'] = token;
            }
            if (body && !(body instanceof FormData) && typeof body === 'object') {
                headers['Content-Type'] = 'application/json';
                body = JSON.stringify(body);
            }

            return fetch('api/index.php?path=' + path, {
                method: method,
                headers: headers,
                body: body,
                credentials: 'same-origin'
            }).then(function (res) {
                return res.text().then(function (text) {
                    var payload = {};
                    try {
                        payload = text ? JSON.parse(text) : {};
                    } catch (e) {
                        payload = { message: 'Respons server tidak valid.' };
                    }
                    if (!res.ok) {
                        var err = new Error(payload.message || 'Terjadi kesalahan pada server.');
                        err.status = res.status;
                        throw err;
                    }
                    if (payload && payload.csrf_token) {
                        csrfTokenCache = payload.csrf_token;
                    }
                    return payload;
                });
            });
        };

        if (!isMutation) {
            return send('');
        }
        return getCsrfToken(false).then(send).catch(function (err) {
            if (err && err.status === 403 && /token/i.test(err.message || '')) {
                return getCsrfToken(true).then(send);
            }
            throw err;
        });
    }

    function requireAuth(expectedRole) {
        return apiRequest('me').then(function (res) {
            var user = res && res.data ? res.data : null;
            if (!user || (expectedRole && user.role !== expectedRole)) {
                var target = expectedRole === 'pengurus' ? 'login-pengurus.html' : 'login-warga.html';
                window.location.href = target;
                return null;
            }
            return user;
        }).catch(function () {
            var target = expectedRole === 'pengurus' ? 'login-pengurus.html' : 'login-warga.html';
            window.location.href = target;
            return null;
        });
    }

    function bindLogout() {
        var btns = document.querySelectorAll('a.btn-nav');
        btns.forEach(function (btn) {
            if (btn.textContent.trim().toLowerCase() === 'logout') {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    var target = btn.getAttribute('href') || 'login-warga.html';
                    apiRequest('logout', { method: 'POST' })
                        .catch(function () { return null; })
                        .finally(function () {
                            csrfTokenCache = '';
                            window.location.href = target;
                        });
                });
            }
        });
    }

    function initLogin(role) {
        var card = document.querySelector('.card');
        var form = card ? card.querySelector('form') : null;
        if (!form) return;

        var flash = popFlash();
        if (flash) {
            showBanner(form, flash.type, flash.message);
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var loginInput = form.querySelector('input[type="text"]');
            var passInput = form.querySelector('input[type="password"], input#password');
            var loginVal = (loginInput ? loginInput.value : '').trim();
            var passVal = passInput ? passInput.value : '';

            apiRequest('login', {
                method: 'POST',
                body: { login: loginVal, password: passVal, role: role }
            }).then(function () {
                window.location.href = role === 'pengurus' ? 'home-pengurus.html' : 'home-warga.html';
            }).catch(function (err) {
                showBanner(form, 'error', err.message || 'Gagal login.');
            });
        });
    }

    function initRegister(role) {
        var card = document.querySelector('.card');
        var form = card ? card.querySelector('form') : null;
        if (!form) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var inputs = form.querySelectorAll('input');
            var nama = (inputs[0] ? inputs[0].value : '').trim();
            var email = (inputs[1] ? inputs[1].value : '').trim();
            var telp = (inputs[2] ? inputs[2].value : '').trim();
            var username = (inputs[3] ? inputs[3].value : '').trim();
            var password = inputs[4] ? inputs[4].value : '';

            if (!nama || !email || !telp || !username || !password) {
                showBanner(form, 'error', 'Harap lengkapi semua kolom yang wajib diisi.');
                return;
            }

            apiRequest('register', {
                method: 'POST',
                body: {
                    nama_lengkap: nama,
                    email: email,
                    no_telepon: telp,
                    username: username,
                    password: password,
                    role: 'warga'
                }
            }).then(function () {
                setFlash('success', 'Pendaftaran berhasil! Silakan masuk dengan akun Anda.');
                window.location.href = 'login-warga.html';
            }).catch(function (err) {
                showBanner(form, 'error', err.message || 'Pendaftaran gagal.');
            });
        });
    }

    function initHome(role) {
        requireAuth(role).then(function (user) {
            if (!user) return;
            var h1 = document.querySelector('.main-text h1');
            if (h1 && user.nama_lengkap) {
                h1.innerHTML = 'Selamat Datang,<br>' + esc(user.nama_lengkap) + '!';
            }
        });
    }

    function initBuatLaporan() {
        var form = document.querySelector('form.form-card');
        if (!form) return;

        var kategoriEl = document.getElementById('kategori');
        var tanggalEl = document.getElementById('tanggal');
        var fileInput = document.getElementById('foto');
        var uploadLabel = form.querySelector('.upload');

        if (tanggalEl) {
            tanggalEl.max = new Date().toISOString().split('T')[0];
        }

        requireAuth('warga').then(function (user) {
            if (!user) return;
            return apiRequest('kategori').then(function (res) {
                if (!kategoriEl || !res || !Array.isArray(res.data)) return;
                var html = '<option value="" disabled selected>Pilih kategori masalah</option>';
                res.data.forEach(function (item) {
                    html += '<option value="' + esc(item.id_kategori) + '">' + esc(item.nama_kategori) + '</option>';
                });
                kategoriEl.innerHTML = html;
            }).catch(function (err) {
                showBanner(form, 'error', err.message || 'Gagal memuat daftar kategori.');
            });
        });

        if (fileInput && uploadLabel) {
            fileInput.addEventListener('change', function () {
                var files = fileInput.files;
                var infoSpan = uploadLabel.querySelector('span');
                if (!files || files.length === 0) {
                    if (infoSpan) infoSpan.textContent = 'Pilih file JPG atau PNG, maksimal 5 MB per foto.';
                    return;
                }
                if (files.length > 3) {
                    showBanner(form, 'error', 'Maksimal 3 foto yang dapat dipilih.');
                    fileInput.value = '';
                    if (infoSpan) infoSpan.textContent = 'Pilih file JPG atau PNG, maksimal 5 MB per foto.';
                    return;
                }
                if (infoSpan) {
                    infoSpan.textContent = files.length + ' foto dipilih (' + files[0].name + ')';
                }
            });
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var kategori = kategoriEl ? kategoriEl.value : '';
            var tanggal = tanggalEl ? tanggalEl.value : '';
            var judul = ((document.getElementById('judul') || {}).value || '').trim();
            var lokasi = ((document.getElementById('lokasi') || {}).value || '').trim();
            var keterangan = ((document.getElementById('keterangan') || {}).value || '').trim();

            if (!kategori || !tanggal || !judul || !lokasi || !keterangan) {
                showBanner(form, 'error', 'Harap lengkapi seluruh informasi kejadian.');
                return;
            }

            var fd = new FormData();
            fd.append('id_kategori', kategori);
            fd.append('tanggal_kejadian', tanggal);
            fd.append('judul', judul);
            fd.append('lokasi', lokasi);
            fd.append('keterangan', keterangan);

            if (fileInput && fileInput.files && fileInput.files.length > 0) {
                for (var i = 0; i < fileInput.files.length; i++) {
                    fd.append('foto[]', fileInput.files[i]);
                }
            }

            apiRequest('laporan', {
                method: 'POST',
                body: fd
            }).then(function (res) {
                var id = res && res.data ? res.data.id_laporan : '';
                setFlash('success', 'Laporan berhasil dikirim.');
                window.location.href = 'lap-saya-warga.html' + (id ? '?id=' + id : '');
            }).catch(function (err) {
                showBanner(form, 'error', err.message || 'Gagal mengirim laporan.');
            });
        });
    }

    function renderFotoHtml(fotos) {
        if (!Array.isArray(fotos) || fotos.length === 0) {
            return '<img class="foto" src="xi-laporansaya.png" alt="Tidak ada foto pendukung">';
        }
        return fotos.map(function (f) {
            return '<a href="' + esc(f.url) + '" target="_blank" rel="noopener">' +
                '<img class="foto" src="' + esc(f.url) + '" alt="Foto pendukung laporan">' +
                '</a>';
        }).join('');
    }

    function initLaporanSaya() {
        var wrap = document.querySelector('.wrap');
        var historyBox = document.querySelector('.history');
        var detailBox = document.querySelector('.detail');
        if (!historyBox || !detailBox) return;

        var flash = popFlash();
        if (flash && wrap) {
            showBanner(wrap, flash.type, flash.message);
        }

        requireAuth('warga').then(function (user) {
            if (!user) return;
            return apiRequest('laporan').then(function (res) {
                var myReports = (res && Array.isArray(res.data)) ? res.data : [];

                if (myReports.length === 0) {
                    historyBox.innerHTML = '<h3>Riwayat laporan</h3><p style="font-size:12px;color:#64748b;">Belum ada laporan.</p>';
                    detailBox.innerHTML =
                        '<h3>Detail laporan</h3>' +
                        '<h2>Belum ada laporan yang dikirim</h2>' +
                        '<p style="font-size:13px;color:#64748b;margin:10px 0 18px;">Silakan buat laporan baru jika Anda menemukan masalah di lingkungan RT 006.</p>' +
                        '<a href="lap-buat-warga.html" class="btn-kirim" style="display:inline-block;text-decoration:none;">+ Buat Laporan Baru</a>';
                    return;
                }

                var params = new URLSearchParams(window.location.search);
                var activeId = parseInt(params.get('id'), 10) || parseInt(myReports[0].id_laporan, 10);
                if (!myReports.some(function (r) { return parseInt(r.id_laporan, 10) === activeId; })) {
                    activeId = parseInt(myReports[0].id_laporan, 10);
                }

                function render(selectedId) {
                    if (myReports.length === 0) {
                        window.location.reload();
                        return;
                    }

                    var listHtml = '<h3>Riwayat laporan</h3>';
                    myReports.forEach(function (r) {
                        var rId = parseInt(r.id_laporan, 10);
                        var cls = rId === selectedId ? 'item active' : 'item';
                        listHtml += '<a href="#" class="' + cls + '" data-id="' + rId + '">' +
                            '<strong>' + esc(r.judul) + '</strong>' +
                            '<span>' + esc(r.nama_kategori) + '</span>' +
                            '</a>';
                    });
                    historyBox.innerHTML = listHtml;

                    historyBox.querySelectorAll('a.item').forEach(function (item) {
                        item.addEventListener('click', function (e) {
                            e.preventDefault();
                            render(parseInt(item.getAttribute('data-id'), 10));
                        });
                    });

                    apiRequest('laporan/' + selectedId).then(function (detailRes) {
                        var selected = detailRes.data;
                        var st = (selected.status || 'Menunggu').toLowerCase();
                        var steps = [
                            { key: 'validasi', title: 'Menunggu', desc: 'Laporan dan lokasi diperiksa', active: st === 'menunggu' || st === 'validasi' },
                            { key: 'ditolak', title: 'Ditolak', desc: 'Laporan tidak diterima', active: st === 'ditolak' },
                            { key: 'proses', title: 'Sedang diproses', desc: 'Sedang dalam proses penyelesaian', active: st.indexOf('proses') !== -1 },
                            { key: 'selesai', title: 'Selesai', desc: 'Laporan telah selesai ditangani', active: st === 'selesai' }
                        ];

                        var stepsHtml = steps.map(function (s) {
                            return '<div class="step' + (s.active ? ' active' : '') + '">' +
                                '<strong>' + s.title + '</strong>' +
                                '<span>' + s.desc + '</span>' +
                                '</div>';
                        }).join('');

                        detailBox.innerHTML =
                            '<h3>Detail laporan</h3>' +
                            '<h2>' + esc(selected.judul) + '</h2>' +
                            '<div class="info-row">' +
                                '<div><small>Tanggal kejadian</small><b>' + esc(formatTanggalIndo(selected.tanggal_kejadian)) + '</b></div>' +
                                '<div><small>Tanggal dikirim</small><b>' + esc(formatTanggalJam(selected.tanggal_dibuat)) + '</b></div>' +
                            '</div>' +
                            '<div class="info"><small>Lokasi</small><p>' + esc(selected.lokasi) + '</p></div>' +
                            '<div class="info"><small>Keterangan</small><p>' + esc(selected.keterangan) + '</p></div>' +
                            renderFotoHtml(selected.foto) +
                            '<h4>Perkembangan laporan</h4>' +
                            '<div class="bottom">' +
                                '<div class="timeline">' + stepsHtml + '</div>' +
                                '<button type="button" class="btn-hapus" id="btnHapusLaporan">Hapus Laporan</button>' +
                            '</div>';

                        var delBtn = document.getElementById('btnHapusLaporan');
                        if (delBtn) {
                            delBtn.addEventListener('click', function () {
                                if (!confirm('Hapus laporan "' + selected.judul + '"?')) return;
                                apiRequest('laporan/' + selected.id_laporan, {
                                    method: 'DELETE'
                                }).then(function () {
                                    myReports = myReports.filter(function (r) {
                                        return parseInt(r.id_laporan, 10) !== parseInt(selected.id_laporan, 10);
                                    });
                                    if (wrap) showBanner(wrap, 'success', 'Laporan berhasil dihapus.');
                                    if (myReports.length === 0) {
                                        window.location.reload();
                                    } else {
                                        render(parseInt(myReports[0].id_laporan, 10));
                                    }
                                }).catch(function (err) {
                                    if (wrap) showBanner(wrap, 'error', err.message || 'Gagal menghapus laporan.');
                                });
                            });
                        }
                    }).catch(function (err) {
                        if (wrap) showBanner(wrap, 'error', err.message || 'Gagal memuat detail laporan.');
                    });
                }

                render(activeId);
            }).catch(function (err) {
                if (wrap) showBanner(wrap, 'error', err.message || 'Gagal memuat daftar laporan.');
            });
        });
    }

    function initDaftarPengurus() {
        var table = document.querySelector('table.list');
        if (!table) return;

        var headerRow = table.querySelector('tr');
        var headerHtml = headerRow ? headerRow.outerHTML : '';

        requireAuth('pengurus').then(function (user) {
            if (!user) return;
            return apiRequest('laporan').then(function (res) {
                var reports = (res && Array.isArray(res.data)) ? res.data : [];

                if (reports.length === 0) {
                    table.innerHTML = headerHtml +
                        '<tr><td colspan="5" style="text-align:center;color:#64748b;padding:24px;">Belum ada laporan masuk.</td></tr>';
                    return;
                }

                var rowsHtml = reports.map(function (r) {
                    var cls = badgeClass(r.status);
                    var extraStyle = cls === 'ditolak' ? ' style="background:#fee2e2;color:#b91c1c;"' : '';
                    var kode = 'LPR-' + String(r.id_laporan).padStart(3, '0');
                    return '<tr>' +
                        '<td><strong>' + esc(r.judul) + '</strong><span>' + esc(kode) + ' &middot; ' + esc(r.nama_kategori) + '</span></td>' +
                        '<td><strong>' + esc(r.nama_lengkap) + '</strong><span>' + esc(r.no_telepon) + '</span></td>' +
                        '<td class="tgl">' + esc(formatTanggalSingkat(r.tanggal_dibuat)) + '</td>' +
                        '<td><span class="badge ' + cls + '"' + extraStyle + '>' + esc(r.status) + '</span></td>' +
                        '<td><a href="lap-detail-pengurus.html?id=' + esc(r.id_laporan) + '" class="lihat">Lihat detail</a></td>' +
                        '</tr>';
                }).join('');

                table.innerHTML = headerHtml + rowsHtml;
            }).catch(function (err) {
                table.innerHTML = headerHtml +
                    '<tr><td colspan="5" style="text-align:center;color:#b91c1c;padding:24px;">' + esc(err.message || 'Gagal memuat laporan.') + '</td></tr>';
            });
        });
    }

    function initDetailPengurus() {
        var wrap = document.querySelector('.wrap');
        var form = document.querySelector('form.status-card');
        if (!form) return;

        var flash = popFlash();
        if (flash && wrap) {
            showBanner(wrap, flash.type, flash.message);
        }

        requireAuth('pengurus').then(function (user) {
            if (!user) return;
            var params = new URLSearchParams(window.location.search);
            var idParam = parseInt(params.get('id'), 10);

            var idPromise = idParam
                ? Promise.resolve(idParam)
                : apiRequest('laporan').then(function (res) {
                    var list = (res && Array.isArray(res.data)) ? res.data : [];
                    return list.length > 0 ? parseInt(list[0].id_laporan, 10) : 0;
                });

            return idPromise.then(function (targetId) {
                if (!targetId) {
                    if (wrap) showBanner(wrap, 'error', 'Belum ada laporan.');
                    return;
                }
                return apiRequest('laporan/' + targetId).then(function (res) {
                    var report = res.data;

                    var titleEl = document.querySelector('.judul-detail h1');
                    if (titleEl) titleEl.textContent = report.judul;

                    var infoCard = document.querySelector('.layout .kartu');
                    if (infoCard) {
                        infoCard.innerHTML =
                            '<h3>Informasi laporan</h3>' +
                            '<div class="baris">' +
                                '<div><small>Pelapor</small><b>' + esc(report.nama_lengkap) + '</b></div>' +
                                '<div><small>Tanggal kejadian</small><b>' + esc(formatTanggalIndo(report.tanggal_kejadian)) + '</b></div>' +
                            '</div>' +
                            '<div class="kv"><small>Kategori</small><b>' + esc(report.nama_kategori) + '</b></div>' +
                            '<div class="kv"><small>Lokasi kejadian</small><p>' + esc(report.lokasi) + '</p></div>' +
                            '<div class="kv"><small>Keterangan</small><p>' + esc(report.keterangan) + '</p></div>' +
                            '<div class="kv"><small>Gambar</small>' + renderFotoHtml(report.foto) + '</div>';
                    }

                    var currentStatus = (report.status || '').toLowerCase();
                    form.querySelectorAll('input[name="status"]').forEach(function (radio) {
                        if ((radio.value === 'ditolak' && currentStatus === 'ditolak') ||
                            (radio.value === 'diproses' && currentStatus.indexOf('proses') !== -1) ||
                            (radio.value === 'selesai' && currentStatus === 'selesai') ||
                            (radio.value.toLowerCase() === currentStatus)) {
                            radio.checked = true;
                        }
                    });

                    form.addEventListener('submit', function (e) {
                        e.preventDefault();
                        var checked = form.querySelector('input[name="status"]:checked');
                        if (!checked) {
                            showBanner(form, 'error', 'Pilih status penanganan terlebih dahulu.');
                            return;
                        }
                        var map = {
                            ditolak: 'Ditolak',
                            diproses: 'Sedang Diproses',
                            selesai: 'Selesai'
                        };
                        var newStatus = map[checked.value] || checked.value;

                        apiRequest('laporan/' + report.id_laporan + '/status', {
                            method: 'PATCH',
                            body: { status: newStatus }
                        }).then(function () {
                            setFlash('success', 'Status laporan "' + report.judul + '" diperbarui menjadi "' + newStatus + '".');
                            window.location.href = 'lap-detail-pengurus.html?id=' + report.id_laporan;
                        }).catch(function (err) {
                            showBanner(form, 'error', err.message || 'Gagal memperbarui status.');
                        });
                    });
                });
            }).catch(function (err) {
                if (wrap) showBanner(wrap, 'error', err.message || 'Gagal memuat detail laporan.');
            });
        });
    }

    function initProfil(role) {
        var form = document.querySelector('form.profil');
        if (!form) return;

        var namaEl = document.getElementById('nama');
        var usernameEl = document.getElementById('username');
        var emailEl = document.getElementById('email');
        var telpEl = document.getElementById('telp');
        var cardName = document.querySelector('.akun h2');
        var cardUname = document.querySelector('.akun .akun-info:last-of-type b');

        function syncCard(u) {
            if (cardName) cardName.textContent = u.nama_lengkap;
            if (cardUname) cardUname.textContent = u.username;
        }

        requireAuth(role).then(function (user) {
            if (!user) return;
            if (namaEl) namaEl.value = user.nama_lengkap || '';
            if (usernameEl) usernameEl.value = user.username || '';
            if (emailEl) emailEl.value = user.email || '';
            if (telpEl) telpEl.value = user.no_telepon || '';
            syncCard(user);

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var newNama = namaEl ? namaEl.value.trim() : '';
                var newUname = usernameEl ? usernameEl.value.trim() : '';
                var newEmail = emailEl ? emailEl.value.trim() : '';
                var newTelp = telpEl ? telpEl.value.trim() : '';

                if (!newNama || !newUname || !newEmail || !newTelp) {
                    showBanner(form, 'error', 'Semua kolom profil wajib diisi.');
                    return;
                }

                apiRequest('me', {
                    method: 'PATCH',
                    body: {
                        nama_lengkap: newNama,
                        username: newUname,
                        email: newEmail,
                        no_telepon: newTelp
                    }
                }).then(function (res) {
                    var updatedUser = res && res.data ? res.data : {
                        nama_lengkap: newNama,
                        username: newUname,
                        email: newEmail,
                        no_telepon: newTelp
                    };
                    syncCard(updatedUser);
                    showBanner(form, 'success', 'Perubahan profil berhasil disimpan.');
                }).catch(function (err) {
                    showBanner(form, 'error', err.message || 'Gagal memperbarui profil.');
                });
            });
        });
    }

    bindLogout();

    var page = getCurrentPage();
    if (page === 'login-warga.html') initLogin('warga');
    else if (page === 'login-pengurus.html') initLogin('pengurus');
    else if (page === 'regist-warga.html') initRegister('warga');
    else if (page === 'home-warga.html') initHome('warga');
    else if (page === 'home-pengurus.html') initHome('pengurus');
    else if (page === 'lap-buat-warga.html') initBuatLaporan();
    else if (page === 'lap-saya-warga.html') initLaporanSaya();
    else if (page === 'lap-daftar-pengurus.html') initDaftarPengurus();
    else if (page === 'lap-detail-pengurus.html') initDetailPengurus();
    else if (page === 'profil-warga.html') initProfil('warga');
    else if (page === 'profil-pengurus.html') initProfil('pengurus');
})();
