<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

date_default_timezone_set('Asia/Jakarta');

/* =====================================================================
   Konstanta aturan. Aturan validasi HARUS sama dengan assets/script.js
   ===================================================================== */
const REGEX_NAMA_ORANG = '/^[\p{L}][\p{L}\s.\'\-]{2,59}$/u';
const REGEX_NAMA_BRAND = '/^[\p{L}\p{N}][\p{L}\p{N}\s.,&\'\-]{1,79}$/u';
const REGEX_WA         = '/^08[1-9][0-9]{7,10}$/';
const REGEX_STAND      = '/^[A-Z0-9][A-Z0-9\-]{0,9}$/';
const REGEX_BERKAS     = '/^[a-z]+_[0-9a-f]{24}\.(jpg|png|webp|pdf)$/';

const TIPE_GAMBAR  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const TIPE_DOKUMEN = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];

const BATAS_GAGAL_LOGIN = 5;      // salah password sebanyak ini -> akun dikunci sementara
const MENIT_KUNCI       = 10;
const MAKS_DIAM_DETIK   = 7200;   // sesi berakhir kalau 2 jam tidak aktif
const UPLOAD_DIR        = __DIR__ . '/uploads';

const LABEL_STATUS = ['menunggu' => 'Menunggu Konfirmasi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];
const LABEL_BAYAR  = ['belum' => 'Belum Dibayar', 'menunggu_verifikasi' => 'Menunggu Verifikasi', 'lunas' => 'Lunas'];

const HARI  = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
const BULAN = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
               7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

/* Kalau ada error yang tidak tertangani: catat ke log dan tampilkan halaman ramah. */
set_exception_handler(static function (Throwable $ex): void {
    error_log('[peken] ' . get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $detail = (defined('DEBUG') && DEBUG)
        ? '<pre style="white-space:pre-wrap;background:#fff;border:1px solid #ccc;padding:1rem">'
          . htmlspecialchars($ex->getMessage() . "\n" . $ex->getFile() . ':' . $ex->getLine(), ENT_QUOTES, 'UTF-8') . '</pre>'
        : '';
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Terjadi masalah</title></head><body style="font-family:system-ui,sans-serif;background:#FBF5EA;color:#3B261A;max-width:40rem;margin:3rem auto;padding:0 1rem">'
       . '<h1>Server lagi bermasalah</h1><p>Coba lagi sebentar ya. Kalau tetap begini, pastikan MySQL di Laragon sudah menyala dan '
       . '<code>database.sql</code> sudah dijalankan.</p>' . $detail . '</body></html>';
});

/* =====================================================================
   Database dan pembantu query
   ===================================================================== */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        // DB_DSN opsional (hanya dipakai untuk pengujian otomatis); normalnya MySQL dari DB_HOST/DB_NAME.
        $dsn = defined('DB_DSN') ? DB_DSN : 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function ambil_satu(string $sql, array $p = []): ?array
{
    $s = db()->prepare($sql);
    $s->execute($p);
    $r = $s->fetch();
    return $r === false ? null : $r;
}

function ambil_semua(string $sql, array $p = []): array
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s->fetchAll();
}

function hitung(string $sql, array $p = []): int
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return (int)$s->fetchColumn();
}

function jalankan(string $sql, array $p = []): int
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s->rowCount();
}

function sekarang(): string
{
    return date('Y-m-d H:i:s');
}

/* =====================================================================
   Pembantu tampilan dan format
   ===================================================================== */
function e(?string $teks): string
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function teks_html(?string $teks): string
{
    return nl2br(e($teks));
}

function rupiah(int|string $n): string
{
    return 'Rp' . number_format((int)$n, 0, ',', '.');
}

/** Awalan path menuju root project: '' untuk halaman biasa, '../' untuk halaman di folder admin/. */
function basis(): string
{
    $skrip = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    return str_ends_with(dirname($skrip), '/admin') ? '../' : '';
}

