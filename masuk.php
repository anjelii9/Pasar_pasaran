<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
mulai_sesi();
pastikan_admin_awal();

// Sudah login: langsung ke dashboard sesuai peran.
if ($u = pengguna_sekarang()) {
    arahkan(beranda_untuk($u));
}

$err   = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $pw    = (string)($_POST['password'] ?? '');

    if ($g = periksa_email($email)) {
        $err['email'] = $g;
    }
    if ($pw === '') {
        $err['password'] = 'Password wajib diisi.';
    }

    if (!$err) {
        $row = ambil_satu('SELECT * FROM pengguna WHERE email = ?', [$email]);

        if ($row !== null && $row['terkunci_sampai'] !== null && strtotime((string)$row['terkunci_sampai']) > time()) {
            $menit = (int)ceil((strtotime((string)$row['terkunci_sampai']) - time()) / 60);
            $err['_umum'] = 'Terlalu banyak percobaan login. Coba lagi dalam ' . $menit . ' menit.';
        } else {
            if ($row !== null) {
                $ok = password_verify($pw, (string)$row['password_hash']);
            } else {
                password_hash($pw, PASSWORD_DEFAULT);   // samakan waktu proses supaya email yang terdaftar tidak bisa ditebak
                $ok = false;
            }

            if ($ok) {
                jalankan('UPDATE pengguna SET gagal_login = 0, terkunci_sampai = NULL WHERE id = ?', [$row['id']]);
                if (password_needs_rehash((string)$row['password_hash'], PASSWORD_DEFAULT)) {
                    jalankan('UPDATE pengguna SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $row['id']]);
                }
                masukkan_pengguna((int)$row['id']);
                arahkan(beranda_untuk(['peran' => $row['peran']]));
            }

            if ($row !== null) {
                $gagal = (int)$row['gagal_login'] + 1;
                if ($gagal >= BATAS_GAGAL_LOGIN) {
                    jalankan('UPDATE pengguna SET gagal_login = 0, terkunci_sampai = ? WHERE id = ?',
                        [date('Y-m-d H:i:s', time() + MENIT_KUNCI * 60), $row['id']]);
                } else {
                    jalankan('UPDATE pengguna SET gagal_login = ? WHERE id = ?', [$gagal, $row['id']]);
                }
            }
            $err['_umum'] = 'Email atau password salah.';
        }
    }
}

$belum_ada_admin = hitung("SELECT COUNT(*) FROM pengguna WHERE peran = 'admin'") === 0;

tampil_atas('Login');
?>
<section class="wadah bagian bagian--sempit" aria-labelledby="judul-login">
  <div class="kartu kartu-auth">
    <p class="bagian__kicker">Selamat datang kembali</p>
    <h1 id="judul-login">Login</h1>
    <p>Masuk sebagai tenant atau admin. Kamu akan diarahkan ke dashboard yang sesuai.</p>

    <?php tampil_flash(); ?>
    <?php if ($belum_ada_admin): ?>
      <p class="pesan pesan--info">Belum ada akun admin. Isi <code>ADMIN_EMAIL_AWAL</code> dan <code>ADMIN_PASSWORD_AWAL</code> (minimal 8 karakter, bukan password bawaan) di <code>config.php</code>, lalu muat ulang halaman ini.</p>
    <?php endif; ?>
    <?php if (isset($err['_umum'])): ?>
      <p class="ringkasan" role="alert"><?= e($err['_umum']) ?></p>
    <?php endif; ?>

    <form method="post" novalidate data-validasi>
      <?= csrf_field() ?>
      <?= isian('email', 'email', 'Email', $email, $err['email'] ?? null, [
          'autocomplete' => 'email', 'required' => true, 'maxlength' => 120, 'data-aturan' => 'email',
      ]) ?>
      <?= isian('password', 'password', 'Password', '', $err['password'] ?? null, [
          'autocomplete' => 'current-password', 'required' => true, 'data-aturan' => 'wajib', 'data-label' => 'Password',
      ]) ?>
      <button type="submit" class="tombol tombol--penuh">Login</button>
    </form>
    <p class="auth-alih">Belum punya akun? <a href="registrasi.php">Daftar di sini</a></p>
  </div>
</section>
<?php tampil_bawah(); ?>
