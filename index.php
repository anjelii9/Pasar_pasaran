<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
mulai_sesi();

$p      = pengaturan();
$u      = pengguna_sekarang();
$galeri = ambil_semua('SELECT * FROM galeri ORDER BY urutan, id');
$aturan = ambil_semua("SELECT * FROM peraturan ORDER BY CASE untuk WHEN 'tenant' THEN 0 ELSE 1 END, urutan, id");
$kuota  = kuota();
$w      = waktu_event();
$bg     = url_publik($p['hero_bg']);
$buka   = pendaftaran_terbuka();

$menu = [['Tentang', '#tentang'], ['Event', '#event'], ['Harga', '#harga'], ['Dokumentasi', '#galeri']];
if ($aturan) {
    $menu[] = ['Ketentuan', '#ketentuan'];
}

tampil_atas('Pendaftaran Tenant Pasar Pasaran', [
    'kelas'       => 'halaman-depan',
    'kepala_hero' => true,
    'menu'        => $menu,
    'deskripsi'   => $p['hero_deskripsi'],
]);
?>

<!-- ===== Hero ===== -->
<section class="hero" aria-labelledby="judul-utama">
  <?php if ($bg !== ''): ?>
    <!-- Foto latar yang diunggah admin: selalu menutupi area hero di ukuran layar apa pun -->
    <div class="hero__latar hero__latar--foto" aria-hidden="true" style="background-image:url('<?= e($bg) ?>')"></div>
  <?php else: ?>
    <!-- Latar bawaan: gambar berbeda untuk HP (potongan potret) dan layar lebar -->
    <picture class="hero__latar" aria-hidden="true">
      <source media="(max-width: 47.99em)" srcset="assets/img/hero-hp-520.jpg 520w, assets/img/hero-hp-750.jpg 750w" sizes="100vw">
      <source media="(max-width: 80em)" srcset="assets/img/hero-960.jpg 960w, assets/img/hero-1600.jpg 1600w" sizes="100vw">
      <img src="assets/img/hero-1600.jpg" alt="" width="1672" height="941" fetchpriority="high" decoding="async">
    </picture>
  <?php endif; ?>

  <div class="wadah hero__isi">
    <div class="hero__kartu">
      <p class="hero__sub"><?= e($p['hero_subjudul']) ?></p>
      <h1 id="judul-utama"><?= e($p['hero_judul']) ?></h1>
      <p class="hero__teks"><?= e($p['hero_deskripsi']) ?></p>
      <div class="hero__aksi">
        <?php if ($u !== null): ?>
          <a class="tombol" href="<?= e(beranda_untuk($u)) ?>">Buka dashboard</a>
        <?php else: ?>
          <?php if ($buka): ?>
            <a class="tombol" href="registrasi.php">Daftar sebagai tenant</a>
          <?php endif; ?>
          <a class="tombol tombol--garis" href="masuk.php">Login</a>
        <?php endif; ?>
      </div>
      <?php if (!$buka): ?>
        <p class="hero__catatan" role="status">
          <?= $kuota['tersedia'] <= 0 ? 'Kuota stand sudah penuh.' : 'Pendaftaran tenant sedang ditutup.' ?>
        </p>
      <?php else: ?>
        <p class="hero__catatan"><?= e($w['tanggal']) ?> · <?= e($p['event_lokasi']) ?></p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Tentang event ===== -->
<section class="bagian" id="tentang" aria-labelledby="judul-tentang">
  <div class="wadah">
    <p class="bagian__kicker">Tentang event</p>
    <h2 id="judul-tentang" class="judul-bagian">Pasar rakyat rasa Bali dari Pasar Pasaran</h2>
    <div class="dua-kolom">
      <div class="reveal">
        <?php foreach (preg_split('/\n{2,}/', $p['tentang']) ?: [] as $para): ?>
          <p><?= teks_html(trim($para)) ?></p>
        <?php endforeach; ?>
      </div>
      <div class="kartu reveal">
        <h3>Tujuan penyelenggaraan</h3>
        <ul class="centang">
          <?php foreach (baris_teks($p['tujuan']) as $t): ?>
            <li><?= e($t) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- ===== Informasi event ===== -->
<section class="bagian bagian--beige" id="event" aria-labelledby="judul-event">
  <div class="wadah">
    <p class="bagian__kicker">Informasi event</p>
    <h2 id="judul-event" class="judul-bagian">Kapan dan di mana</h2>
    <!-- <dl>: pasangan istilah dan keterangan -->
    <dl class="info-acara">
      <div class="info-acara__item reveal"><dt>Tanggal</dt><dd><time datetime="<?= e(date('Y-m-d', (int)strtotime($p['event_mulai']))) ?>"><?= e($w['tanggal']) ?></time></dd></div>
      <div class="info-acara__item reveal"><dt>Waktu</dt><dd><?= e($w['jam']) ?></dd></div>
      <div class="info-acara__item reveal"><dt>Lokasi</dt><dd><?= e($p['event_lokasi']) ?><?= $p['event_alamat'] !== '' ? '<small>' . e($p['event_alamat']) . '</small>' : '' ?></dd></div>
      <div class="info-acara__item reveal"><dt>Stand tersedia</dt><dd><?= (int)$kuota['tersedia'] ?> dari <?= (int)$kuota['maks'] ?> stand</dd></div>
    </dl>
  </div>
