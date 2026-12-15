(function () {
    const roleLabels = {
        STAFF: 'Staf',
        SEKRETARIS: 'Sekretaris',
        BENDAHARA: 'Bendahara',
        ADMIN: 'Admin',
    };

    const dashboardByRole = {
        STAFF: '/dashboard/staf',
        SEKRETARIS: '/dashboard/staf',
        BENDAHARA: '/dashboard/staf',
        ADMIN: '/dashboard/staf',
    };

    function readCookie(name) {
        const cookie = document.cookie
            .split('; ')
            .find((value) => value.startsWith(`${name}=`));

        return cookie ? decodeURIComponent(cookie.substring(name.length + 1)) : null;
    }

    async function csrfToken() {
        const response = await fetch('/sanctum/csrf-cookie', {
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('Tidak dapat menyiapkan perlindungan keamanan. Muat ulang halaman.');
        }

        const token = readCookie('XSRF-TOKEN');

        if (!token) {
            throw new Error('Token keamanan tidak ditemukan. Muat ulang halaman.');
        }

        return token;
    }

    async function apiRequest(url, options) {
        const requestOptions = {
            ...options,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                ...(options && options.headers ? options.headers : {}),
            },
        };

        if (requestOptions.method && requestOptions.method !== 'GET') {
            requestOptions.headers['X-XSRF-TOKEN'] = await csrfToken();
        }

        const response = await fetch(url, requestOptions);
        const result = await response.json().catch(() => ({}));

        if (response.status === 401) {
            window.location.assign('/login');
            throw new Error('Sesi login berakhir. Silakan login kembali.');
        }

        if (!response.ok) {
            const error = new Error(result.message || 'Permintaan gagal. Silakan coba lagi.');
            error.status = response.status;
            error.errors = result.errors || {};
            error.data = result;

            throw error;
        }

        return result;
    }

    function showPageError(message) {
        let error = document.getElementById('session-auth-error');

        if (!error) {
            error = document.createElement('p');
            error.id = 'session-auth-error';
            error.setAttribute('role', 'alert');
            error.className = 'session-auth-error';
            document.body.prepend(error);
        }

        error.textContent = message;
    }

    function setUserDetails(user) {
        const label = `${user.name} · ${roleLabels[user.role] || user.role}`;

        document.querySelectorAll(
            '.staf-account span, .bendahara-account span, .kategori-account span, .produk-account span, .orders-account span, .verification-account span',
        ).forEach((element) => {
            element.textContent = label;
        });

        const welcomeHeading = document.querySelector('.staf-title h1');

        if (welcomeHeading && welcomeHeading.textContent.trim().startsWith('Selamat Datang')) {
            welcomeHeading.textContent = `Selamat Datang, ${user.name}`;
        }
    }

    async function logout(event) {
        event.preventDefault();

        const link = event.currentTarget;
        link.setAttribute('aria-disabled', 'true');

        try {
            await apiRequest('/api/logout', { method: 'POST' });
            window.location.assign('/login');
        } catch (error) {
            showPageError(error.message);
            link.removeAttribute('aria-disabled');
        }
    }

    window.WebBempAuth = {
        apiRequest,
        showPageError,
    };

    document.addEventListener('DOMContentLoaded', async () => {
        document.querySelectorAll('a').forEach((link) => {
            if (link.textContent.trim().toLocaleLowerCase('id-ID') === 'logout') {
                link.addEventListener('click', logout);
            }
        });

        try {
            const result = await apiRequest('/api/me', { method: 'GET' });
            const user = result.data;

            if (!user || !dashboardByRole[user.role]) {
                throw new Error('Role akun tidak dikenali. Hubungi admin.');
            }

            setUserDetails(user);

            if (user.must_change_password && window.location.pathname !== '/ganti-password') {
                window.location.assign('/ganti-password');
            }
        } catch (error) {
            if (window.location.pathname === '/login') {
                return;
            }

            if (error.message !== 'Sesi login berakhir. Silakan login kembali.') {
                showPageError(error.message);
            }
        }
    });
})();
