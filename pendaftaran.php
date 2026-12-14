<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
require __DIR__ . '/form_tenant.php';
mulai_sesi();
$u = wajib_user();

// Satu pengguna hanya boleh punya satu pendaftaran aktif (menunggu atau disetujui).
$aktif = ambil_satu("SELECT * FROM tenant WHERE pengguna_id = ? AND status IN ('menunggu', 'disetujui') ORDER BY id DESC LIMIT 1", [$u['id']]);

if ($aktif !== null && $aktif['status'] === 'disetujui') {
    flash('ok', 'Pendaftaranmu sudah disetujui, jadi datanya tidak bisa diubah lagi. Hubungi panitia kalau ada perubahan.');
    arahkan('dashboard.php');
}

$mode_ubah = $aktif !== null;   // status menunggu: boleh diperbaiki sebelum diputuskan admin
if (!$mode_ubah && !pendaftaran_terbuka()) {
    flash('galat', kuota()['tersedia'] <= 0 ? 'Kuota stand sudah penuh.' : 'Pendaftaran tenant sedang ditutup.');
    arahkan('dashboard.php');
}

$err = [];
if ($mode_ubah) {
    $v = nilai_form_dari_baris($aktif);
} else {
    // Setelah ditolak, isian lama dipakai lagi supaya tidak mengetik ulang (berkas harus diunggah lagi).
    $terakhir = ambil_satu('SELECT * FROM tenant WHERE pengguna_id = ? ORDER BY id DESC LIMIT 1', [$u['id']]);
    $v = $terakhir !== null ? nilai_form_dari_baris($terakhir) : ['nama_pemilik' => $u['nama'], 'email' => $u['email']];
    unset($v['id'], $v['foto_produk'], $v['dokumen']);
    $v['setuju_biaya'] = $v['setuju_data'] = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $v = $_POST;
    $wajib_foto = !$mode_ubah || ($aktif['foto_produk'] ?? '') === '';
    [$err, $d] = validasi_tenant($_POST, $_FILES, $aktif, $wajib_foto, !$mode_ubah);

    if (!$err) {
        if ($mode_ubah) {
            // Pastikan belum diputuskan admin selagi user mengisi formulir.
            $baru = ambil_satu('SELECT status FROM tenant WHERE id = ?', [$aktif['id']]);
            if ($baru === null || $baru['status'] !== 'menunggu') {
                flash('galat', 'Pendaftaranmu baru saja diputuskan panitia, jadi tidak bisa diubah.');
                arahkan('dashboard.php');
            }
        }
        simpan_tenant($d, $_FILES, $aktif, $u['id']);
        flash('ok', $mode_ubah
            ? 'Perubahan pendaftaran tersimpan.'
            : 'Pendaftaran terkirim. Panitia akan menyeleksi dan mengabari lewat email dan dashboard.');
        arahkan('dashboard.php');
    }
}

tampil_atas($mode_ubah ? 'Ubah pendaftaran' : 'Daftar tenant');
?>
<section class="wadah bagian bagian--sempit" aria-labelledby="judul-form">
  <p><a class="tautan-balik" href="dashboard.php">← Kembali ke dashboard</a></p>
  <p class="bagian__kicker">Formulir pendaftaran tenant</p>
  <h1 id="judul-form"><?= $mode_ubah ? 'Ubah pendaftaran' : 'Daftar sebagai tenant' ?></h1>
  <p>Biaya sewa booth <strong><?= e(rupiah(harga_booth())) ?></strong>, dibayar setelah pendaftaran disetujui. Isian bertanda <span class="wajib-tanda">*</span> wajib diisi.</p>
  <?php if ($err): ?>
    <p class="ringkasan" role="alert">Ada <?= count($err) ?> isian yang perlu diperbaiki. Lihat pesan merah di bawah masing-masing isian.</p>
  <?php endif; ?>
  <?php form_tenant($v, $err, [
      'aksi'   => $mode_ubah ? 'ubah' : 'baru',
      'tombol' => $mode_ubah ? 'Simpan perubahan' : 'Kirim pendaftaran',
      'lama'   => $aktif,
      'id'     => $aktif['id'] ?? null,
      'setuju' => !$mode_ubah,
  ]); ?>
</section>
<?php tampil_bawah(); ?>
