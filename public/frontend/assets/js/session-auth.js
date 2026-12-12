(function () {
    const roleLabels = {
        STAFF: 'Staf',
        SEKRETARIS: 'Sekretaris',
        BENDAHARA: 'Bendahara',
        ADMIN: 'Admin',
    };

    const dashboardByRole = {
        STAFF: '/frontend/assets/staf/staf.html',
        SEKRETARIS: '/frontend/assets/staf/staf.html',
        BENDAHARA: '/frontend/assets/bendahara/bendahara.html',
        ADMIN: '/frontend/assets/staf/staf.html',
    };

    const sectionRoles = {
        UMUM: ['STAFF', 'SEKRETARIS', 'BENDAHARA', 'ADMIN'],
        SEKRETARIS: ['SEKRETARIS', 'ADMIN'],
        BENDAHARA: ['BENDAHARA', 'ADMIN'],
        ADMIN: ['ADMIN'],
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
            throw new Error(result.message || 'Permintaan gagal. Silakan coba lagi.');
        }

        return result;
    }

    function rolesForPath(path) {
        if (path.includes('/assets/bendahara/')) {
            return ['BENDAHARA', 'ADMIN'];
        }

        if (path.includes('/assets/sekretaris/')) {
            return ['SEKRETARIS', 'ADMIN'];
        }

        if (
            path.includes('/assets/admin/kelola-pengumuman.html')
            || path.includes('/assets/admin/form-pengumuman.html')
        ) {
            return ['SEKRETARIS', 'ADMIN'];
        }

        if (path.includes('/assets/admin/')) {
            return ['ADMIN'];
        }

        if (path.endsWith('/assets/staf/laporan-keuangan-staf.html')) {
            return ['BENDAHARA', 'ADMIN'];
        }

        return null;
    }

    function allowedRolesForSection(heading) {
        const name = heading.textContent.trim().toLocaleUpperCase('id-ID');

        return sectionRoles[name] || sectionRoles.UMUM;
    }

    function isSectionHeading(element) {
        return element.matches(
            '.staf-sidebar-title, .sidebar-heading, .kategori-menu-group h4, .produk-menu-group h4, .orders-sidebar-group h4, .verification-sidebar-group h4',
        );
    }

    function filterLinks(links, userRole, allowedRoles) {
        links.forEach((link) => {
            const path = new URL(link.href, window.location.origin).pathname;
            const pathRoles = rolesForPath(path);
            const permittedRoles = pathRoles
                ? allowedRoles.filter((role) => pathRoles.includes(role))
                : allowedRoles;

            link.hidden = !permittedRoles.includes(userRole);
        });
    }

    function filterSidebar(userRole) {
        document.querySelectorAll('aside').forEach((sidebar) => {
            const sectionedLinks = new Set();
            const headings = [...sidebar.querySelectorAll(
                '.staf-sidebar-title, .sidebar-heading, .kategori-menu-group h4, .produk-menu-group h4, .orders-sidebar-group h4, .verification-sidebar-group h4',
            )];

            headings.forEach((heading) => {
                const allowedRoles = allowedRolesForSection(heading);
                const container = heading.closest(
                    '.sidebar-group, .kategori-menu-group, .produk-menu-group, .orders-sidebar-group, .verification-sidebar-group',
                );

                if (container) {
                    const links = [...container.querySelectorAll('a[href]')];
                    links.forEach((link) => sectionedLinks.add(link));
                    filterLinks(links, userRole, allowedRoles);
                    heading.hidden = !allowedRoles.includes(userRole)
                        || !links.some((link) => !link.hidden);

                    return;
                }

                const links = [];
                let sibling = heading.nextElementSibling;

                while (sibling && !isSectionHeading(sibling)) {
                    if (sibling.matches('a[href]')) {
                        links.push(sibling);
                    } else if (sibling.querySelectorAll) {
                        sibling.querySelectorAll('a[href]').forEach((link) => links.push(link));
                    }

                    sibling = sibling.nextElementSibling;
                }

                links.forEach((link) => sectionedLinks.add(link));
                filterLinks(links, userRole, allowedRoles);
                heading.hidden = !allowedRoles.includes(userRole)
                    || !links.some((link) => !link.hidden);
            });

            const groupedLinks = new Set(
                [...sidebar.querySelectorAll('.sidebar-group, .kategori-menu-group, .produk-menu-group, .orders-sidebar-group, .verification-sidebar-group')]
                    .flatMap((group) => [...group.querySelectorAll('a[href]')]),
            );
            const ungroupedLinks = [...sidebar.querySelectorAll('a[href]')]
                .filter((link) => !groupedLinks.has(link) && !sectionedLinks.has(link));

            filterLinks(
                ungroupedLinks,
                userRole,
                sectionRoles.UMUM,
            );
        });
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
            filterSidebar(user.role);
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