function arahkan(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function tanggal_id(?string $waktu): string
{
    try {
        $d = new DateTimeImmutable((string)$waktu);
    } catch (Throwable) {
        return '-';
    }
    return HARI[(int)$d->format('N')] . ', ' . $d->format('j') . ' ' . BULAN[(int)$d->format('n')] . ' ' . $d->format('Y');
}

function jam_id(?string $waktu): string
{
    try {
        return (new DateTimeImmutable((string)$waktu))->format('H.i');
    } catch (Throwable) {
        return '-';
    }
}

/** "20/12/2026 10:00" untuk tabel admin. */
function waktu_singkat(?string $waktu): string
{
    return $waktu ? date('d/m/Y H:i', (int)strtotime($waktu)) : '-';
}

/** Rangkuman tanggal dan jam event dari pengaturan. @return array{tanggal: string, jam: string} */
function waktu_event(): array
{
    $m = atur('event_mulai');
    $s = atur('event_selesai');
    $sama = substr($m, 0, 10) === substr($s, 0, 10);
    return [
        'tanggal' => $sama ? tanggal_id($m) : tanggal_id($m) . ' s.d. ' . tanggal_id($s),
        'jam'     => jam_id($m) . ' – ' . jam_id($s) . ' WIB' . ($sama ? '' : ' (setiap hari)'),
    ];
}

/** Nilai dari input datetime-local ("2026-12-20T10:00") -> "2026-12-20 10:00:00", atau null kalau tidak valid. */
function dari_datetime_local(string $v): ?string
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $v);
    return ($d && $d->format('Y-m-d\TH:i') === $v) ? $d->format('Y-m-d H:i:00') : null;
}

function ke_datetime_local(string $v): string
{
    $t = strtotime($v);
    return $t ? date('Y-m-d\TH:i', $t) : '';
}

/** Pecah teks banyak baris jadi array baris tidak kosong. */
function baris_teks(string $teks): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', $teks) ?: []), static fn($b) => $b !== ''));
}

/** Normalisasi isian teks: buang karakter NUL, rapikan spasi. */
function teks_bersih(mixed $v, bool $banyak_baris = false): string
{
    $v = str_replace("\0", '', (string)$v);
    if ($banyak_baris) {
        $v = str_replace(["\r\n", "\r"], "\n", $v);
        return trim(preg_replace("/\n{3,}/", "\n\n", $v) ?? $v);
    }
    return trim(preg_replace('/\s+/u', ' ', $v) ?? '');
}

function periksa_panjang(string $v, string $label, int $min, int $maks): ?string
{
    $n = mb_strlen($v);
    if ($n === 0) {
        return $label . ' wajib diisi.';
    }
    if ($n < $min) {
        return $label . ' terlalu singkat. Tulis minimal ' . $min . ' karakter (sekarang ' . $n . ').';
    }
    if ($n > $maks) {
        return $label . ' terlalu panjang. Maksimal ' . $maks . ' karakter (sekarang ' . $n . ').';
    }
    return null;
}

/** 0812-3456-789 / +62 812... / 62812... -> 0812... */
function normalisasi_wa(string $nomor): string
{
    $nomor = preg_replace('/[\s\-\.\(\)]/', '', $nomor) ?? '';
    if (str_starts_with($nomor, '+62')) {
        return '0' . substr($nomor, 3);
    }
    if (str_starts_with($nomor, '62')) {
        return '0' . substr($nomor, 2);
    }
    return $nomor;
}

/** Lencana status: selalu ada ikon + teks, jadi tidak mengandalkan warna saja. */
function lencana(string $kode, string $jenis = 'status'): string
{
    $label = $jenis === 'bayar' ? LABEL_BAYAR : LABEL_STATUS;
    $ikon  = ['menunggu' => '⏳', 'menunggu_verifikasi' => '⏳', 'disetujui' => '✓', 'lunas' => '✓', 'ditolak' => '✕', 'belum' => '○'];
    $kelas = $kode === 'menunggu_verifikasi' ? 'menunggu' : $kode;
    return '<span class="lencana lencana--' . e($kelas) . '"><span aria-hidden="true">' . ($ikon[$kode] ?? '') . '</span> '
         . e($label[$kode] ?? $kode) . '</span>';
}

/* =====================================================================
   Pengaturan yang dikelola admin
   ===================================================================== */
