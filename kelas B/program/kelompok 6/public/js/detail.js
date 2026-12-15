(function () {
    'use strict';

    var form = document.querySelector('.dform');
    if (!form) return;

    var harga  = parseInt(form.getAttribute('data-harga'), 10) || 0;
    var MIN = 1, MAX = 20;
    var jumlah = 1;

    var out    = document.getElementById('jumlah');
    var input  = document.getElementById('jumlah-input');
    var total  = document.getElementById('total');
    var kurang = document.getElementById('kurang');
    var tambah = document.getElementById('tambah');

    function rupiah(n) {
        return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function tampil() {
        out.textContent = jumlah;
        input.value = jumlah;
        if (total) total.textContent = rupiah(harga * jumlah);
        kurang.classList.toggle('is-min', jumlah <= MIN);
    }

    kurang.addEventListener('click', function () {
        if (jumlah > MIN) { jumlah--; tampil(); }
    });
    tambah.addEventListener('click', function () {
        if (jumlah < MAX) { jumlah++; tampil(); }
    });

    tampil();
})();