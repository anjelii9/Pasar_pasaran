<?php
declare(strict_types=1);
require __DIR__ . '/../fungsi.php';
mulai_sesi();
wajib_admin();

$k = kuota();
$stat = [
    'Total pendaftar'      => hitung('SELECT COUNT(*) FROM tenant'),
    'Menunggu konfirmasi'  => hitung("SELECT COUNT(*) FROM tenant WHERE status = 'menunggu'"),
    'Disetujui'            => hitung("SELECT COUNT(*) FROM tenant WHERE status = 'disetujui'"),
    'Ditolak'              => hitung("SELECT COUNT(*) FROM tenant WHERE status = 'ditolak'"),
    'Stand terisi'         => $k['terisi'],
    'Stand tersedia'       => $k['tersedia'],
];
$bayar_belum  = hitung("SELECT COUNT(*) FROM tenant WHERE status = 'disetujui' AND status_bayar = 'belum'");
$bayar_tunggu = hitung("SELECT COUNT(*) FROM tenant WHERE status_bayar = 'menunggu_verifikasi'");
$bayar_lunas  = hitung("SELECT COUNT(*) FROM tenant WHERE status_bayar = 'lunas'");
$pendapatan   = (int)(ambil_satu("SELECT COALESCE(SUM(biaya), 0) AS total FROM tenant WHERE status_bayar = 'lunas'")['total'] ?? 0);
$tagihan      = (int)(ambil_satu("SELECT COALESCE(SUM(biaya), 0) AS total FROM tenant WHERE status = 'disetujui' AND status_bayar <> 'lunas'")['total'] ?? 0);

$menunggu = ambil_semua("SELECT id, nama_brand, kategori, dibuat_pada FROM tenant WHERE status = 'menunggu' ORDER BY id LIMIT 8");
$verif    = ambil_semua("SELECT id, nama_brand, nomor_stand, bayar_diunggah_pada FROM tenant WHERE status_bayar = 'menunggu_verifikasi' ORDER BY id LIMIT 8");
$email_gagal = hitung("SELECT COUNT(*) FROM (SELECT tenant_id, MAX(id) AS m FROM pesan_email GROUP BY tenant_id) x JOIN pesan_email pe ON pe.id = x.m WHERE pe.status <> 'terkirim'");

admin_atas('Dashboard', 'index');
?>
<h1>Dashboard admin</h1>
<?php tampil_flash(); ?>

<?php if (!hitung('SELECT COUNT(*) FROM galeri') || atur('info_pembayaran') === ''): ?>
  <p class="pesan pesan--info">Lengkapi dulu:
    <?php if (atur('info_pembayaran') === ''): ?><a href="event.php#info_pembayaran">informasi rekening pembayaran</a>. <?php endif; ?>
    <?php if (!hitung('SELECT COUNT(*) FROM galeri')): ?><a href="galeri.php">foto dokumentasi</a> untuk carousel landing page.<?php endif; ?></p>
<?php endif; ?>

<ul class="grid-stat" aria-label="Statistik pendaftaran">
  <?php foreach ($stat as $label => $n): ?>
    <li class="stat"><span class="stat__angka"><?= (int)$n ?></span><span class="stat__label"><?= e($label) ?></span></li>
  <?php endforeach; ?>
</ul>

<div class="grid-ringkas">
  <div class="kartu">
    <h2>Pembayaran</h2>
    <p>Biaya booth: <strong><?= e(rupiah(harga_booth())) ?></strong></p>
    <dl class="detail">
      <div><dt>Belum dibayar</dt><dd><?= $bayar_belum ?></dd></div>
      <div><dt>Menunggu verifikasi</dt><dd><?= $bayar_tunggu ?></dd></div>
      <div><dt>Lunas</dt><dd><?= $bayar_lunas ?></dd></div>
      <div><dt>Sudah diterima</dt><dd><?= e(rupiah($pendapatan)) ?></dd></div>
      <div><dt>Belum diterima</dt><dd><?= e(rupiah($tagihan)) ?></dd></div>
    </dl>
  </div>
  <div class="kartu">
    <h2>Perlu ditinjau (<?= $stat['Menunggu konfirmasi'] ?>)</h2>
    <?php if (!$menunggu): ?><p class="kosong">Tidak ada pendaftaran yang menunggu.</p><?php else: ?>
      <ul class="daftar-ringkas">
        <?php foreach ($menunggu as $m): ?>
          <li><a href="tenant_detail.php?id=<?= (int)$m['id'] ?>"><?= e($m['nama_brand']) ?></a> <small><?= e($m['kategori']) ?> · <?= e(waktu_singkat($m['dibuat_pada'])) ?></small></li>
        <?php endforeach; ?>
      </ul>
      <p><a class="tautan-panah" href="tenant.php?status=menunggu">Lihat semua →</a></p>
    <?php endif; ?>
  </div>
  <div class="kartu">
    <h2>Pembayaran perlu verifikasi (<?= $bayar_tunggu ?>)</h2>
    <?php if (!$verif): ?><p class="kosong">Tidak ada bukti pembayaran baru.</p><?php else: ?>
      <ul class="daftar-ringkas">
        <?php foreach ($verif as $m): ?>
          <li><a href="tenant_detail.php?id=<?= (int)$m['id'] ?>#pembayaran"><?= e($m['nama_brand']) ?></a> <small>Stand <?= e((string)$m['nomor_stand']) ?> · <?= e(waktu_singkat($m['bayar_diunggah_pada'])) ?></small></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<?php if ($email_gagal > 0): ?>
  <p class="pesan pesan--galat" role="alert"><?= $email_gagal ?> email keputusan belum terkirim (SMTP belum diatur atau gagal). Buka detail tenant lalu klik <em>Kirim ulang email</em>.</p>
<?php endif; ?>

<div class="aksi-baris">
  <a class="tombol" href="tenant.php">Kelola tenant</a>
  <a class="tombol tombol--sekunder" href="tenant_detail.php?baru=1">Tambah tenant manual</a>
  <a class="tombol tombol--sekunder" href="../index.php">Lihat landing page</a>
</div>
<?php admin_bawah(); ?>
