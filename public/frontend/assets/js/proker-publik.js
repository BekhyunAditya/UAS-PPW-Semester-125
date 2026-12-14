(() => {
    const { apiRequest } = window.WebBempAuth;
    const daftar = document.getElementById('proker-daftar');
    const pesan = document.getElementById('proker-pesan');
    const template = document.getElementById('proker-kartu');
    const filter = document.querySelectorAll('.work-filter [data-filter]');
    let program;
    let kategori = 'all';

    function tampilkan() {
        if (!program) {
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
        pesan.textContent = terlihat.length ? '' : 'Belum ada program kerja pada kategori ini.';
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

    apiRequest('/api/proker').then(({ data }) => {
        program = data;
        tampilkan();
    }).catch((error) => {
        pesan.textContent = error.message;
    });
})();
