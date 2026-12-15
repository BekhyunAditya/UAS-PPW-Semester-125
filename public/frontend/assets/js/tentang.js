(function () {
    const image = document.getElementById('tentang-image');

    if (!image) {
        return;
    }

    async function getJson(url) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(result.message || 'Profil gagal dimuat.');
        }

        return result;
    }

    function setText(id, value) {
        const element = document.getElementById(id);

        if (element && value) {
            element.textContent = value;
        }
    }

    getJson('/api/profil-bemp')
        .then((result) => {
            const profile = result.data;

            if (!profile) {
                return;
            }

            if (profile.gambar_url) {
                image.src = profile.gambar_url;
            }

            setText('tentang-deskripsi', profile.deskripsi);

            const visi = document.getElementById('tentang-visi');
            if (visi && profile.visi) {
                visi.textContent = profile.visi;
            }

            const misi = document.getElementById('tentang-misi');
            if (misi && profile.misi) {
                misi.textContent = profile.misi;
                misi.style.whiteSpace = 'pre-wrap';
            }
        })
        .catch(() => {});
})();
