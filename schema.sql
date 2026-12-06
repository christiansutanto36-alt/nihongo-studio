CREATE DATABASE IF NOT EXISTS nihongo_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nihongo_studio;

CREATE TABLE tb_kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tb_kelas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    kanji VARCHAR(10) NOT NULL,
    level VARCHAR(50) NOT NULL,
    durasi VARCHAR(50) NOT NULL,
    format VARCHAR(30) NOT NULL,
    harga INT NOT NULL,
    kuota INT NOT NULL DEFAULT 10,
    deskripsi TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tb_user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    hp VARCHAR(20) NOT NULL,
    role ENUM('admin','pelanggan') NOT NULL DEFAULT 'pelanggan',
    email_verified TINYINT(1) NOT NULL DEFAULT 0,
    otp_hash VARCHAR(255) NULL,
    otp_expired DATETIME NULL,
    otp_percobaan INT NOT NULL DEFAULT 0,
    otp_dikirim DATETIME NULL,
    email_baru VARCHAR(100) NULL,
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tb_transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan INT NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_harga INT NOT NULL,
    metode_pembayaran VARCHAR(50) NOT NULL,
    status ENUM('menunggu','lunas') NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tb_detail (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi INT NOT NULL,
    id_kelas INT NOT NULL,
    harga INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tb_kategori (nama_kategori) VALUES ('JLPT'),('Percakapan'),('Bisnis'),('Privat'),('Workshop');

INSERT INTO tb_kelas (id_kategori, nama, kanji, level, durasi, format, harga, kuota, deskripsi) VALUES
(1, 'JLPT N5 - Pemula',     '五', 'N5',         '3 bulan',   'Grup',     850000,  10, 'Dasar hiragana, katakana, kanji awal, dan tata bahasa N5.'),
(1, 'JLPT N4 - Dasar',      '四', 'N4',         '3 bulan',   'Grup',     950000,  10, 'Lanjutan tata bahasa dan kosakata menuju level N4.'),
(1, 'JLPT N3 - Menengah',   '三', 'N3',         '4 bulan',   'Grup',     1250000, 8,  'Membaca teks lebih panjang dan latihan soal N3.'),
(1, 'JLPT N2 - Mahir',      '二', 'N2',         '4 bulan',   'Grup',     1500000, 8,  'Persiapan N2: kanji, bacaan, dan menyimak.'),
(2, 'Percakapan Harian',    '話', 'Semua',      '2 bulan',   'Grup',     750000,  10, 'Latihan bicara untuk situasi sehari-hari.'),
(3, 'Bahasa Jepang Bisnis', '商', 'N4 ke atas', '2 bulan',   'Grup',     1400000, 8,  'Keigo, email, dan percakapan di lingkungan kerja.'),
(4, 'Kelas Privat',         '個', 'Semua',      'Fleksibel', 'Privat',   300000,  5,  'Jadwal dan materi disesuaikan dengan targetmu. Harga per pertemuan.'),
(5, 'Workshop Kanji',       '漢', 'Semua',      '1 hari',    'Workshop', 200000,  15, 'Satu hari belajar cara cepat mengingat kanji.');