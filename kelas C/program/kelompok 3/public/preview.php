<?php
// HANYA untuk uji tampilan saat pengembangan. Hapus sebelum website online.
$folderViews = realpath(__DIR__ . '/../app/Views');
$halaman = $_GET['page'] ?? '';

if ($halaman !== '') {
    $file = realpath($folderViews . '/' . $halaman . '.html');
    if ($file !== false && str_starts_with($file, $folderViews)) {
        readfile($file);
        exit;
    }
    echo "<p>Halaman <b>" . htmlspecialchars($halaman) . "</b> tidak ditemukan.</p>";
}

echo "<h2>Daftar halaman</h2>";
foreach (['auth', 'pages', 'legal'] as $grup) {
    echo "<h3>$grup</h3><ul>";
    foreach (glob("$folderViews/$grup/*.html") as $f) {
        $nama = basename($f, '.html');
        $link = htmlspecialchars("$grup/$nama");
        echo "<li><a href=\"/preview.php?page=$link\">$nama</a></li>";
    }
    echo "</ul>";
}