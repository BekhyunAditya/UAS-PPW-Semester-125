</main>

<?php ?>
<?php if (empty($hideSiteFooter)): ?>
<footer class="site-footer">
    <div class="footer-scene" aria-hidden="true">
        <img src="/shelfthree/public/img/char-walk.gif" alt="" class="footer-char footer-right">
        <img src="/shelfthree/public/img/char-wave.gif" alt="" class="footer-char footer-left">
    </div>
    <div class="footer-bar">
        <strong>ShelfThree</strong> &mdash; Sistem Peminjaman Buku Perpustakaan<br>
        <small>&copy; <?= date('Y') ?> Kelompok 3 &middot; Ilmu Komputer B 2025 &middot; Universitas Negeri Jakarta</small>
    </div>
</footer>
<?php endif; ?>

<script src="/shelfthree/public/js/app.js"></script>
</body>
</html>
