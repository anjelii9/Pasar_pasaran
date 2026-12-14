<?php
// Salin file ini jadi config.php lalu isi sesuai lingkungan lu.
// config.php sudah ada di .gitignore, jadi password dan kredensial email tidak ikut ke repositori.
declare(strict_types=1);

// ---------- Database (default Laragon) ----------
const DB_HOST = 'localhost';
const DB_NAME = 'peken_bali';
const DB_USER = 'root';   // default Laragon
const DB_PASS = '';       // default Laragon: kosong

// true = tampilkan pesan error asli di halaman. Pakai HANYA saat develop, wajib false saat dipakai beneran.
const DEBUG = false;

// Alamat situs (tanpa garis miring di akhir). Dipakai untuk tombol/link di dalam email.
// Contoh Laragon: 'http://localhost/peken' (kalau foldernya bernama "peken") atau 'http://peken.test'
const URL_SITUS = 'http://localhost/peken';

// ---------- Akun admin pertama ----------
// Dibuat otomatis saat halaman Login dibuka dan BELUM ada admin sama sekali.
// Wajib ganti password-nya (minimal 8 karakter). Setelah login, password bisa diubah di menu Akun.
const ADMIN_NAMA_AWAL     = 'Admin Pasar Pasaran';
const ADMIN_EMAIL_AWAL    = 'admin@contoh.ac.id';
const ADMIN_PASSWORD_AWAL = 'ganti-password-ini';

// ---------- Identitas & pilihan di formulir ----------
const NAMA_ACARA = 'Pasar Pasaran';

const KATEGORI = [
    'Makanan & Minuman',
    'Fashion & Aksesori',
    'Kerajinan & Dekorasi',
    'Kecantikan & Perawatan',
    'Jasa & Hiburan',
    'Lainnya',
];

const FASILITAS = ['Listrik', 'Meja', 'Kursi', 'Tenda / canopy', 'Akses air bersih'];

const MAKS_PENJAGA = 5;   // jumlah maksimal anggota penjaga stand per booth

// ---------- Email otomatis (SMTP) ----------
// Kosongkan SMTP_HOST kalau belum mau kirim email: pesan tetap TERSIMPAN (bisa dilihat dan dikirim ulang dari admin).
//
// Contoh Gmail  : host 'smtp.gmail.com', port 587, enkripsi 'tls',
//                 user = alamat Gmail, pass = App Password 16 huruf (bukan password login biasa)
// Contoh Mailpit: host '127.0.0.1', port 1025, enkripsi '', user & pass kosong
//                 (email cuma tertangkap di komputer lu, cocok buat uji coba dan video demo)
const SMTP_HOST           = '';
const SMTP_PORT           = 587;
const SMTP_ENKRIPSI       = 'tls';   // 'tls' (port 587), 'ssl' (port 465), atau '' (tanpa enkripsi)
const SMTP_USER           = '';
const SMTP_PASS           = '';
const SMTP_DARI_EMAIL     = '';      // alamat pengirim; kosong = pakai SMTP_USER
const SMTP_DARI_NAMA      = 'Pasar Pasaran';
const SMTP_VERIFIKASI_SSL = true;    // kalau error "certificate verify failed" di Windows, ubah ke false (hanya untuk uji coba lokal)