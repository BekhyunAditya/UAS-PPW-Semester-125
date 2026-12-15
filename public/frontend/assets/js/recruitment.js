(function () {
    async function getJson(url) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(result.message || 'Informasi pendaftaran gagal dimuat.');
        }

        return result;
    }

    function formatDate(value) {
        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            timeZone: 'Asia/Jakarta',
        }).format(new Date(value));
    }

    function setLandingStatus(element, text) {
        const dot = element.querySelector('.status-dot');
        element.replaceChildren(dot, document.createTextNode(text));
    }

    function renderRequirements(period) {
        const list = document.getElementById('recruitmentRequirements');

        if (!list) {
            return;
        }

        const lines = (period.persyaratan || '')
            .split(/\r?\n/)
            .map((line) => line.trim())
            .filter(Boolean);

        if (lines.length === 0) {
            return;
        }

        list.replaceChildren(...lines.map((line) => {
            const item = document.createElement('li');
            const check = document.createElement('span');
            check.className = 'requirement-check';
            check.textContent = '✓';
            item.append(check, document.createTextNode(` ${line}`));

            return item;
        }));
    }

    function renderDivisions(divisions) {
        const grid = document.getElementById('recruitmentDivisionGrid');

        if (!grid || !Array.isArray(divisions) || divisions.length === 0) {
            return;
        }

        grid.replaceChildren(...divisions.map((division) => {
            const card = document.createElement('div');
            card.className = 'recruitment-division-card';

            const title = document.createElement('h3');
            title.textContent = division.nama_divisi;

            const description = document.createElement('p');
            description.textContent = division.deskripsi || '';

            const link = document.createElement('a');
            link.href = '/open-recruitment/formulir';
            link.textContent = 'Lihat Detail →';

            card.append(title, description, link);

            return card;
        }));
    }

    async function initializeRecruitmentLanding() {
        const status = document.getElementById('recruitmentStatus');
        const periodLabel = document.getElementById('recruitmentPeriod');
        const applyButton = document.getElementById('recruitmentApplyButton');

        if (!status || !periodLabel || !applyButton) {
            return;
        }

        applyButton.addEventListener('click', (event) => {
            if (applyButton.getAttribute('aria-disabled') === 'true') {
                event.preventDefault();
            }
        });

        try {
            const [result, divisionResult] = await Promise.all([
                getJson('/api/periode-oprec'),
                getJson('/api/divisi').catch(() => ({ data: [] })),
            ]);
            const periods = result.data;

            renderDivisions(divisionResult.data);

            if (!Array.isArray(periods) || periods.length === 0) {
                setLandingStatus(status, 'Pendaftaran Ditutup');
                periodLabel.textContent = 'Belum ada periode pendaftaran aktif';

                return;
            }

            if (periods.length !== 1) {
                setLandingStatus(status, 'Informasi periode belum tersedia');
                periodLabel.textContent = 'Hubungi admin untuk informasi pendaftaran';

                return;
            }

            const [period] = periods;
            setLandingStatus(status, 'Pendaftaran Dibuka');
            periodLabel.textContent = `${formatDate(period.tanggal_buka)} – ${formatDate(period.tanggal_tutup)}`;
            renderRequirements(period);
            applyButton.removeAttribute('aria-disabled');
            applyButton.removeAttribute('tabindex');
        } catch (error) {
            setLandingStatus(status, 'Informasi pendaftaran gagal dimuat');
            periodLabel.textContent = error instanceof Error
                ? error.message
                : 'Silakan muat ulang halaman.';
        }
    }

    function readCookie(name) {
        const cookie = document.cookie
            .split('; ')
            .find((value) => value.startsWith(`${name}=`));

        return cookie ? decodeURIComponent(cookie.substring(name.length + 1)) : null;
    }

    function setFormMessage(element, message, type) {
        element.textContent = message;
        element.className = `registration-message ${type}`;
    }

    async function initializeRegistrationForm() {
        const form = document.getElementById('registrationForm');

        if (!form) {
            return;
        }

        const message = document.getElementById('registrationMessage');
        const periodInfo = document.getElementById('registrationPeriodInfo');
        const periodInput = document.getElementById('idPeriode');
        const firstDivision = document.getElementById('divisi1');
        const secondDivision = document.getElementById('divisi2');
        const submitButton = form.querySelector('[type="submit"]');
        let submitted = false;

        const checkDivision = () => {
            if (firstDivision.value && firstDivision.value === secondDivision.value) {
                setFormMessage(
                    message,
                    'Divisi 2 tidak boleh sama dengan Divisi 1.',
                    'error',
                );

                return false;
            }

            if (message.textContent === 'Divisi 2 tidak boleh sama dengan Divisi 1.') {
                message.textContent = '';
                message.className = 'registration-message';
            }

            return true;
        };

        firstDivision.addEventListener('change', checkDivision);
        secondDivision.addEventListener('change', checkDivision);

        try {
            const [periodResult, divisionResult] = await Promise.all([
                getJson('/api/periode-oprec'),
                getJson('/api/divisi'),
            ]);
            const periods = periodResult.data;
            const divisions = divisionResult.data;

            if (!Array.isArray(periods) || periods.length !== 1) {
                periodInfo.textContent = periods?.length > 1
                    ? 'Ada lebih dari satu periode aktif. Hubungi admin.'
                    : 'Pendaftaran belum dibuka.';

                return;
            }

            if (!Array.isArray(divisions) || divisions.length === 0) {
                periodInfo.textContent = 'Pilihan divisi belum tersedia. Hubungi admin.';

                return;
            }

            const [period] = periods;
            periodInput.value = period.id_periode;
            periodInfo.textContent = `Periode: ${period.nama_periode} (${formatDate(period.tanggal_buka)} – ${formatDate(period.tanggal_tutup)})`;

            divisions.forEach((division) => {
                firstDivision.add(new Option(division.nama_divisi, division.id_divisi));
                secondDivision.add(new Option(division.nama_divisi, division.id_divisi));
            });

            submitButton.disabled = false;
        } catch (error) {
            periodInfo.textContent = error instanceof Error
                ? error.message
                : 'Informasi pendaftaran gagal dimuat.';
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!checkDivision() || !form.reportValidity()) {
                return;
            }

            submitButton.disabled = true;

            try {
                const csrfResponse = await fetch('/sanctum/csrf-cookie', {
                    credentials: 'same-origin',
                });

                if (!csrfResponse.ok) {
                    throw new Error('Tidak dapat menyiapkan perlindungan keamanan. Muat ulang halaman.');
                }

                const csrfToken = readCookie('XSRF-TOKEN');

                if (!csrfToken) {
                    throw new Error('Token keamanan tidak ditemukan. Muat ulang halaman.');
                }

                const formData = new FormData(form);

                if (!formData.get('id_divisi_2')) {
                    formData.delete('id_divisi_2');
                }

                const response = await fetch('/api/pendaftaran', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-XSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                });
                const result = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const validationMessages = Object.values(result.errors || {}).flat();

                    setFormMessage(
                        message,
                        validationMessages.join(' ') || result.message || 'Pendaftaran gagal dikirim.',
                        'error',
                    );

                    return;
                }

                setFormMessage(
                    message,
                    `Pendaftaran berhasil dikirim. Nomor pendaftaran: ${result.data.id_pendaftaran}.`,
                    'success',
                );
                submitted = true;
            } catch (error) {
                setFormMessage(
                    message,
                    error instanceof Error ? error.message : 'Pendaftaran gagal dikirim.',
                    'error',
                );
            } finally {
                submitButton.disabled = !periodInput.value || submitted;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initializeRecruitmentLanding();
        initializeRegistrationForm();
    });
})();
