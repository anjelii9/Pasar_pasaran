<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
mulai_sesi();
$u = wajib_masuk();

$err_profil = [];
$err_pw     = [];
$nama       = $u['nama'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $aksi = (string)($_POST['aksi'] ?? '');

    if ($aksi === 'profil') {
        $nama = teks_bersih($_POST['nama'] ?? '');
        if ($g = periksa_nama_orang($nama, 'Nama lengkap')) {
            $err_profil['nama'] = $g;
        } else {
            jalankan('UPDATE pengguna SET nama = ? WHERE id = ?', [$nama, $u['id']]);
            flash('ok', 'Nama akun sudah diperbarui.');
            arahkan('akun.php');
        }
    } elseif ($aksi === 'password') {
        $baris = ambil_satu('SELECT password_hash FROM pengguna WHERE id = ?', [$u['id']]);
        $lama  = (string)($_POST['password_lama'] ?? '');
        $baru  = (string)($_POST['password_baru'] ?? '');
        $ulang = (string)($_POST['password_ulang'] ?? '');

        if ($lama === '' || $baris === null || !password_verify($lama, (string)$baris['password_hash'])) {
            $err_pw['password_lama'] = 'Password saat ini belum benar.';
        }
        if ($g = periksa_password($baru)) {
            $err_pw['password_baru'] = $g;
        }
        if ($ulang !== $baru) {
            $err_pw['password_ulang'] = 'Password dan ulangi password belum sama.';
        }
        if (!$err_pw) {
            jalankan('UPDATE pengguna SET password_hash = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('ok', 'Password berhasil diganti.');
            arahkan('akun.php');
        }
    }
}

tampil_atas('Akun saya');
?>
<section class="wadah bagian bagian--sempit" aria-labelledby="judul-akun">
  <p class="bagian__kicker">Pengaturan</p>
  <h1 id="judul-akun">Akun saya</h1>
  <?php tampil_flash(); ?>

  <div class="kartu">
    <h2>Data akun</h2>
    <dl class="detail">
      <div><dt>Email</dt><dd><?= e($u['email']) ?></dd></div>
      <div><dt>Peran</dt><dd><?= $u['peran'] === 'admin' ? 'Admin' : 'Calon tenant' ?></dd></div>
    </dl>
    <form method="post" novalidate data-validasi>
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="profil">
      <?= isian('text', 'nama', 'Nama lengkap', $nama, $err_profil['nama'] ?? null, [
          'autocomplete' => 'name', 'required' => true, 'minlength' => 3, 'maxlength' => 60,
          'data-aturan' => 'nama', 'data-label' => 'Nama lengkap',
      ]) ?>
      <button type="submit" class="tombol tombol--kecil">Simpan nama</button>
    </form>
  </div>

  <div class="kartu">
    <h2>Ganti password</h2>
    <form method="post" novalidate data-validasi>
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="password">
      <?= isian('password', 'password_lama', 'Password saat ini', '', $err_pw['password_lama'] ?? null, [
          'autocomplete' => 'current-password', 'required' => true, 'data-aturan' => 'wajib', 'data-label' => 'Password saat ini',
      ]) ?>
      <?= isian('password', 'password_baru', 'Password baru', '', $err_pw['password_baru'] ?? null, [
          'autocomplete' => 'new-password', 'required' => true, 'minlength' => 8, 'maxlength' => 72, 'data-aturan' => 'password',
      ], 'Minimal 8 karakter, kombinasi huruf dan angka.') ?>
      <?= isian('password', 'password_ulang', 'Ulangi password baru', '', $err_pw['password_ulang'] ?? null, [
          'autocomplete' => 'new-password', 'required' => true, 'data-aturan' => 'ulang', 'data-sama' => 'password_baru',
          'data-label' => 'Ulangi password',
      ]) ?>
      <button type="submit" class="tombol tombol--kecil">Ganti password</button>
    </form>
  </div>
</section>
<?php tampil_bawah(); ?>
