(function () {
    async function getJson(url) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(result.message || 'Pengumuman gagal dimuat.');
        }

        return result;
    }

    function formatDate(value) {
        if (!value) {
            return '';
        }

        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            timeZone: 'Asia/Jakarta',
        }).format(new Date(value));
    }

    function excerpt(text, limit) {
        const clean = (text || '').replace(/\s+/g, ' ').trim();

        return clean.length > limit ? `${clean.slice(0, limit).trimEnd()}…` : clean;
    }

    const categoryTagClasses = {
        OPEN_RECRUITMENT: 'recruitment-tag',
        RAPAT: 'meeting-tag',
        KEGIATAN: 'activity-tag',
    };

    async function loadPublicAnnouncements() {
        const result = await getJson('/api/pengumuman');

        return result.data || [];
    }

    function initPublicList() {
        const list = document.getElementById('announcement-list-public');

        if (!list) {
            return;
        }

        const filterContainer = document.getElementById('announcement-filter');
        let announcements = [];
        let selectedCategory = 'all';

        function renderFilters() {
            if (!filterContainer) {
                return;
            }

            const categoryLabels = new Map();

            announcements.forEach((announcement) => {
                if (announcement.kategori && !categoryLabels.has(announcement.kategori)) {
                    categoryLabels.set(
                        announcement.kategori,
                        announcement.kategori_label || announcement.kategori,
                    );
                }
            });
            const categories = [...categoryLabels.entries()];
            filterContainer.replaceChildren();

            const allButton = document.createElement('button');
            allButton.type = 'button';
            allButton.className = `announcement-filter-btn${selectedCategory === 'all' ? ' active' : ''}`;
            allButton.dataset.filter = 'all';
            allButton.textContent = 'Semua';
            allButton.addEventListener('click', () => {
                selectedCategory = 'all';
                renderFilters();
                renderList();
            });
            filterContainer.append(allButton);

            categories.forEach(([category, label]) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `announcement-filter-btn${selectedCategory === category ? ' active' : ''}`;
                button.dataset.filter = category;
                button.textContent = label;
                button.addEventListener('click', () => {
                    selectedCategory = category;
                    renderFilters();
                    renderList();
                });
                filterContainer.append(button);
            });
        }

        function renderList() {
            const visible = announcements.filter((announcement) => (
                selectedCategory === 'all' || announcement.kategori === selectedCategory
            ));

            list.replaceChildren();

            if (visible.length === 0) {
                const empty = document.createElement('p');
                empty.textContent = 'Belum ada pengumuman yang diterbitkan.';
                list.append(empty);
                return;
            }

            visible.forEach((announcement) => {
                const item = document.createElement('article');
                item.className = 'announcement-item';
                item.dataset.category = announcement.kategori || '';

                if (announcement.gambar_url) {
                    const imageWrap = document.createElement('div');
                    imageWrap.className = 'announcement-item-image';

                    const image = document.createElement('img');
                    image.src = announcement.gambar_url;
                    image.alt = announcement.judul;
                    imageWrap.append(image);
                    item.append(imageWrap);
                }

                const content = document.createElement('div');
                content.className = 'announcement-item-content';

                const meta = document.createElement('div');
                meta.className = 'announcement-meta';

                const tag = document.createElement('span');
                tag.className = `announcement-category ${categoryTagClasses[announcement.kategori] || ''}`.trim();
                tag.textContent = announcement.kategori_label || announcement.kategori || '-';

                const date = document.createElement('span');
                date.className = 'announcement-date';
                date.textContent = formatDate(announcement.tanggal_publikasi);

                meta.append(tag, date);

                const title = document.createElement('h3');
                title.textContent = announcement.judul;

                const summary = document.createElement('p');
                summary.textContent = excerpt(announcement.isi, 160);

                const link = document.createElement('a');
                link.href = `/pengumuman/${announcement.id_pengumuman}`;
                link.className = 'announcement-read-more';
                link.textContent = 'Baca Selengkapnya →';

                content.append(meta, title, summary, link);
                item.append(content);
                list.append(item);
            });
        }

        loadPublicAnnouncements()
            .then((items) => {
                announcements = items;
                renderFilters();
                renderList();
            })
            .catch(() => {
                list.replaceChildren();
                const error = document.createElement('p');
                error.textContent = 'Pengumuman belum dapat dimuat. Silakan muat ulang halaman.';
                list.append(error);
            });
    }

    function initHomeLatest() {
        const container = document.getElementById('home-announcement-container');

        if (!container) {
            return;
        }

        loadPublicAnnouncements()
            .then((items) => {
                const latest = items.slice(0, 3);
                container.replaceChildren();

                if (latest.length === 0) {
                    const empty = document.createElement('p');
                    empty.textContent = 'Belum ada pengumuman yang diterbitkan.';
                    container.append(empty);
                    return;
                }

                latest.forEach((announcement) => {
                    const card = document.createElement('div');
                    card.className = 'announcement-card';

                    if (announcement.gambar_url) {
                        const imageWrap = document.createElement('div');
                        imageWrap.className = 'announcement-image';

                        const image = document.createElement('img');
                        image.src = announcement.gambar_url;
                        image.alt = announcement.judul;
                        imageWrap.append(image);
                        card.append(imageWrap);
                    }

                    const info = document.createElement('div');
                    info.className = 'announcement-info';

                    const date = document.createElement('span');
                    date.className = 'announcement-date';
                    date.textContent = formatDate(announcement.tanggal_publikasi);

                    const title = document.createElement('h3');
                    title.textContent = announcement.judul;

                    info.append(date, title);

                    const link = document.createElement('a');
                    link.href = `/pengumuman/${announcement.id_pengumuman}`;
                    link.className = 'announcement-link';
                    link.textContent = 'Baca Selengkapnya →';

                    card.append(info, link);
                    container.append(card);
                });
            })
            .catch(() => {
                container.replaceChildren();
                const error = document.createElement('p');
                error.textContent = 'Pengumuman belum dapat dimuat.';
                container.append(error);
            });
    }

    function initDetail() {
        const body = document.getElementById('announcement-detail-body');

        if (!body) {
            return;
        }

        const article = document.getElementById('announcement-detail-article');
        const notFound = document.getElementById('announcement-detail-notfound');
        const loading = document.getElementById('announcement-detail-loading');
        const bannerTitle = document.getElementById('announcement-detail-title');
        const breadcrumb = document.getElementById('announcement-detail-breadcrumb');
        const image = document.getElementById('announcement-detail-image');
        const category = document.getElementById('announcement-detail-category');
        const date = document.getElementById('announcement-detail-date');
        const segments = window.location.pathname.split('/').filter(Boolean);
        const id = segments[segments.length - 1];

        function showNotFound() {
            loading.hidden = true;
            article.hidden = true;
            notFound.hidden = false;
        }

        if (!id || !/^\d+$/.test(id)) {
            showNotFound();
            return;
        }

        getJson(`/api/pengumuman/${id}`)
            .then((result) => {
                const announcement = result.data;

                document.title = `${announcement.judul} | BEMP Ilmu Komputer`;
                bannerTitle.textContent = announcement.judul;
                breadcrumb.textContent = announcement.judul;
                category.textContent = announcement.kategori_label || announcement.kategori || '-';
                category.className = `announcement-category ${categoryTagClasses[announcement.kategori] || ''}`.trim();
                date.textContent = formatDate(announcement.tanggal_publikasi);
                body.textContent = announcement.isi || '';

                if (announcement.gambar_url) {
                    image.src = announcement.gambar_url;
                    image.alt = announcement.judul;
                    image.hidden = false;
                }

                loading.hidden = true;
                article.hidden = false;
            })
            .catch(showNotFound);
    }

    initPublicList();
    initHomeLatest();
    initDetail();
})();
