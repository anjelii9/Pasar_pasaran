<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
mulai_sesi();
$u = wajib_user();

// Tandai semua notifikasi sudah dibaca (POST + CSRF).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    if (($_POST['aksi'] ?? '') === 'baca') {
        jalankan('UPDATE notifikasi SET dibaca = 1 WHERE pengguna_id = ?', [$u['id']]);
    }
    arahkan('dashboard.php#notifikasi');
}

$p        = pengaturan();
$riwayat  = ambil_semua('SELECT * FROM tenant WHERE pengguna_id = ? ORDER BY id DESC', [$u['id']]);
$t        = $riwayat[0] ?? null;   // pendaftaran terbaru
$notif    = ambil_semua('SELECT * FROM notifikasi WHERE pengguna_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]);
$belum    = hitung('SELECT COUNT(*) FROM notifikasi WHERE pengguna_id = ? AND dibaca = 0', [$u['id']]);
$w        = waktu_event();
$boleh    = $t === null || $t['status'] === 'ditolak';   // boleh membuat pendaftaran baru
$biaya    = $t !== null ? (int)$t['biaya'] : harga_booth();

tampil_atas('Dashboard');
?>
<section class="wadah bagian bagian--dash" aria-labelledby="judul-dash">
  <p class="bagian__kicker">Dashboard tenant</p>
  <h1 id="judul-dash">Halo, <?= e($u['nama']) ?></h1>
  <?php tampil_flash(); ?>

  <!-- Ringkasan akun dan status -->
  <div class="grid-ringkas">
    <div class="kartu">
      <h2>Ringkasan akun</h2>
      <dl class="detail">
        <div><dt>Nama</dt><dd><?= e($u['nama']) ?></dd></div>
        <div><dt>Email</dt><dd><?= e($u['email']) ?></dd></div>
        <div><dt>Pendaftaran</dt><dd><?= count($riwayat) ?> kali</dd></div>
      </dl>
      <p><a class="tautan-panah" href="akun.php">Kelola akun →</a></p>
    </div>
    <div class="kartu">
      <h2>Status pendaftaran</h2>
      <?php if ($t === null): ?>
        <p>Kamu belum mendaftar sebagai tenant.</p>
      <?php else: ?>
        <p class="status-besar"><?= lencana($t['status']) ?></p>
        <p><strong><?= e($t['nama_brand']) ?></strong><br><small>Dikirim <?= e(waktu_singkat($t['dibuat_pada'])) ?></small></p>
        <?php if ($t['status'] === 'disetujui'): ?>
          <p>Pembayaran: <?= lencana($t['status_bayar'], 'bayar') ?></p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="kartu kartu--harga">
      <h2>Biaya booth</h2>
      <p class="harga-kartu__angka harga-kartu__angka--kecil"><?= e(rupiah($biaya)) ?></p>
      <p><small>per booth, dibayar setelah disetujui</small></p>
    </div>
  </div>

  <!-- Panel sesuai status -->
  <?php if ($t === null): ?>
    <div class="panel">
      <h2>Mulai daftar</h2>
      <?php if (pendaftaran_terbuka()): ?>
        <p>Isi formulir pendaftaran tenant. Panitia akan menyeleksi dan mengabari hasilnya lewat email dan dashboard ini.</p>
        <p><a class="tombol" href="pendaftaran.php">Isi formulir pendaftaran</a></p>
      <?php else: ?>
        <p class="pesan pesan--info"><?= kuota()['tersedia'] <= 0 ? 'Kuota stand sudah penuh.' : 'Pendaftaran tenant sedang ditutup.' ?></p>
      <?php endif; ?>
    </div>

  <?php elseif ($t['status'] === 'menunggu'): ?>
    <div class="panel panel--menunggu">
      <h2>Pendaftaran sedang ditinjau</h2>
      <p>Terima kasih sudah mendaftar. Panitia sedang menyeleksi pendaftaran <strong><?= e($t['nama_brand']) ?></strong>. Hasilnya akan dikirim ke <strong><?= e($t['email']) ?></strong> dan muncul di sini.</p>
      <p>Masih ada yang salah? Kamu boleh memperbaiki data selama belum diputuskan.</p>
      <p><a class="tombol tombol--sekunder tombol--kecil" href="pendaftaran.php">Ubah pendaftaran</a></p>
    </div>

  <?php elseif ($t['status'] === 'ditolak'): ?>
    <div class="panel panel--ditolak">
      <h2>Pendaftaran belum bisa kami terima</h2>
      <p>Alasan dari panitia:</p>
      <blockquote class="kutipan"><?= teks_html((string)$t['alasan']) ?></blockquote>
      <?php if ($boleh && pendaftaran_terbuka()): ?>
        <p>Kamu boleh memperbaiki dan mendaftar lagi. Isian sebelumnya sudah terisi.</p>
        <p><a class="tombol tombol--kecil" href="pendaftaran.php">Daftar lagi</a></p>
      <?php endif; ?>
    </div>

  <?php else: /* disetujui */ ?>
    <div class="panel panel--disetujui">
      <h2>Selamat, pendaftaranmu disetujui</h2>
      <div class="nomor-stand">
        <span class="nomor-stand__label">Nomor stand</span>
        <span class="nomor-stand__angka"><?= e((string)$t['nomor_stand']) ?></span>
      </div>
      <?php if (!empty($t['alasan'])): ?>
        <p>Catatan dari panitia:</p>
        <blockquote class="kutipan"><?= teks_html((string)$t['alasan']) ?></blockquote>
      <?php endif; ?>

      <h3>Pembayaran booth</h3>
      <p>Biaya: <strong><?= e(rupiah($biaya)) ?></strong> · Status: <?= lencana($t['status_bayar'], 'bayar') ?></p>
      <?php if (trim($p['info_pembayaran']) !== ''): ?>
        <div class="info-bayar"><?= teks_html($p['info_pembayaran']) ?></div>
      <?php else: ?>
        <p class="pesan pesan--info">Informasi rekening pembayaran akan diberikan panitia.</p>
      <?php endif; ?>

      <?php if ($t['status_bayar'] === 'menunggu_verifikasi'): ?>
        <p>Bukti pembayaran sudah diterima (<?= e(waktu_singkat($t['bayar_diunggah_pada'])) ?>) dan menunggu verifikasi panitia.
          <a href="<?= e(url_berkas((int)$t['id'], 'bukti')) ?>" target="_blank" rel="noopener">Lihat bukti</a></p>
      <?php elseif ($t['status_bayar'] === 'lunas'): ?>
        <p class="pesan pesan--ok">Pembayaran sudah diverifikasi. Sampai jumpa di acara!</p>
      <?php endif; ?>
      <?php if ($t['status_bayar'] === 'belum' && !empty($t['catatan_bayar'])): ?>
        <p class="pesan pesan--galat" role="alert">Bukti sebelumnya belum bisa diverifikasi: <?= e((string)$t['catatan_bayar']) ?></p>
      <?php endif; ?>

      <?php if ($t['status_bayar'] !== 'lunas'): ?>
        <form method="post" action="pembayaran.php" enctype="multipart/form-data" novalidate data-validasi class="form-bayar">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <?= isian_berkas('bukti', $t['status_bayar'] === 'belum' ? 'Unggah bukti pembayaran' : 'Ganti bukti pembayaran', null,
              'Foto atau scan bukti transfer. JPG, PNG, WEBP, atau PDF, maksimal 3 MB.',
              ['accept' => 'application/pdf,image/jpeg,image/png,image/webp', 'required' => true, 'data-wajib' => '1',
               'data-maks-mb' => 3, 'data-tipe' => 'pdf,jpg,jpeg,png,webp']) ?>
          <button type="submit" class="tombol tombol--kecil">Kirim bukti pembayaran</button>
        </form>
      <?php endif; ?>

      <h3>Jadwal persiapan</h3>
      <?php $jp = jadwal_persiapan(); if ($jp): ?>
        <ol class="garis-waktu">
          <?php foreach ($jp as $j): ?>
            <li><span class="garis-waktu__waktu"><?= e($j['waktu']) ?></span> <strong><?= e($j['judul']) ?></strong>
              <?php if ($j['keterangan']): ?><br><small><?= e($j['keterangan']) ?></small><?php endif; ?></li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?>
        <p>Jadwal persiapan akan diumumkan panitia.</p>
      <?php endif; ?>

      <h3>Ketentuan tenant</h3>
      <?php $kt = ketentuan_tenant(); if ($kt): ?>
        <?php foreach ($kt as $a): ?>
          <details class="akordeon"><summary><?= e($a['judul']) ?></summary><p><?= teks_html($a['isi']) ?></p></details>
        <?php endforeach; ?>
      <?php else: ?>
        <p>Ketentuan tenant akan diumumkan panitia.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <!-- Tentang -->
  <div class="kartu" id="tentang">
    <h2>Tentang Pasar Pasaran</h2>
    <?php foreach (preg_split('/\n{2,}/', $p['tentang']) ?: [] as $para): ?>
      <p><?= teks_html(trim($para)) ?></p>
    <?php endforeach; ?>
  </div>

  <!-- Informasi event -->
  <div class="kartu" id="info-event">
    <h2>Informasi event</h2>
    <dl class="detail detail--lebar">
      <div><dt>Tanggal</dt><dd><?= e($w['tanggal']) ?></dd></div>
      <div><dt>Waktu</dt><dd><?= e($w['jam']) ?></dd></div>
      <div><dt>Lokasi</dt><dd><?= e($p['event_lokasi']) ?><?= $p['event_alamat'] !== '' ? ', ' . e($p['event_alamat']) : '' ?></dd></div>
    </dl>
    <?php $ja = jadwal_acara(); if ($ja): ?>
      <h3>Rundown acara</h3>
      <ol class="garis-waktu">
        <?php foreach ($ja as $j): ?>
          <li><span class="garis-waktu__waktu"><?= e($j['waktu']) ?></span> <strong><?= e($j['judul']) ?></strong>
            <?php if ($j['keterangan']): ?><br><small><?= e($j['keterangan']) ?></small><?php endif; ?></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <?php if ($t === null || $t['status'] !== 'disetujui'): ?>
      <p><strong>Biaya booth <?= e(rupiah(harga_booth())) ?></strong>. Informasi pembayaran muncul di sini setelah pendaftaran disetujui.</p>
    <?php endif; ?>
  </div>

  <!-- Notifikasi -->
  <div class="kartu" id="notifikasi">
    <h2>Notifikasi <?php if ($belum > 0): ?><span class="lencana lencana--menunggu"><?= $belum ?> baru</span><?php endif; ?></h2>
    <?php if (!$notif): ?>
      <p class="kosong">Belum ada notifikasi. Keputusan panitia akan muncul di sini.</p>
    <?php else: ?>
      <ul class="daftar-notif">
        <?php foreach ($notif as $n): ?>
          <li class="<?= (int)$n['dibaca'] === 0 ? 'notif--baru' : '' ?>">
            <strong><?= e($n['judul']) ?></strong>
            <span><?= e($n['isi']) ?></span>
            <small><?= e(waktu_singkat($n['dibuat_pada'])) ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($belum > 0): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="baca">
          <button type="submit" class="tombol tombol--sekunder tombol--kecil">Tandai semua sudah dibaca</button></form>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <!-- Riwayat -->
  <div class="kartu" id="riwayat">
    <h2>Riwayat pendaftaran</h2>
    <?php if (!$riwayat): ?>
      <p class="kosong">Belum ada riwayat pendaftaran.</p>
    <?php else: ?>
      <div class="tabel-bungkus" tabindex="0" role="region" aria-label="Riwayat pendaftaran (geser untuk melihat semua kolom)">
        <table>
          <caption class="sr-only">Riwayat pendaftaran tenant</caption>
          <thead><tr><th scope="col">Tanggal</th><th scope="col">Brand</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Stand</th><th scope="col">Pembayaran</th></tr></thead>
          <tbody>
          <?php foreach ($riwayat as $r): ?>
            <tr>
              <td><?= e(waktu_singkat($r['dibuat_pada'])) ?></td>
              <td><?= e($r['nama_brand']) ?></td>
              <td><?= e($r['kategori']) ?></td>
              <td><?= lencana($r['status']) ?></td>
              <td><?= $r['nomor_stand'] ? e((string)$r['nomor_stand']) : '–' ?></td>
              <td><?= $r['status'] === 'disetujui' ? lencana($r['status_bayar'], 'bayar') : '–' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php tampil_bawah(); ?>