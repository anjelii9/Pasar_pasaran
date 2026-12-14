<?php
declare(strict_types=1);
require __DIR__ . '/../fungsi.php';
mulai_sesi();
wajib_admin();

$p   = pengaturan();
$v   = $p;
$err = [];
$v['pendaftaran_buka'] = $p['pendaftaran_buka'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $in = fn(string $k, bool $banyak = false): string => teks_bersih($_POST[$k] ?? '', $banyak);
    $d  = [];

    $d['hero_judul']     = $in('hero_judul');
    $d['hero_subjudul']  = $in('hero_subjudul');
    $d['hero_deskripsi'] = $in('hero_deskripsi', true);
    $d['tentang']        = $in('tentang', true);
    $d['tujuan']         = $in('tujuan', true);
    $d['event_lokasi']   = $in('event_lokasi');
    $d['event_alamat']   = $in('event_alamat');
    $d['stand_prefix']   = strtoupper($in('stand_prefix'));
    $d['info_pembayaran'] = $in('info_pembayaran', true);
    $d['penyelenggara']  = $in('penyelenggara');
    $d['kontak_email']   = mb_strtolower($in('kontak_email'));
    $d['kontak_wa']      = $in('kontak_wa');
    $d['kontak_instagram'] = $in('kontak_instagram');
    $d['kontak_alamat']  = $in('kontak_alamat');

    if ($g = periksa_panjang($d['hero_judul'], 'Judul hero', 3, 60))         { $err['hero_judul'] = $g; }
    if (mb_strlen($d['hero_subjudul']) > 80)                                 { $err['hero_subjudul'] = 'Subjudul maksimal 80 karakter.'; }
    if ($g = periksa_panjang($d['hero_deskripsi'], 'Deskripsi hero', 20, 400)) { $err['hero_deskripsi'] = $g; }
    if ($g = periksa_panjang($d['tentang'], 'Tentang event', 20, 1500))      { $err['tentang'] = $g; }
    if ($g = periksa_panjang($d['tujuan'], 'Tujuan penyelenggaraan', 10, 1000)) { $err['tujuan'] = $g; }
    if ($g = periksa_panjang($d['event_lokasi'], 'Lokasi', 3, 100))          { $err['event_lokasi'] = $g; }
    if (mb_strlen($d['event_alamat']) > 200)                                 { $err['event_alamat'] = 'Alamat maksimal 200 karakter.'; }
    if ($g = periksa_panjang($d['penyelenggara'], 'Nama penyelenggara', 3, 80)) { $err['penyelenggara'] = $g; }
    if (mb_strlen($d['info_pembayaran']) > 800)                              { $err['info_pembayaran'] = 'Informasi pembayaran maksimal 800 karakter.'; }
    if (mb_strlen($d['kontak_alamat']) > 200)                                { $err['kontak_alamat'] = 'Alamat kontak maksimal 200 karakter.'; }

    $mulai   = dari_datetime_local((string)($_POST['event_mulai'] ?? ''));
    $selesai = dari_datetime_local((string)($_POST['event_selesai'] ?? ''));
    if ($mulai === null)   { $err['event_mulai'] = 'Isi tanggal dan jam mulai dengan benar.'; }
    if ($selesai === null) { $err['event_selesai'] = 'Isi tanggal dan jam selesai dengan benar.'; }
    if ($mulai !== null && $selesai !== null && strtotime($selesai) <= strtotime($mulai)) {
        $err['event_selesai'] = 'Waktu selesai harus setelah waktu mulai.';
    }
    $d['event_mulai']   = $mulai ?? $p['event_mulai'];
    $d['event_selesai'] = $selesai ?? $p['event_selesai'];

    $harga = trim((string)($_POST['harga_booth'] ?? ''));
    if (!ctype_digit($harga) || (int)$harga > 100000000) {
        $err['harga_booth'] = 'Harga berupa angka tanpa titik, 0 sampai 100.000.000.';
    }
    $d['harga_booth'] = ctype_digit($harga) ? (string)(int)$harga : $p['harga_booth'];

    $maks = trim((string)($_POST['stand_maks'] ?? ''));
    if (!ctype_digit($maks) || (int)$maks < 1 || (int)$maks > 1000) {
        $err['stand_maks'] = 'Jumlah stand berupa angka 1–1000.';
    } elseif ((int)$maks < kuota()['terisi']) {
        $err['stand_maks'] = 'Sudah ada ' . kuota()['terisi'] . ' stand terisi, jadi jumlah stand tidak boleh lebih kecil dari itu.';
    }
    $d['stand_maks'] = ctype_digit($maks) ? (string)(int)$maks : $p['stand_maks'];

    if ($d['stand_prefix'] !== '' && !preg_match('/^[A-Z0-9\-]{1,6}$/', $d['stand_prefix'])) {
        $err['stand_prefix'] = 'Awalan nomor stand 1–6 karakter: huruf, angka, atau tanda hubung. Contoh: P-';
    }
    if ($d['kontak_email'] !== '' && !filter_var($d['kontak_email'], FILTER_VALIDATE_EMAIL)) {
        $err['kontak_email'] = 'Format email kontak belum benar.';
    }
    if ($d['kontak_wa'] !== '' && !preg_match(REGEX_WA, normalisasi_wa($d['kontak_wa']))) {
        $err['kontak_wa'] = 'Nomor WhatsApp kontak tidak valid. Contoh: 081234567890';
    } elseif ($d['kontak_wa'] !== '') {
        $d['kontak_wa'] = normalisasi_wa($d['kontak_wa']);
    }
    if ($d['kontak_instagram'] !== '' && !preg_match('/^@?[A-Za-z0-9._]{1,30}$/', $d['kontak_instagram'])) {
        $err['kontak_instagram'] = 'Username Instagram hanya huruf, angka, titik, dan garis bawah.';
    }
    $d['pendaftaran_buka'] = !empty($_POST['pendaftaran_buka']) ? '1' : '0';

    // Foto latar landing page.
    $hero_baru = $_FILES['hero_bg'] ?? null;
    if ($g = periksa_unggahan($hero_baru, TIPE_GAMBAR, 5)) {
        $err['hero_bg'] = $g;
    }

    $v = $d;
    $v['pendaftaran_buka'] = $d['pendaftaran_buka'] === '1';
    $v['hero_bg'] = $p['hero_bg'];

    if (!$err) {
        $d['hero_bg'] = $p['hero_bg'];
        if (!empty($_POST['hapus_hero']) && $p['hero_bg'] !== '') {
            hapus_berkas('publik', $p['hero_bg']);
            $d['hero_bg'] = '';
        }
        if (ada_unggahan($hero_baru)) {
            $nama = simpan_unggahan($hero_baru, 'publik', TIPE_GAMBAR, 'hero');
            if ($nama !== null) {
                hapus_berkas('publik', $p['hero_bg']);
                $d['hero_bg'] = $nama;
            } else {
                $err['hero_bg'] = 'Foto gagal disimpan. Coba lagi.';
            }
        }
    }
    if (!$err) {
        simpan_pengaturan($d);
        flash('ok', 'Pengaturan event disimpan.' . ((int)$d['harga_booth'] !== (int)$p['harga_booth'] ? ' Harga baru hanya berlaku untuk pendaftaran berikutnya.' : ''));
        arahkan('event.php');
    }
}