function pengaturan_awal(): array
{
    return [
        'hero_judul'       => 'Pasar Pasaran',
        'hero_subjudul'    => 'Pasar rakyat rasa Bali',
        'hero_deskripsi'   => 'Komunitas event pasar yang menghadirkan UMKM dalam suasana Bali. Pamerkan produk UMKM-mu, temui pengunjung secara langsung, dan rayakan karya lokal dari Solo hingga luar Solo.',
        'hero_bg'          => '',
        'tentang'          => "Pasar Pasaran adalah komunitas event pasar yang rutin menghadirkan ruang jual-beli bagi pelaku UMKM. Pasar Pasaran sudah hadir di berbagai tempat di Solo, yaitu Solo Paragon dan dua kali di Balekambang, dan setiap edisinya diisi tenant UMKM dari Solo hingga luar Solo.",
        'tujuan'           => "Memberi ruang bagi UMKM dari Solo hingga luar Solo untuk memasarkan produknya.\nMempertemukan pelaku usaha dengan pengunjung dan calon pelanggan secara langsung.\nMengenalkan budaya dan kuliner Bali lewat suasana pasar tradisional.\nMemperkuat komunitas dan jejaring pelaku UMKM.",
        'event_mulai'      => '2026-12-20 10:00:00',
        'event_selesai'    => '2026-12-20 21:00:00',
        'event_lokasi'     => 'Solo, Jawa Tengah (detail lokasi diumumkan panitia)',
        'event_alamat'     => '',
        'harga_booth'      => '1000000',
        'stand_maks'       => '40',
        'stand_prefix'     => 'P-',
        'pendaftaran_buka' => '1',
        'info_pembayaran'  => '',
        'penyelenggara'    => 'Pasar Pasaran',
        'kontak_email'     => 'panitia@contoh.com',
        'kontak_wa'        => '081234567890',
        'kontak_instagram' => '',
        'kontak_alamat'    => '',
    ];
}

function pengaturan(bool $muat_ulang = false): array
{
    static $cache = null;
    if ($cache === null || $muat_ulang) {
        $cache = pengaturan_awal();
        foreach (ambil_semua('SELECT kunci, nilai FROM pengaturan') as $r) {
            $cache[$r['kunci']] = (string)$r['nilai'];
        }
    }
    return $cache;
}

function atur(string $kunci): string
{
    return pengaturan()[$kunci] ?? '';
}

function simpan_pengaturan(array $kv): void
{
    $awal = pengaturan_awal();
    foreach ($kv as $k => $v) {
        if (array_key_exists($k, $awal)) {
            jalankan('REPLACE INTO pengaturan (kunci, nilai) VALUES (?, ?)', [$k, (string)$v]);
        }
    }
    pengaturan(true);
}

function harga_booth(): int
{
    return max(0, (int)atur('harga_booth'));
}

/** @return array{maks: int, terisi: int, tersedia: int} */
function kuota(): array
{
    $maks   = max(0, (int)atur('stand_maks'));
    $terisi = hitung('SELECT COUNT(*) FROM tenant WHERE nomor_stand IS NOT NULL');
    return ['maks' => $maks, 'terisi' => $terisi, 'tersedia' => max(0, $maks - $terisi)];
}

function pendaftaran_terbuka(): bool
{
    return atur('pendaftaran_buka') === '1' && kuota()['tersedia'] > 0;
}

/** Usulan nomor stand: nomor terkecil yang belum dipakai, misalnya P-01, P-02, ... */
function stand_berikutnya(): string
{
    $awalan = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', atur('stand_prefix')) ?? '');
    $dipakai = array_column(ambil_semua('SELECT nomor_stand FROM tenant WHERE nomor_stand IS NOT NULL'), 'nomor_stand');
    for ($n = 1; $n < 10000; $n++) {
        $kandidat = substr($awalan . str_pad((string)$n, 2, '0', STR_PAD_LEFT), 0, 10);
        if (!in_array($kandidat, $dipakai, true)) {
            return $kandidat;
        }
    }
    return '';
}

/* =====================================================================
   Sesi, CSRF, flash
   ===================================================================== */
