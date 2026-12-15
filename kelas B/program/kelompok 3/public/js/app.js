function confirmPinjam(judulBuku, kodeRak) {
    return confirm("Pinjam buku '" + judulBuku + "'?\nSilakan ambil buku fisiknya di " + kodeRak + ". Durasi pinjam 7 hari.");
}

function confirmReturn(namaMahasiswa, judulBuku) {
    return confirm("Konfirmasi bahwa buku '" + judulBuku + "' sudah dikembalikan secara fisik oleh " + namaMahasiswa + "?");
}
