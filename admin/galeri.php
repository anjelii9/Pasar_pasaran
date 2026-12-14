<?php
declare(strict_types=1);
require __DIR__ . '/../fungsi.php';
mulai_sesi();
wajib_admin();

const MAKS_FOTO_GALERI = 30;
$err = [];
$ket = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $aksi = (string)($_POST['aksi'] ?? '');

    if ($aksi === 'hapus') {
        $g = ambil_satu('SELECT file FROM galeri WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        if ($g !== null) {
            hapus_berkas('publik', $g['file']);
            jalankan('DELETE FROM galeri WHERE id = ?', [(int)$_POST['id']]);
            flash('ok', 'Foto dihapus dari carousel.');
        }
        arahkan('galeri.php');
    }

    if ($aksi === 'keterangan') {
        $k = teks_bersih($_POST['keterangan'] ?? '');
        $u = trim((string)($_POST['urutan'] ?? ''));
        if (mb_strlen($k) > 150 || ($u !== '' && !preg_match('/^\d{1,4}$/', $u))) {
            flash('galat', 'Keterangan maksimal 150 karakter dan urutan berupa angka.');
        } else {
            jalankan('UPDATE galeri SET keterangan = ?, urutan = ? WHERE id = ?', [$k !== '' ? $k : null, (int)$u, (int)($_POST['id'] ?? 0)]);
            flash('ok', 'Foto diperbarui.');
        }
        arahkan('galeri.php');
    }

    if ($aksi === 'unggah') {
        $ket = teks_bersih($_POST['keterangan'] ?? '');
        $b   = $_FILES['foto'] ?? null;
        if (mb_strlen($ket) > 150) {
            $err['keterangan'] = 'Keterangan maksimal 150 karakter.';
        }
        if (!ada_unggahan($b)) {
            $err['foto'] = 'Pilih foto dulu.';
        } elseif ($g = periksa_unggahan($b, TIPE_GAMBAR, 5)) {
            $err['foto'] = $g;
        }
        if (!$err && hitung('SELECT COUNT(*) FROM galeri') >= MAKS_FOTO_GALERI) {
            $err['foto'] = 'Maksimal ' . MAKS_FOTO_GALERI . ' foto. Hapus foto lama dulu.';
        }
        if (!$err) {
            $nama = simpan_unggahan($b, 'publik', TIPE_GAMBAR, 'galeri');
            if ($nama === null) {
                $err['foto'] = 'Foto gagal disimpan. Coba lagi.';
            } else {
                jalankan('INSERT INTO galeri (file, keterangan, urutan, dibuat_pada) VALUES (?, ?, ?, ?)',
                    [$nama, $ket !== '' ? $ket : null, hitung('SELECT COALESCE(MAX(urutan), 0) + 1 FROM galeri'), sekarang()]);
                flash('ok', 'Foto ditambahkan ke carousel landing page.');
                arahkan('galeri.php');
            }
        }
    }
}

$foto = ambil_semua('SELECT * FROM galeri ORDER BY urutan, id');

admin_atas('Galeri', 'galeri');
?>
<h1>Dokumentasi foto event</h1>
<p>Foto di sini tampil sebagai carousel di landing page, sesuai urutan. Terisi <?= count($foto) ?> dari <?= MAKS_FOTO_GALERI ?> foto.</p>
<?php tampil_flash(); ?>

<section class="kartu" aria-labelledby="h-unggah">
  <h2 id="h-unggah">Tambah foto</h2>
  <form method="post" enctype="multipart/form-data" novalidate data-validasi>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="unggah">
    <?= isian_berkas('foto', 'Foto', $err['foto'] ?? null, 'JPG, PNG, atau WEBP, maksimal 5 MB.',
        ['accept' => 'image/jpeg,image/png,image/webp', 'required' => true, 'data-wajib' => '1', 'data-maks-mb' => 5, 'data-tipe' => 'jpg,jpeg,png,webp']) ?>
    <?= isian('text', 'keterangan', 'Keterangan (opsional)', $ket, $err['keterangan'] ?? null, ['maxlength' => 150], 'Dipakai juga sebagai teks alternatif untuk pembaca layar.') ?>
    <button type="submit" class="tombol">Unggah foto</button>
  </form>
</section>

<section aria-labelledby="h-foto">
  <h2 id="h-foto">Foto saat ini</h2>
  <?php if (!$foto): ?><p class="kosong">Belum ada foto dokumentasi.</p><?php else: ?>
    <ul class="grid-galeri">
      <?php foreach ($foto as $f): ?>
        <li class="kartu">
          <img src="<?= e(url_publik($f['file'])) ?>" alt="<?= e($f['keterangan'] ?: 'Foto dokumentasi') ?>" loading="lazy">
          <form method="post" novalidate>
            <?= csrf_field() ?><input type="hidden" name="aksi" value="keterangan"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
            <div class="isian"><label for="ket-<?= (int)$f['id'] ?>">Keterangan</label>
              <input type="text" id="ket-<?= (int)$f['id'] ?>" name="keterangan" maxlength="150" value="<?= e((string)$f['keterangan']) ?>"></div>
            <div class="isian"><label for="urut-<?= (int)$f['id'] ?>">Urutan</label>
              <input type="text" inputmode="numeric" id="urut-<?= (int)$f['id'] ?>" name="urutan" maxlength="4" value="<?= (int)$f['urutan'] ?>"></div>
            <button type="submit" class="tombol tombol--kecil tombol--sekunder">Simpan</button>
          </form>
          <form method="post" data-konfirmasi="Hapus foto ini dari carousel?">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
            <button type="submit" class="tombol tombol--kecil tombol--bahaya">Hapus</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php admin_bawah(); ?>
