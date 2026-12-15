CREATE DATABASE IF NOT EXISTS shelfthree_db;
USE shelfthree_db;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    nim_username VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('mahasiswa', 'petugas') NOT NULL DEFAULT 'mahasiswa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE books (
    book_id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    kode_rak VARCHAR(20) NOT NULL,
    stok INT NOT NULL DEFAULT 0
);

CREATE TABLE loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    jatuh_tempo DATE NOT NULL,
    tanggal_kembali DATE NULL,
    status ENUM('dipinjam', 'dikembalikan') NOT NULL DEFAULT 'dipinjam',
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE RESTRICT
);

INSERT INTO users (nim_username, nama, password, role) VALUES
('1313625075', 'Adrian Restu Permana', '$2y$12$x/57Kx7hLDcz6Ig2qJleSuaqOhLkSbnKMEi781ZVzHPRxy3RDdR2W', 'mahasiswa'),
('1313625041', 'Satya Firman Ashari', '$2y$12$x/57Kx7hLDcz6Ig2qJleSuaqOhLkSbnKMEi781ZVzHPRxy3RDdR2W', 'mahasiswa'),
('petugas01', 'Petugas Perpustakaan', '$2y$12$x/57Kx7hLDcz6Ig2qJleSuaqOhLkSbnKMEi781ZVzHPRxy3RDdR2W', 'petugas');

INSERT INTO books (judul, penulis, kategori, kode_rak, stok) VALUES
('Clean Code', 'Robert C. Martin', 'Pemrograman', 'Rak A-1', 3),
('Database System Concepts', 'Abraham Silberschatz', 'Basis Data', 'Rak B-2', 2),
('Algoritma dan Pemrograman C++', 'Rinaldi Munir', 'Algoritma', 'Rak A-3', 4),
('Introduction to Algorithms', 'Thomas H. Cormen', 'Algoritma', 'Rak A-4', 1),
('Don''t Make Me Think', 'Steve Krug', 'UI/UX Design', 'Rak C-1', 0);

INSERT INTO loans (user_id, book_id, tanggal_pinjam, jatuh_tempo, status) VALUES
(2, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'dipinjam');
