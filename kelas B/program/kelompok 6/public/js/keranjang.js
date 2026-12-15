(function () {
    'use strict';

    var MIN = 1, MAX = 20;
    var items = document.querySelectorAll('.citem');
    if (!items.length) return;

    var elJml      = document.getElementById('jml-item');
    var elSubtotal = document.getElementById('subtotal');
    var elTotal    = document.getElementById('total');

    function rupiah(n) {
        return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function hitungUlang() {
        var jml = 0, total = 0;
        items.forEach(function (li) {
            var harga  = parseInt(li.getAttribute('data-harga'), 10) || 0;
            var jumlah = parseInt(li.querySelector('.citem__num').textContent, 10) || 0;
            jml   += jumlah;
            total += harga * jumlah;
        });
        elJml.textContent      = jml;
        elSubtotal.textContent = rupiah(total);
        elTotal.textContent    = rupiah(total);
    }

    items.forEach(function (li) {
        var num   = li.querySelector('.citem__num');
        var input = li.querySelector('input[type="hidden"]');
        var min   = li.querySelector('.c-min');
        var plus  = li.querySelector('.c-plus');

        function set(n) {
            num.textContent = n;
            input.value = n;
            min.classList.toggle('is-min', n <= MIN);
            hitungUlang();
        }

        min.addEventListener('click', function () {
            var n = parseInt(num.textContent, 10);
            if (n > MIN) set(n - 1);
        });
        plus.addEventListener('click', function () {
            var n = parseInt(num.textContent, 10);
            if (n < MAX) set(n + 1);
        });

        min.classList.toggle('is-min', parseInt(num.textContent, 10) <= MIN);
    });
})();