function mulai_sesi(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    session_name('peken_sesi');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Hentikan permintaan POST yang tokennya tidak cocok (termasuk kiriman terlalu besar sehingga PHP membuang isinya). */
function wajib_csrf(): void
{
    if (csrf_valid($_POST['csrf'] ?? null)) {
        return;
    }
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        tampil_galat(413, 'File yang dikirim terlalu besar untuk server (batas ' . ini_get('post_max_size') . '). Perkecil ukuran file lalu coba lagi.');
    }
    tampil_galat(403, 'Sesi kedaluwarsa. Kembali ke halaman sebelumnya, muat ulang, lalu coba lagi.');
}

function flash(string $jenis, string $teks): void
{
    $_SESSION['flash'][] = [$jenis, $teks];
}

function tampil_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$jenis, $teks]) {
        echo '<p class="pesan pesan--' . e($jenis) . '" role="' . ($jenis === 'galat' ? 'alert' : 'status') . '">' . e($teks) . '</p>';
    }
    unset($_SESSION['flash']);
}

/* =====================================================================
   Autentikasi dan hak akses
   ===================================================================== */
function pengguna_sekarang(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $id = (int)($_SESSION['uid'] ?? 0);
    if ($id <= 0) {
        return $cache = null;
    }
    if (time() - (int)($_SESSION['aktif'] ?? 0) > MAKS_DIAM_DETIK) {
        keluarkan_pengguna();
        return $cache = null;
    }
    $_SESSION['aktif'] = time();
    $u = ambil_satu('SELECT id, nama, email, peran FROM pengguna WHERE id = ?', [$id]);
    if ($u === null) {
        keluarkan_pengguna();
    }
    return $cache = $u;
}

function masukkan_pengguna(int $id): void
{
    session_regenerate_id(true);   // cegah session fixation
    $_SESSION['uid']   = $id;
    $_SESSION['aktif'] = time();
    unset($_SESSION['csrf']);
}

