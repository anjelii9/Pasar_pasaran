<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
mulai_sesi();

if ($u = pengguna_sekarang()) {
    arahkan(beranda_untuk($u));
}

$err = [];
$v   = ['nama' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $v['nama']  = teks_bersih($_POST['nama'] ?? '');
    $v['email'] = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $pw         = (string)($_POST['password'] ?? '');
    $ulang      = (string)($_POST['password2'] ?? '');

    if ($g = periksa_nama_orang($v['nama'], 'Nama lengkap')) {
        $err['nama'] = $g;
    }
    if ($g = periksa_email($v['email'])) {
        $err['email'] = $g;
    } elseif (hitung('SELECT COUNT(*) FROM pengguna WHERE email = ?', [$v['email']]) > 0) {
        $err['email'] = 'Email ini sudah terdaftar. Silakan login.';
    }
    if ($g = periksa_password($pw)) {
        $err['password'] = $g;
    }
    if ($ulang === '') {
        $err['password2'] = 'Ulangi password wajib diisi.';
    } elseif ($ulang !== $pw) {
        $err['password2'] = 'Password dan ulangi password belum sama.';
    }

    if (!$err) {
        try {
            jalankan(
                "INSERT INTO pengguna (nama, email, password_hash, peran, dibuat_pada) VALUES (?, ?, ?, 'user', ?)",
                [$v['nama'], $v['email'], password_hash($pw, PASSWORD_DEFAULT), sekarang()]
            );
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {   // dua orang daftar bersamaan dengan email yang sama
                throw $ex;
            }
            $err['email'] = 'Email ini sudah terdaftar. Silakan login.';
        }
        if (!$err) {
            masukkan_pengguna((int)db()->lastInsertId());
            flash('ok', 'Akun berhasil dibuat. Selanjutnya isi formulir pendaftaran tenant.');
            arahkan('dashboard.php');
        }
    }
}

tampil_atas('Buat akun');
?>
<section class="wadah bagian bagian--sempit" aria-labelledby="judul-reg">
  <div class="kartu kartu-auth">
    <p class="bagian__kicker">Langkah pertama</p>
    <h1 id="judul-reg">Buat akun</h1>
    <p>Akun dibutuhkan untuk mendaftar sebagai tenant, memantau status, dan menerima keputusan panitia.</p>

    <form method="post" novalidate data-validasi>
      <?= csrf_field() ?>
      <?= isian('text', 'nama', 'Nama lengkap', $v['nama'], $err['nama'] ?? null, [
          'autocomplete' => 'name', 'required' => true, 'minlength' => 3, 'maxlength' => 60,
          'data-aturan' => 'nama', 'data-label' => 'Nama lengkap',
      ], '3–60 huruf.') ?>
      <?= isian('email', 'email', 'Email', $v['email'], $err['email'] ?? null, [
          'autocomplete' => 'email', 'required' => true, 'maxlength' => 120, 'data-aturan' => 'email',
      ], 'Dipakai untuk login.') ?>
      <?= isian('password', 'password', 'Password', '', $err['password'] ?? null, [
          'autocomplete' => 'new-password', 'required' => true, 'minlength' => 8, 'maxlength' => 72, 'data-aturan' => 'password',
      ], 'Minimal 8 karakter, kombinasi huruf dan angka.') ?>
      <?= isian('password', 'password2', 'Ulangi password', '', $err['password2'] ?? null, [
          'autocomplete' => 'new-password', 'required' => true, 'data-aturan' => 'ulang', 'data-sama' => 'password',
          'data-label' => 'Ulangi password',
      ]) ?>
      <button type="submit" class="tombol tombol--penuh">Buat akun</button>
    </form>
    <p class="auth-alih">Sudah punya akun? <a href="masuk.php">Login</a></p>
  </div>
</section>
<?php tampil_bawah(); ?>