admin_atas('Pengaturan event', 'event');
?>
<h1>Pengaturan event</h1>
<p>Semua teks di landing page, jadwal event, harga, kuota, dan informasi pembayaran dikelola di sini.</p>
<?php tampil_flash(); ?>
<?php if ($err): ?><p class="ringkasan" role="alert">Ada <?= count($err) ?> isian yang perlu diperbaiki.</p><?php endif; ?>

<form method="post" enctype="multipart/form-data" novalidate data-validasi>
  <?= csrf_field() ?>

  <fieldset>
    <legend>Landing page</legend>
    <?= isian('text', 'hero_judul', 'Judul utama', (string)$v['hero_judul'], $err['hero_judul'] ?? null, ['required' => true, 'minlength' => 3, 'maxlength' => 60, 'data-aturan' => 'teks', 'data-min' => 3, 'data-max' => 60, 'data-label' => 'Judul']) ?>
    <?= isian('text', 'hero_subjudul', 'Subjudul', (string)$v['hero_subjudul'], $err['hero_subjudul'] ?? null, ['maxlength' => 80]) ?>
    <?= isian('textarea', 'hero_deskripsi', 'Deskripsi singkat (hero)', (string)$v['hero_deskripsi'], $err['hero_deskripsi'] ?? null, ['rows' => 3, 'required' => true, 'maxlength' => 400, 'data-aturan' => 'teks', 'data-min' => 20, 'data-max' => 400, 'data-label' => 'Deskripsi']) ?>
    <?= isian('textarea', 'tentang', 'Tentang event', (string)$v['tentang'], $err['tentang'] ?? null, ['rows' => 6, 'required' => true, 'maxlength' => 1500, 'data-aturan' => 'teks', 'data-min' => 20, 'data-max' => 1500, 'data-label' => 'Tentang event'], 'Pisahkan paragraf dengan satu baris kosong.') ?>
    <?= isian('textarea', 'tujuan', 'Tujuan penyelenggaraan', (string)$v['tujuan'], $err['tujuan'] ?? null, ['rows' => 5, 'required' => true, 'maxlength' => 1000, 'data-aturan' => 'teks', 'data-min' => 10, 'data-max' => 1000, 'data-label' => 'Tujuan'], 'Satu tujuan per baris.') ?>

    <div class="isian">
      <label for="hero_bg">Foto latar hero (background)</label>
      <?php if ($p['hero_bg'] !== ''): ?>
        <p><img class="pratinjau-hero" src="<?= e(url_publik($p['hero_bg'])) ?>" alt="Foto latar saat ini"></p>
        <label class="opsi"><input type="checkbox" name="hapus_hero" value="1"> Hapus foto ini (kembali ke ilustrasi bawaan)</label>
      <?php else: ?>
        <p class="bantu">Saat ini memakai ilustrasi Bali bawaan.</p>
      <?php endif; ?>
      <input type="file" id="hero_bg" name="hero_bg" accept="image/jpeg,image/png,image/webp" data-aturan="berkas" data-maks-mb="5" data-tipe="jpg,jpeg,png,webp" data-label="Foto latar" aria-describedby="bantu-hero_bg err-hero_bg">
      <p class="bantu" id="bantu-hero_bg">JPG, PNG, atau WEBP, maksimal 5 MB. Disarankan foto landscape beresolusi minimal 1600 px.</p>
      <p class="error" id="err-hero_bg"><?= e($err['hero_bg'] ?? '') ?></p>
    </div>
  </fieldset>

  <fieldset>
    <legend>Jadwal dan lokasi</legend>
    <div class="baris-dua">
      <?= isian('datetime-local', 'event_mulai', 'Mulai', ke_datetime_local((string)$v['event_mulai']), $err['event_mulai'] ?? null, ['required' => true, 'data-aturan' => 'wajib', 'data-label' => 'Waktu mulai']) ?>
      <?= isian('datetime-local', 'event_selesai', 'Selesai', ke_datetime_local((string)$v['event_selesai']), $err['event_selesai'] ?? null, ['required' => true, 'data-aturan' => 'wajib', 'data-label' => 'Waktu selesai']) ?>
    </div>
    <?= isian('text', 'event_lokasi', 'Lokasi', (string)$v['event_lokasi'], $err['event_lokasi'] ?? null, ['required' => true, 'maxlength' => 100, 'data-aturan' => 'teks', 'data-min' => 3, 'data-max' => 100, 'data-label' => 'Lokasi']) ?>
    <?= isian('text', 'event_alamat', 'Alamat lengkap lokasi', (string)$v['event_alamat'], $err['event_alamat'] ?? null, ['maxlength' => 200]) ?>
    <p class="bantu">Rundown acara dan jadwal persiapan diatur di menu <a href="jadwal.php">Jadwal</a>.</p>
  </fieldset>

  <fieldset>
    <legend>Booth dan pendaftaran</legend>
    <div class="baris-dua">
      <?= isian('text', 'harga_booth', 'Harga booth (Rp)', (string)$v['harga_booth'], $err['harga_booth'] ?? null, ['inputmode' => 'numeric', 'required' => true, 'maxlength' => 9, 'data-aturan' => 'angka', 'data-min' => 0, 'data-max' => 100000000, 'data-label' => 'Harga'], 'Angka saja, contoh 1000000. Berlaku untuk pendaftaran baru.') ?>
      <?= isian('text', 'stand_maks', 'Jumlah stand tersedia', (string)$v['stand_maks'], $err['stand_maks'] ?? null, ['inputmode' => 'numeric', 'required' => true, 'maxlength' => 4, 'data-aturan' => 'angka', 'data-min' => 1, 'data-max' => 1000, 'data-label' => 'Jumlah stand'], 'Terisi sekarang: ' . kuota()['terisi'] . '.') ?>
    </div>
    <?= isian('text', 'stand_prefix', 'Awalan nomor stand', (string)$v['stand_prefix'], $err['stand_prefix'] ?? null, ['maxlength' => 6, 'autocomplete' => 'off'], 'Dipakai untuk usulan nomor otomatis, contoh P- menghasilkan P-01, P-02.') ?>
    <?= kotak_cek('pendaftaran_buka', 'Pendaftaran tenant dibuka', (bool)$v['pendaftaran_buka'], null, ['data-aturan' => null]) ?>
    <?= isian('textarea', 'info_pembayaran', 'Informasi pembayaran (rekening / metode)', (string)$v['info_pembayaran'], $err['info_pembayaran'] ?? null, ['rows' => 5, 'maxlength' => 800], 'Tampil di dashboard tenant yang disetujui dan di email. Contoh: Bank BCA 1234567890 a.n. Panitia Peken Bali. Isi nama bank, nomor, dan nama pemilik rekening.') ?>
  </fieldset>

  <fieldset>
    <legend>Kontak penyelenggara</legend>
    <?= isian('text', 'penyelenggara', 'Nama penyelenggara', (string)$v['penyelenggara'], $err['penyelenggara'] ?? null, ['required' => true, 'maxlength' => 80, 'data-aturan' => 'teks', 'data-min' => 3, 'data-max' => 80, 'data-label' => 'Nama penyelenggara']) ?>
    <div class="baris-dua">
      <?= isian('email', 'kontak_email', 'Email kontak', (string)$v['kontak_email'], $err['kontak_email'] ?? null, ['maxlength' => 120]) ?>
      <?= isian('tel', 'kontak_wa', 'WhatsApp kontak', (string)$v['kontak_wa'], $err['kontak_wa'] ?? null, ['inputmode' => 'numeric', 'maxlength' => 18]) ?>
    </div>
    <?= isian('text', 'kontak_instagram', 'Instagram', (string)$v['kontak_instagram'], $err['kontak_instagram'] ?? null, ['maxlength' => 31], 'Username saja, contoh @namaakun.') ?>
    <?= isian('text', 'kontak_alamat', 'Alamat sekretariat', (string)$v['kontak_alamat'], $err['kontak_alamat'] ?? null, ['maxlength' => 200]) ?>
  </fieldset>

  <button type="submit" class="tombol">Simpan pengaturan</button>
</form>
<?php admin_bawah(); ?>