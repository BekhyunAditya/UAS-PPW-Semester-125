(() => {
    async function getJson(url) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(result.message || 'Program kerja gagal dimuat.');
        }

        return result;
    }

    const daftar = document.getElementById('proker-daftar');
    const pesan = document.getElementById('proker-pesan');
    const template = document.getElementById('proker-kartu');
    const filter = document.querySelectorAll('.work-filter [data-filter]');
    let program;
    let kategori = 'all';

    function tampilkan() {
        if (!program || !daftar || !template) {
            return;
        }

        const terlihat = program.filter((item) => kategori === 'all' || item.kategori.toLowerCase() === kategori);
        daftar.replaceChildren(...terlihat.map((item) => {
            const kartu = template.content.cloneNode(true);
            kartu.querySelector('h3').textContent = item.judul;
            kartu.querySelector('p').textContent = item.ringkasan || item.deskripsi;

            if (item.gambar_url) {
                kartu.querySelector('img').src = item.gambar_url;
            } else {
                kartu.querySelector('.work-image').remove();
            }

            return kartu;
        }));

        if (pesan) {
            pesan.textContent = terlihat.length ? '' : 'Belum ada program kerja pada kategori ini.';
        }
    }

    filter.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            kategori = tombol.dataset.filter;
            filter.forEach((opsi) => {
                opsi.classList.toggle('active', opsi === tombol);
                opsi.setAttribute('aria-pressed', opsi === tombol);
            });
            tampilkan();
        });
    });

    function initHomePrograms() {
        const container = document.getElementById('home-program-container');

        if (!container) {
            return;
        }

        getJson('/api/proker')
            .then(({ data }) => {
                const items = (data || []).slice(0, 3);

                if (items.length === 0) {
                    return;
                }

                container.replaceChildren(...items.map((item) => {
                    const card = document.createElement('div');
                    card.className = 'program-card';

                    if (item.gambar_url) {
                        const imageWrap = document.createElement('div');
                        imageWrap.className = 'program-image';

                        const image = document.createElement('img');
                        image.src = item.gambar_url;
                        image.alt = item.judul;
                        imageWrap.append(image);
                        card.append(imageWrap);
                    }

                    const info = document.createElement('div');
                    info.className = 'program-info';

                    const title = document.createElement('h3');
                    title.textContent = item.judul;

                    const summary = document.createElement('p');
                    summary.textContent = item.ringkasan || item.deskripsi || '';

                    const link = document.createElement('a');
                    link.href = '/program-kerja';
                    link.textContent = 'Lihat Detail →';

                    info.append(title, summary, link);
                    card.append(info);

                    return card;
                }));
            })
            .catch(() => {});
    }

    if (daftar) {
        getJson('/api/proker').then(({ data }) => {
            program = data;
            tampilkan();
        }).catch((error) => {
            if (pesan) {
                pesan.textContent = error.message;
            }
        });
    }

    initHomePrograms();
})();