</section>

<!-- ===== Harga booth ===== -->
<section class="bagian" id="harga" aria-labelledby="judul-harga">
  <div class="wadah dua-kolom dua-kolom--tengah">
    <div class="reveal">
      <p class="bagian__kicker">Harga booth</p>
      <h2 id="judul-harga" class="judul-bagian">Satu tenant, satu booth</h2>
      <p>Harga sewa booth bisa dilihat setelah kamu login. Pembayaran dilakukan setelah pendaftaran disetujui panitia, jadi tidak ada biaya saat mendaftar.</p>
      <!-- <ol> karena urutannya bermakna -->
      <ol class="alur">
        <li>Buat akun lalu login.</li>
        <li>Isi formulir pendaftaran tenant.</li>
        <li>Panitia menyeleksi dan mengirim hasilnya lewat email.</li>
        <li>Kalau disetujui, kamu mendapat nomor stand lalu melakukan pembayaran.</li>
      </ol>
    </div>
    <div class="harga-kartu reveal">
      <p class="harga-kartu__label">Biaya sewa booth</p>
      <?php if ($u !== null): ?>
        <p class="harga-kartu__angka"><?= e(rupiah(harga_booth())) ?></p>
        <p class="harga-kartu__sub">per booth, selama acara berlangsung</p>
        <a class="tombol" href="<?= e(beranda_untuk($u)) ?>">Buka dashboard</a>
      <?php else: ?>
        <p class="harga-kartu__angka harga-kartu__angka--teks">Cek harga sewa sekarang!</p>
        <p class="harga-kartu__sub">Daftar atau login untuk melihat harga sewa booth.</p>
        <a class="tombol" href="registrasi.php">Daftar untuk cek harga</a>
        <p class="harga-kartu__alih">Sudah punya akun? <a href="masuk.php">Login</a></p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== Dokumentasi (carousel) ===== -->
<section class="bagian bagian--beige" id="galeri" aria-labelledby="judul-galeri">
  <div class="wadah">
    <p class="bagian__kicker">Dokumentasi</p>
    <h2 id="judul-galeri" class="judul-bagian">Momen dari event sebelumnya</h2>

    <?php if (!$galeri): ?>
      <p class="kosong">Foto dokumentasi akan tampil di sini setelah panitia mengunggahnya.</p>
    <?php else: ?>
      <div class="carousel" data-carousel role="region" aria-roledescription="carousel" aria-label="Dokumentasi foto event">
        <div class="carousel__jalur" tabindex="0" aria-label="Geser untuk melihat foto lainnya">
          <?php foreach ($galeri as $i => $g): ?>
            <figure class="slide" role="group" aria-roledescription="slide" aria-label="Foto <?= $i + 1 ?> dari <?= count($galeri) ?>">
              <img src="<?= e(url_publik($g['file'])) ?>" alt="<?= e($g['keterangan'] ?: 'Dokumentasi event ' . NAMA_ACARA . ' foto ' . ($i + 1)) ?>" loading="<?= $i < 2 ? 'eager' : 'lazy' ?>" decoding="async">
              <?php if ($g['keterangan']): ?><figcaption><?= e($g['keterangan']) ?></figcaption><?php endif; ?>
            </figure>
          <?php endforeach; ?>
        </div>
        <?php if (count($galeri) > 1): ?>
          <div class="carousel__kontrol">
            <button type="button" class="carousel__tombol" data-arah="-1" aria-label="Foto sebelumnya">‹</button>
            <ol class="carousel__titik" aria-label="Pilih foto">
              <?php foreach ($galeri as $i => $g): ?>
                <li><button type="button" data-ke="<?= $i ?>" aria-label="Foto <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button></li>
              <?php endforeach; ?>
            </ol>
            <button type="button" class="carousel__tombol" data-arah="1" aria-label="Foto berikutnya">›</button>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ===== Peraturan dan informasi tambahan ===== -->
<?php if ($aturan): ?>
<section class="bagian" id="ketentuan" aria-labelledby="judul-ketentuan">
  <div class="wadah wadah--sempit">
    <p class="bagian__kicker">Ketentuan dan informasi</p>
    <h2 id="judul-ketentuan" class="judul-bagian">Yang perlu kamu ketahui</h2>
    <?php foreach ($aturan as $a): ?>
      <details class="akordeon reveal">
        <summary><?= e($a['judul']) ?> <span class="akordeon__tag"><?= $a['untuk'] === 'tenant' ? 'Ketentuan tenant' : 'Informasi' ?></span></summary>
        <p><?= teks_html($a['isi']) ?></p>
      </details>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php tampil_bawah(); ?>