function keluarkan_pengguna(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

function beranda_untuk(array $u): string
{
    return basis() . ($u['peran'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
}

function wajib_masuk(): array
{
    $u = pengguna_sekarang();
    if ($u === null) {
        arahkan(basis() . 'masuk.php');
    }
    return $u;
}

/** Halaman khusus user (calon tenant). Admin diarahkan ke dashboard admin. */
function wajib_user(): array
{
    $u = wajib_masuk();
    if ($u['peran'] !== 'user') {
        arahkan(beranda_untuk($u));
    }
    return $u;
}

function wajib_admin(): array
{
    $u = wajib_masuk();
    if ($u['peran'] !== 'admin') {
        tampil_galat(403, 'Halaman ini khusus admin.');
    }
    return $u;
}

/** Buat akun admin pertama dari config.php bila belum ada admin sama sekali. */
function pastikan_admin_awal(): void
{
    if (hitung("SELECT COUNT(*) FROM pengguna WHERE peran = 'admin'") > 0 || !admin_awal_siap()) {
        return;
    }
    try {
        jalankan(
            'INSERT INTO pengguna (nama, email, password_hash, peran, dibuat_pada) VALUES (?, ?, ?, ?, ?)',
            [ADMIN_NAMA_AWAL, mb_strtolower(ADMIN_EMAIL_AWAL), password_hash(ADMIN_PASSWORD_AWAL, PASSWORD_DEFAULT), 'admin', sekarang()]
        );
    } catch (PDOException) {
        // email itu sudah dipakai akun biasa; abaikan, admin bisa diatur manual di database
    }
}

function admin_awal_siap(): bool
{
    return strlen(ADMIN_PASSWORD_AWAL) >= 8
        && ADMIN_PASSWORD_AWAL !== 'ganti-password-ini'
        && filter_var(ADMIN_EMAIL_AWAL, FILTER_VALIDATE_EMAIL) !== false;
}

/** Aturan password: 8-72 karakter, minimal ada huruf dan angka. */
function periksa_password(string $pw): ?string
{
    if ($pw === '') {
        return 'Password wajib diisi.';
    }
    if (strlen($pw) < 8) {
        return 'Password minimal 8 karakter.';
    }
    if (strlen($pw) > 72) {
        return 'Password maksimal 72 karakter.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
        return 'Password harus berisi huruf dan angka.';
    }
    return null;
}

function periksa_email(string $email): ?string
{
    if ($email === '') {
        return 'Email wajib diisi.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        return 'Format email belum benar. Contoh: nama@email.com';
    }
    return null;
}

function periksa_nama_orang(string $nama, string $label): ?string
{
    if ($nama === '') {
        return $label . ' wajib diisi.';
    }
    if (!preg_match(REGEX_NAMA_ORANG, $nama)) {
        return $label . ' 3–60 huruf, tanpa angka atau simbol aneh.';
    }
    return null;
}

/* =====================================================================
   Unggah berkas
   ===================================================================== */
function ada_unggahan(?array $b): bool
{
    return $b !== null && (int)($b['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

/** Periksa berkas tanpa menyimpannya. @return string|null pesan galat, null kalau aman (atau tidak ada berkas). */
function periksa_unggahan(?array $berkas, array $tipe, int $maks_mb): ?string
{
    if (!ada_unggahan($berkas)) {
        return null;
    }
    $kode = (int)$berkas['error'];
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
        return 'File terlalu besar. Maksimal ' . $maks_mb . ' MB.';
    }
    if ($kode !== UPLOAD_ERR_OK) {
        return 'Unggahan gagal. Coba pilih file lagi.';
    }
    $ukuran = (int)($berkas['size'] ?? 0);
    if ($ukuran <= 0) {
        return 'File kosong. Pilih file lain.';
    }
    if ($ukuran > $maks_mb * 1048576) {
        return 'File terlalu besar. Maksimal ' . $maks_mb . ' MB.';
    }
    $tmp = (string)$berkas['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return 'Unggahan tidak valid.';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
    if (!isset($tipe[$mime])) {
        return 'Format file tidak didukung. Gunakan ' . strtoupper(implode(', ', array_unique($tipe))) . '.';
    }
    if (str_starts_with($mime, 'image/') && @getimagesize($tmp) === false) {
        return 'File gambar rusak atau tidak valid.';
    }
    return null;
}

/** Simpan berkas yang SUDAH lolos periksa_unggahan(). Nama diacak supaya tidak bisa ditebak. */
function simpan_unggahan(array $berkas, string $folder, array $tipe, string $awalan): ?string
{
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string)$berkas['tmp_name']) ?: '';
    if (!isset($tipe[$mime])) {
        return null;
    }
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }
    $nama = $awalan . '_' . bin2hex(random_bytes(12)) . '.' . $tipe[$mime];
    return move_uploaded_file((string)$berkas['tmp_name'], $dir . '/' . $nama) ? $nama : null;
}

function hapus_berkas(string $folder, ?string $nama): void
{
    if ($nama !== null && preg_match(REGEX_BERKAS, $nama)) {
        @unlink(UPLOAD_DIR . '/' . $folder . '/' . $nama);
    }
}

function url_publik(?string $nama): string
{
    return ($nama !== null && preg_match(REGEX_BERKAS, $nama)) ? basis() . 'uploads/publik/' . $nama : '';
}

function url_berkas(int $tenant_id, string $jenis): string
{
    return basis() . 'berkas.php?id=' . $tenant_id . '&j=' . $jenis;
}

/* =====================================================================
   Tenant: validasi dan penyimpanan
   ===================================================================== */

/** Baris database -> nilai awal formulir. */
function nilai_form_dari_baris(array $r): array
{
    $r['fasilitas'] = $r['fasilitas'] !== '' ? explode(', ', (string)$r['fasilitas']) : [];
    return $r;
}

/**
 * Validasi isian pendaftaran tenant (aturan sama dengan assets/script.js).
 * @param array|null $lama baris tenant yang sedang diubah (null = pendaftaran baru)
 * @return array{0: array<string,string>, 1: array<string,mixed>} [errors, data bersih]
 */
function validasi_tenant(array $in, array $files, ?array $lama, bool $wajib_foto, bool $wajib_setuju): array
{
    $err = [];
    $d = [];

    $d['nama_pemilik'] = teks_bersih($in['nama_pemilik'] ?? '');
    if ($g = periksa_nama_orang($d['nama_pemilik'], 'Nama pemilik')) {
        $err['nama_pemilik'] = $g;
    }

    $d['nama_brand'] = teks_bersih($in['nama_brand'] ?? '');
    if ($d['nama_brand'] === '') {
        $err['nama_brand'] = 'Nama brand/UMKM wajib diisi.';
    } elseif (!preg_match(REGEX_NAMA_BRAND, $d['nama_brand'])) {
        $err['nama_brand'] = 'Nama brand 2–80 karakter: huruf, angka, spasi, dan . , & - saja.';
    }

    $d['email'] = mb_strtolower(trim((string)($in['email'] ?? '')));
    if ($g = periksa_email($d['email'])) {
        $err['email'] = $g;
    }

    $d['whatsapp'] = normalisasi_wa((string)($in['whatsapp'] ?? ''));
    if ($d['whatsapp'] === '') {
        $err['whatsapp'] = 'Nomor WhatsApp wajib diisi.';
    } elseif (!preg_match(REGEX_WA, $d['whatsapp'])) {
        $err['whatsapp'] = 'Nomor tidak valid. Contoh: 081234567890 (10–13 digit, diawali 08).';
    }

    $d['alamat'] = teks_bersih($in['alamat'] ?? '');
    if ($g = periksa_panjang($d['alamat'], 'Alamat usaha', 10, 255)) {
        $err['alamat'] = $g;
    }

    $d['kategori'] = (string)($in['kategori'] ?? '');
    if ($d['kategori'] === '') {
        $err['kategori'] = 'Pilih kategori usaha.';
    } elseif (!in_array($d['kategori'], KATEGORI, true)) {
        $err['kategori'] = 'Kategori yang dipilih tidak tersedia.';
    }

    $d['produk'] = teks_bersih($in['produk'] ?? '');
    if ($g = periksa_panjang($d['produk'], 'Produk yang dijual', 5, 300)) {
        $err['produk'] = $g;
    }

    $d['deskripsi'] = teks_bersih($in['deskripsi'] ?? '', true);
    if ($g = periksa_panjang($d['deskripsi'], 'Deskripsi usaha', 30, 1000)) {
        $err['deskripsi'] = $g;
    }

    $d['konsep_booth'] = teks_bersih($in['konsep_booth'] ?? '', true);
    if ($g = periksa_panjang($d['konsep_booth'], 'Konsep booth', 20, 1000)) {
        $err['konsep_booth'] = $g;
    }

    $pilih = $in['fasilitas'] ?? [];
    $pilih = is_array($pilih) ? array_values(array_unique(array_map('strval', $pilih))) : [];
    if (array_diff($pilih, FASILITAS)) {
        $err['fasilitas'] = 'Fasilitas yang dipilih tidak tersedia.';
    }
    $d['fasilitas'] = implode(', ', array_values(array_intersect(FASILITAS, $pilih)));

    $d['fasilitas_lain'] = teks_bersih($in['fasilitas_lain'] ?? '');
    if (mb_strlen($d['fasilitas_lain']) > 200) {
        $err['fasilitas_lain'] = 'Catatan fasilitas maksimal 200 karakter (sekarang ' . mb_strlen($d['fasilitas_lain']) . ').';
    }

    $jml = filter_var($in['jumlah_penjaga'] ?? '', FILTER_VALIDATE_INT);
    if ($jml === false || $jml < 1 || $jml > MAKS_PENJAGA) {
        $err['jumlah_penjaga'] = 'Jumlah penjaga harus angka 1–' . MAKS_PENJAGA . '.';
        $d['jumlah_penjaga'] = 1;
    } else {
        $d['jumlah_penjaga'] = $jml;
    }

    // Berkas: hanya diperiksa di sini, baru disimpan setelah semua isian lolos.
    $foto = $files['foto_produk'] ?? null;
    if (ada_unggahan($foto)) {
        if ($g = periksa_unggahan($foto, TIPE_GAMBAR, 2)) {
            $err['foto_produk'] = $g;
        }
    } elseif ($wajib_foto && empty($lama['foto_produk'])) {
        $err['foto_produk'] = 'Foto produk wajib diunggah.';
    }

    if ($g = periksa_unggahan($files['dokumen'] ?? null, TIPE_DOKUMEN, 3)) {
        $err['dokumen'] = $g;
    }

    if ($wajib_setuju) {
        if (empty($in['setuju_biaya'])) {
            $err['setuju_biaya'] = 'Centang persetujuan biaya booth dulu sebelum mengirim pendaftaran.';
        }
        if (empty($in['setuju_data'])) {
            $err['setuju_data'] = 'Centang persetujuan penggunaan data dulu supaya data bisa diproses.';
        }
    }

    return [$err, $d];
}

/**
 * Simpan pendaftaran baru atau perubahan data tenant (berkas baru disimpan, berkas lama diganti).
 * Panggil HANYA setelah validasi_tenant() tidak menghasilkan error.
 * @return int id tenant
 */
function simpan_tenant(array $d, array $files, ?array $lama, ?int $pengguna_id): int
{
    $foto = $lama['foto_produk'] ?? null;
    $dok  = $lama['dokumen'] ?? null;

    if (ada_unggahan($files['foto_produk'] ?? null)) {
        $baru = simpan_unggahan($files['foto_produk'], 'privat', TIPE_GAMBAR, 'foto');
        if ($baru !== null) {
            hapus_berkas('privat', $foto);
            $foto = $baru;
        }
    }
    if (ada_unggahan($files['dokumen'] ?? null)) {
        $baru = simpan_unggahan($files['dokumen'], 'privat', TIPE_DOKUMEN, 'dok');
        if ($baru !== null) {
            hapus_berkas('privat', $dok);
            $dok = $baru;
        }
    }

    $kolom = [$d['nama_pemilik'], $d['nama_brand'], $d['email'], $d['whatsapp'], $d['alamat'], $d['kategori'],
              $d['produk'], $d['deskripsi'], $d['konsep_booth'], $d['fasilitas'], $d['fasilitas_lain'],
              $d['jumlah_penjaga'], $foto, $dok];

    if ($lama !== null) {
        jalankan(
            'UPDATE tenant SET nama_pemilik = ?, nama_brand = ?, email = ?, whatsapp = ?, alamat = ?, kategori = ?,
                    produk = ?, deskripsi = ?, konsep_booth = ?, fasilitas = ?, fasilitas_lain = ?,
                    jumlah_penjaga = ?, foto_produk = ?, dokumen = ?
             WHERE id = ?',
            [...$kolom, (int)$lama['id']]
        );
        return (int)$lama['id'];
    }

    jalankan(
        'INSERT INTO tenant (nama_pemilik, nama_brand, email, whatsapp, alamat, kategori, produk, deskripsi,
                konsep_booth, fasilitas, fasilitas_lain, jumlah_penjaga, foto_produk, dokumen,
                pengguna_id, biaya, setuju_biaya, dibuat_pada)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)',
        [...$kolom, $pengguna_id, harga_booth(), sekarang()]
    );
    return (int)db()->lastInsertId();
}

function hapus_tenant(int $id): void
{
    $t = ambil_satu('SELECT foto_produk, dokumen, bukti_bayar FROM tenant WHERE id = ?', [$id]);
    if ($t === null) {
        return;
    }
    hapus_berkas('privat', $t['foto_produk']);
    hapus_berkas('privat', $t['dokumen']);
    hapus_berkas('privat', $t['bukti_bayar']);
    jalankan('DELETE FROM pesan_email WHERE tenant_id = ?', [$id]);
    jalankan('DELETE FROM notifikasi WHERE tenant_id = ?', [$id]);
    jalankan('DELETE FROM tenant WHERE id = ?', [$id]);
}

/* =====================================================================
   Keputusan admin, pembayaran, notifikasi
   ===================================================================== */

/**
 * Validasi keputusan admin (setujui / tolak).
 * @return array{0: array<string,string>, 1: array<string,string>}
 */
function validasi_keputusan(array $in): array
{
    $err = [];

    $keputusan = (string)($in['keputusan'] ?? '');
    if (!in_array($keputusan, ['setujui', 'tolak'], true)) {
        $err['keputusan'] = 'Pilih dulu: setujui atau tolak.';
    }

    $alasan = teks_bersih($in['alasan'] ?? '', true);
    if ($g = periksa_panjang($alasan, 'Alasan', 10, 500)) {
        $err['alasan'] = $g === 'Alasan wajib diisi.' ? 'Alasan wajib diisi, karena akan dikirim ke tenant lewat email.' : $g;
    }

    $stand = strtoupper(trim((string)($in['nomor_stand'] ?? '')));
    if ($keputusan === 'setujui') {
        if ($stand === '') {
            $err['nomor_stand'] = 'Nomor stand wajib diisi untuk tenant yang disetujui.';
        } elseif (!preg_match(REGEX_STAND, $stand)) {
            $err['nomor_stand'] = 'Nomor stand 1–10 karakter: huruf, angka, atau tanda hubung. Contoh: P-07';
        }
    } else {
        $stand = '';   // yang ditolak tidak mendapat nomor stand
    }

    return [$err, ['keputusan' => $keputusan, 'alasan' => $alasan, 'nomor_stand' => $stand]];
}

function buat_notifikasi(?int $pengguna_id, string $judul, string $isi, ?int $tenant_id = null): void
{
    if ($pengguna_id === null) {
        return;
    }
    jalankan(
        'INSERT INTO notifikasi (pengguna_id, tenant_id, judul, isi, dibuat_pada) VALUES (?, ?, ?, ?, ?)',
        [$pengguna_id, $tenant_id, mb_substr($judul, 0, 120), mb_substr($isi, 0, 600), sekarang()]
    );
}

/**
 * Simpan keputusan admin. Hanya berhasil SEKALI per pendaftaran (UPDATE ... WHERE status = 'menunggu'),
 * jadi dua klik atau dua admin tidak akan memicu keputusan dan email ganda.
 * @return array{0: bool, 1: ?string} [berhasil, pesan galat]
 */
function putuskan_tenant(int $id, string $keputusan, string $alasan, string $stand): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($keputusan === 'setujui' && kuota()['tersedia'] <= 0) {
            $pdo->rollBack();
            return [false, 'Kuota stand sudah penuh (' . kuota()['maks'] . ' stand). Tambah kuota di Pengaturan Event atau tolak pendaftaran ini.'];
        }
        $status = $keputusan === 'setujui' ? 'disetujui' : 'ditolak';
        $n = jalankan(
            "UPDATE tenant SET status = ?, nomor_stand = ?, alasan = ?, ditinjau_pada = ?, status_bayar = 'belum'
             WHERE id = ? AND status = 'menunggu'",
            [$status, $stand !== '' ? $stand : null, $alasan, sekarang(), $id]
        );
        if ($n !== 1) {
            $pdo->rollBack();
            return [false, 'Pendaftaran ini sudah diputuskan sebelumnya.'];
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex->getCode() === '23000') {   // UNIQUE nomor_stand
            return [false, 'Nomor stand ' . $stand . ' sudah dipakai tenant lain. Pilih nomor lain.'];
        }
        throw $ex;
    }
    return [true, null];
}

