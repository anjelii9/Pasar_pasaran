-- Pasar Pasaran - skema database
-- Jalankan di HeidiSQL / phpMyAdmin (Laragon) atau: mysql -u root < database.sql
CREATE DATABASE IF NOT EXISTS peken_bali
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE peken_bali;

-- Akun login. Peran: 'user' (calon tenant) atau 'admin' (pengelola event).
-- Password disimpan sebagai hash (password_hash PHP), bukan teks asli.
CREATE TABLE IF NOT EXISTS pengguna (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama            VARCHAR(60)  NOT NULL,
  email           VARCHAR(120) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  peran           VARCHAR(10)  NOT NULL DEFAULT 'user',
  gagal_login     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  terkunci_sampai DATETIME     NULL,
  dibuat_pada     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pengguna_email (email),
  CONSTRAINT ck_pengguna_peran CHECK (peran IN ('user', 'admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data pendaftaran tenant/UMKM.
-- UNIQUE pada nomor_stand = tidak boleh ada dua tenant dengan nomor stand yang sama
-- (NULL boleh banyak: yang belum atau tidak mendapat stand).
CREATE TABLE IF NOT EXISTS tenant (
  id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id             INT UNSIGNED NULL,
  nama_pemilik            VARCHAR(60)   NOT NULL,
  nama_brand              VARCHAR(80)   NOT NULL,
  email                   VARCHAR(120)  NOT NULL,
  whatsapp                VARCHAR(15)   NOT NULL,
  alamat                  VARCHAR(255)  NOT NULL,
  kategori                VARCHAR(40)   NOT NULL,
  produk                  VARCHAR(300)  NOT NULL,
  deskripsi               VARCHAR(1000) NOT NULL,
  konsep_booth            VARCHAR(1000) NOT NULL,
  fasilitas               VARCHAR(200)  NOT NULL DEFAULT '',
  fasilitas_lain          VARCHAR(200)  NOT NULL DEFAULT '',
  jumlah_penjaga          TINYINT UNSIGNED NOT NULL DEFAULT 1,
  foto_produk             VARCHAR(80)   NULL,
  dokumen                 VARCHAR(80)   NULL,
  biaya                   INT UNSIGNED  NOT NULL,
  setuju_biaya            TINYINT(1)    NOT NULL DEFAULT 0,
  status                  VARCHAR(12)   NOT NULL DEFAULT 'menunggu',
  nomor_stand             VARCHAR(10)   NULL,
  alasan                  VARCHAR(500)  NULL,
  ditinjau_pada           DATETIME      NULL,
  status_bayar            VARCHAR(20)   NOT NULL DEFAULT 'belum',
  bukti_bayar             VARCHAR(80)   NULL,
  catatan_bayar           VARCHAR(300)  NULL,
  bayar_diunggah_pada     DATETIME      NULL,
  bayar_diverifikasi_pada DATETIME      NULL,
  dibuat_pada             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tenant_stand (nomor_stand),
  KEY idx_tenant_pengguna (pengguna_id),
  KEY idx_tenant_status (status),
  CONSTRAINT fk_tenant_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE SET NULL,
  CONSTRAINT ck_tenant_status CHECK (status IN ('menunggu', 'disetujui', 'ditolak')),
  CONSTRAINT ck_tenant_bayar CHECK (status_bayar IN ('belum', 'menunggu_verifikasi', 'lunas'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifikasi di dashboard user (keputusan admin, verifikasi pembayaran).
CREATE TABLE IF NOT EXISTS notifikasi (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT UNSIGNED NOT NULL,
  tenant_id   INT UNSIGNED NULL,
  judul       VARCHAR(120) NOT NULL,
  isi         VARCHAR(600) NOT NULL,
  dibaca      TINYINT(1)   NOT NULL DEFAULT 0,
  dibuat_pada DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_pengguna (pengguna_id),
  CONSTRAINT fk_notif_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pengaturan yang dikelola admin (judul hero, tanggal event, harga, rekening, kontak, dll).
-- Nilai awal ada di fungsi.php (pengaturan_awal) dan dipakai selama belum diubah admin.
CREATE TABLE IF NOT EXISTS pengaturan (
  kunci VARCHAR(40) PRIMARY KEY,
  nilai TEXT        NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jadwal event. jenis: 'persiapan' (untuk tenant) atau 'acara' (rundown hari H).
CREATE TABLE IF NOT EXISTS jadwal (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  jenis      VARCHAR(10)  NOT NULL DEFAULT 'persiapan',
  waktu      VARCHAR(80)  NOT NULL,
  judul      VARCHAR(120) NOT NULL,
  keterangan VARCHAR(300) NULL,
  urutan     SMALLINT     NOT NULL DEFAULT 0,
  CONSTRAINT ck_jadwal_jenis CHECK (jenis IN ('persiapan', 'acara'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Peraturan dan informasi tambahan. untuk: 'tenant' (ketentuan tenant) atau 'umum' (informasi event).
CREATE TABLE IF NOT EXISTS peraturan (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  untuk  VARCHAR(10)   NOT NULL DEFAULT 'tenant',
  judul  VARCHAR(120)  NOT NULL,
  isi    VARCHAR(1000) NOT NULL,
  urutan SMALLINT      NOT NULL DEFAULT 0,
  CONSTRAINT ck_peraturan_untuk CHECK (untuk IN ('tenant', 'umum'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Foto dokumentasi event (carousel di landing page).
CREATE TABLE IF NOT EXISTS galeri (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file        VARCHAR(80)  NOT NULL,
  keterangan  VARCHAR(150) NULL,
  urutan      SMALLINT     NOT NULL DEFAULT 0,
  dibuat_pada DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catatan setiap email keputusan: terkirim / gagal / tersimpan (SMTP belum diatur).
-- Dipakai admin untuk melihat isi email dan mengirim ulang kalau gagal.
CREATE TABLE IF NOT EXISTS pesan_email (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id   INT UNSIGNED NOT NULL,
  ke_email    VARCHAR(120) NOT NULL,
  subjek      VARCHAR(200) NOT NULL,
  isi_html    MEDIUMTEXT   NOT NULL,
  status      VARCHAR(10)  NOT NULL,
  galat       VARCHAR(255) NULL,
  dibuat_pada DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_email_tenant (tenant_id),
  CONSTRAINT fk_email_tenant FOREIGN KEY (tenant_id) REFERENCES tenant (id) ON DELETE CASCADE,
  CONSTRAINT ck_email_status CHECK (status IN ('terkirim', 'gagal', 'tersimpan'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Isi awal (hanya dimasukkan kalau tabelnya masih kosong, jadi aman dijalankan ulang).
-- Semua bisa diubah atau dihapus dari panel admin: menu Jadwal dan menu Peraturan.
-- Sesuaikan tanggalnya kalau tanggal event diubah di Pengaturan event.
-- ---------------------------------------------------------------------------
INSERT INTO jadwal (jenis, waktu, judul, keterangan, urutan)
SELECT x.jenis, x.waktu, x.judul, x.keterangan, x.urutan FROM (
  SELECT 'persiapan' AS jenis, '18 Des 2026, 16.00-17.30 WIB' AS waktu, 'Technical meeting tenant' AS judul, 'Penjelasan alur acara dan aturan area stand.' AS keterangan, 1 AS urutan
  UNION ALL SELECT 'persiapan', '19 Des 2026, 13.00-17.00 WIB', 'Setup booth', 'Tenant boleh menata booth dan menyimpan perlengkapan sesuai nomor stand.', 2
  UNION ALL SELECT 'persiapan', '20 Des 2026, 07.30-09.30 WIB', 'Registrasi ulang dan finalisasi booth', 'Tunjukkan nomor stand kepada panitia di meja registrasi.', 3
  UNION ALL SELECT 'acara', '10.00 WIB', 'Pembukaan acara', NULL, 1
  UNION ALL SELECT 'acara', '10.30 WIB', 'Market Day dibuka untuk pengunjung', NULL, 2
  UNION ALL SELECT 'acara', '12.00 WIB', 'Pertunjukan seni dan budaya Bali', NULL, 3
  UNION ALL SELECT 'acara', '15.00 WIB', 'Penampilan musik', NULL, 4
  UNION ALL SELECT 'acara', '20.30 WIB', 'Penutupan acara', NULL, 5
  UNION ALL SELECT 'acara', '21.00 WIB', 'Pembongkaran booth', 'Tenant membongkar booth setelah acara ditutup.', 6
) AS x
WHERE NOT EXISTS (SELECT 1 FROM jadwal);

INSERT INTO peraturan (untuk, judul, isi, urutan)
SELECT x.untuk, x.judul, x.isi, x.urutan FROM (
  SELECT 'tenant' AS untuk, 'Kesesuaian produk' AS judul, 'Produk yang dijual harus sesuai dengan yang didaftarkan. Dilarang menjual rokok, minuman beralkohol, dan barang berbahaya atau ilegal.' AS isi, 1 AS urutan
  UNION ALL SELECT 'tenant', 'Penataan booth', 'Booth ditata sesuai nomor stand yang diberikan panitia dan tidak boleh melewati batas area stand.', 2
  UNION ALL SELECT 'tenant', 'Kehadiran dan waktu', 'Tenant hadir sesuai jadwal persiapan dan tidak membongkar booth sebelum acara ditutup.', 3
  UNION ALL SELECT 'tenant', 'Kebersihan', 'Tenant menjaga kebersihan area booth dan membuang sampah pada tempat yang disediakan.', 4
  UNION ALL SELECT 'tenant', 'Pembayaran', 'Biaya sewa booth dilunasi sebelum hari acara. Unggah bukti pembayaran di dashboard agar bisa diverifikasi panitia.', 5
  UNION ALL SELECT 'umum', 'Seleksi pendaftaran', 'Panitia menyeleksi pendaftaran berdasarkan kelengkapan data, kesesuaian produk, dan keragaman tenant. Hasilnya dikirim lewat email dan tampil di dashboard.', 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM peraturan);