/** Batalkan keputusan: status kembali Menunggu, nomor stand dilepas, pembayaran direset. */
function reset_keputusan(int $id): void
{
    $t = ambil_satu('SELECT bukti_bayar FROM tenant WHERE id = ?', [$id]);
    if ($t === null) {
        return;
    }
    hapus_berkas('privat', $t['bukti_bayar']);
    jalankan(
        "UPDATE tenant SET status = 'menunggu', nomor_stand = NULL, alasan = NULL, ditinjau_pada = NULL,
                status_bayar = 'belum', bukti_bayar = NULL, catatan_bayar = NULL,
                bayar_diunggah_pada = NULL, bayar_diverifikasi_pada = NULL
         WHERE id = ?",
        [$id]
    );
}

/** Daftar jadwal, peraturan, dan info pembayaran yang dipakai di dashboard user dan email. */
function jadwal_persiapan(): array
{
    return ambil_semua("SELECT * FROM jadwal WHERE jenis = 'persiapan' ORDER BY urutan, id");
}

function jadwal_acara(): array
{
    return ambil_semua("SELECT * FROM jadwal WHERE jenis = 'acara' ORDER BY urutan, id");
}

function ketentuan_tenant(): array
{
    return ambil_semua("SELECT * FROM peraturan WHERE untuk = 'tenant' ORDER BY urutan, id");
}

require __DIR__ . '/tampilan.php';