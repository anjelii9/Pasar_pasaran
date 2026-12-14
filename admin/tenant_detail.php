<?php
declare(strict_types=1);
require __DIR__ . '/../fungsi.php';
require __DIR__ . '/../form_tenant.php';
require __DIR__ . '/../email.php';
mulai_sesi();
$admin = wajib_admin();

$baru = isset($_GET['baru']);
$id   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$t    = null;

if (!$baru) {
    $t = $id > 0 ? ambil_satu('SELECT * FROM tenant WHERE id = ?', [$id]) : null;
    if ($t === null) {
        tampil_galat(404, 'Data tenant tidak ditemukan.');
    }
}

$err_form = [];
$err_kep  = [];
$err_stand = null;
$err_bayar = null;
$v_form   = $t !== null ? nilai_form_dari_baris($t) : [];
$v_kep    = ['keputusan' => '', 'alasan' => '', 'nomor_stand' => ''];
$mode_ubah = $t !== null && isset($_GET['ubah']);

/** Pesan bawaan yang muncul otomatis di form keputusan (bisa diedit admin sebelum dikirim). */
function pesan_otomatis(string $keputusan, array $t): string
{
    if ($keputusan === 'setujui') {
        return 'Selamat! Pendaftaran ' . $t['nama_brand'] . ' kami setujui sebagai tenant ' . NAMA_ACARA . '. '
            . 'Mohon cek nomor stand, informasi pembayaran, dan jadwal persiapan di email ini, lalu selesaikan pembayaran booth '
            . 'dan unggah buktinya lewat dashboard. Sampai jumpa di acara!';
    }
    return 'Terima kasih sudah mendaftar. Setelah kami tinjau, pendaftaran ' . $t['nama_brand'] . ' belum dapat kami setujui '
        . 'karena kuota dan kurasi tenant pada edisi ini terbatas. Kami berharap bisa bekerja sama di edisi berikutnya.';
}

/** Kirim email keputusan dan beri tahu admin hasilnya lewat flash. */
function kirim_dan_lapor(int $id, string $awal): void
{
    $baris = ambil_satu('SELECT * FROM tenant WHERE id = ?', [$id]);
    if ($baris === null) {
        return;
    }
    $h = kirim_email_keputusan($baris);
    $pesan = match ($h['status']) {
        'terkirim' => $awal . ' Email sudah dikirim ke ' . $baris['email'] . '.',
        'gagal'    => $awal . ' Tapi email GAGAL terkirim (' . $h['galat'] . '). Klik "Kirim ulang email" setelah SMTP beres.',
        default    => $awal . ' Email belum dikirim karena SMTP belum diatur di config.php (isinya tetap tersimpan dan bisa dikirim ulang).',
    };
    flash($h['status'] === 'terkirim' ? 'ok' : 'galat', $pesan);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $aksi = (string)($_POST['aksi'] ?? '');

    if ($baru && $aksi === 'baru') {
        $v_form = $_POST;
        [$err_form, $d] = validasi_tenant($_POST, $_FILES, null, false, false);
        if (!$err_form) {
            $nid = simpan_tenant($d, $_FILES, null, null);
            flash('ok', 'Tenant ditambahkan secara manual dan masuk antrean "Menunggu Konfirmasi".');
            arahkan('tenant_detail.php?id=' . $nid);
        }
    } elseif ($t !== null) {
        switch ($aksi) {
            case 'ubah':
                $mode_ubah = true;
                $v_form = $_POST;
                [$err_form, $d] = validasi_tenant($_POST, $_FILES, $t, false, false);
                if (!$err_form) {
                    simpan_tenant($d, $_FILES, $t, $t['pengguna_id'] !== null ? (int)$t['pengguna_id'] : null);
                    flash('ok', 'Data tenant diperbarui.');
                    arahkan('tenant_detail.php?id=' . $id);
                }
                break;

            case 'keputusan':
                // Tanpa JavaScript pesan otomatis tidak terisi: pakai pesan bawaan supaya tetap bisa terkirim.
                if (trim((string)($_POST['alasan'] ?? '')) === '' && in_array($_POST['keputusan'] ?? '', ['setujui', 'tolak'], true)) {
                    $_POST['alasan'] = pesan_otomatis((string)$_POST['keputusan'], $t);
                }
                $v_kep = array_intersect_key($_POST, $v_kep) + $v_kep;
                [$err_kep, $k] = validasi_keputusan($_POST);
                $v_kep = ['keputusan' => $k['keputusan'], 'alasan' => $k['alasan'], 'nomor_stand' => $k['nomor_stand']];
                if (!$err_kep) {
                    [$ok, $galat] = putuskan_tenant($id, $k['keputusan'], $k['alasan'], $k['nomor_stand']);
                    if (!$ok) {
                        $err_kep[$k['keputusan'] === 'setujui' && str_contains((string)$galat, 'Nomor stand') ? 'nomor_stand' : '_umum'] = (string)$galat;
                    } else {
                        if ($k['keputusan'] === 'setujui') {
                            buat_notifikasi($t['pengguna_id'] !== null ? (int)$t['pengguna_id'] : null, 'Pendaftaran disetujui',
                                'Selamat! ' . $t['nama_brand'] . ' mendapat stand ' . $k['nomor_stand'] . '. Lihat detail pembayaran dan jadwal persiapan di dashboard.', $id);
                            kirim_dan_lapor($id, 'Pendaftaran disetujui dengan stand ' . $k['nomor_stand'] . '.');
                        } else {
                            buat_notifikasi($t['pengguna_id'] !== null ? (int)$t['pengguna_id'] : null, 'Pendaftaran ditolak',
                                'Pendaftaran ' . $t['nama_brand'] . ' belum bisa diterima. Alasan: ' . $k['alasan'], $id);
                            kirim_dan_lapor($id, 'Pendaftaran ditolak.');
                        }
                        arahkan('tenant_detail.php?id=' . $id);
                    }
                }
                break;

            case 'kirim_ulang':
                if ($t['status'] !== 'menunggu') {
                    kirim_dan_lapor($id, 'Permintaan kirim ulang diproses.');
                }
                arahkan('tenant_detail.php?id=' . $id . '#email');

            case 'reset':
                if ($t['status'] !== 'menunggu') {
                    reset_keputusan($id);
                    buat_notifikasi($t['pengguna_id'] !== null ? (int)$t['pengguna_id'] : null, 'Keputusan ditinjau ulang',
                        'Panitia membatalkan keputusan sebelumnya dan akan meninjau ulang pendaftaran ' . $t['nama_brand'] . '.', $id);
                    flash('ok', 'Keputusan dibatalkan. Pendaftaran kembali ke "Menunggu Konfirmasi" dan nomor stand dilepas.');
                }
                arahkan('tenant_detail.php?id=' . $id);

            case 'stand':
                $stand = strtoupper(trim((string)($_POST['nomor_stand'] ?? '')));
                if ($t['status'] !== 'disetujui') {
                    break;
                }
                if (!preg_match(REGEX_STAND, $stand)) {
                    $err_stand = 'Nomor stand 1–10 karakter: huruf, angka, atau tanda hubung. Contoh: P-07';
                    break;
                }
                try {
                    jalankan('UPDATE tenant SET nomor_stand = ? WHERE id = ? AND status = ?', [$stand, $id, 'disetujui']);
                    buat_notifikasi($t['pengguna_id'] !== null ? (int)$t['pengguna_id'] : null, 'Nomor stand diperbarui',
                        'Nomor stand ' . $t['nama_brand'] . ' sekarang ' . $stand . '.', $id);
                    flash('ok', 'Nomor stand diubah menjadi ' . $stand . '. Klik "Kirim ulang email" kalau tenant perlu diberi tahu lewat email.');
                    arahkan('tenant_detail.php?id=' . $id);
                } catch (PDOException $ex) {
                    if ($ex->getCode() !== '23000') {
                        throw $ex;
                    }
                    $err_stand = 'Nomor stand ' . $stand . ' sudah dipakai tenant lain.';
                }
                break;

            case 'bayar':
                $sb      = (string)($_POST['status_bayar'] ?? '');
                $catatan = teks_bersih($_POST['catatan_bayar'] ?? '', true);
                if ($t['status'] !== 'disetujui') {
                    break;
                }
                if (!isset(LABEL_BAYAR[$sb])) {
                    $err_bayar = 'Pilih status pembayaran.';
                } elseif (mb_strlen($catatan) > 300) {
                    $err_bayar = 'Catatan maksimal 300 karakter.';
                } elseif ($sb === 'belum' && $t['status_bayar'] === 'menunggu_verifikasi' && $catatan === '') {
                    $err_bayar = 'Isi catatan kenapa bukti pembayaran belum bisa diverifikasi, supaya tenant tahu harus memperbaiki apa.';
                }
                if ($err_bayar === null) {
                    $uid = $t['pengguna_id'] !== null ? (int)$t['pengguna_id'] : null;
                    jalankan(
                        'UPDATE tenant SET status_bayar = ?, catatan_bayar = ?, bayar_diverifikasi_pada = ? WHERE id = ? AND status = ?',
                        [$sb, $catatan !== '' ? $catatan : null, $sb === 'lunas' ? sekarang() : null, $id, 'disetujui']
                    );
                    if ($sb !== $t['status_bayar']) {
                        if ($sb === 'lunas') {
                            buat_notifikasi($uid, 'Pembayaran lunas', 'Pembayaran booth ' . $t['nama_brand'] . ' sudah diverifikasi. Sampai jumpa di acara!', $id);
                        } elseif ($sb === 'belum' && $catatan !== '') {
                            buat_notifikasi($uid, 'Bukti pembayaran belum sesuai', 'Catatan panitia: ' . $catatan, $id);
                        }
                    }
                    flash('ok', 'Status pembayaran diubah menjadi ' . LABEL_BAYAR[$sb] . '.');
                    arahkan('tenant_detail.php?id=' . $id . '#pembayaran');
                }
                break;

            case 'hapus':
                hapus_tenant($id);
                flash('ok', 'Data tenant "' . $t['nama_brand'] . '" dihapus.');
                arahkan('tenant.php');
        }
    }
    // Muat ulang baris setelah kemungkinan perubahan, supaya tampilan sesuai.
    if ($t !== null) {
        $t = ambil_satu('SELECT * FROM tenant WHERE id = ?', [$id]) ?? $t;
    }
}

// ---------- Tampilan ----------
if ($baru) {
    admin_atas('Tambah tenant', 'tenant');
    ?>
    <p><a class="tautan-balik" href="tenant.php">← Kembali ke daftar tenant</a></p>
    <h1>Tambah tenant manual</h1>
    <p>Untuk tenant yang mendaftar lewat jalur lain. Data masuk sebagai "Menunggu Konfirmasi", lalu kamu bisa menyetujui atau menolaknya.</p>
    <?php if ($err_form): ?><p class="ringkasan" role="alert">Ada <?= count($err_form) ?> isian yang perlu diperbaiki.</p><?php endif; ?>
    <?php form_tenant($v_form, $err_form, ['aksi' => 'baru', 'tombol' => 'Simpan tenant', 'lama' => null, 'id' => null, 'setuju' => false]); ?>
    <?php
    admin_bawah();
    exit;
}

$emails = ambil_semua('SELECT id, subjek, status, galat, ke_email, dibuat_pada FROM pesan_email WHERE tenant_id = ? ORDER BY id DESC', [$id]);
$lihat_email = (int)($_GET['email'] ?? 0);
$isi_email = $lihat_email > 0 ? ambil_satu('SELECT isi_html, subjek FROM pesan_email WHERE id = ? AND tenant_id = ?', [$lihat_email, $id]) : null;
$pemilik_akun = $t['pengguna_id'] !== null ? ambil_satu('SELECT nama, email FROM pengguna WHERE id = ?', [$t['pengguna_id']]) : null;

admin_atas($t['nama_brand'], 'tenant');
?>
<p><a class="tautan-balik" href="tenant.php">← Kembali ke daftar tenant</a></p>
<div class="judul-aksi">
  <h1><?= e($t['nama_brand']) ?></h1>
  <p><?= lencana($t['status']) ?> <?php if ($t['status'] === 'disetujui'): ?><?= lencana($t['status_bayar'], 'bayar') ?><?php endif; ?></p>
</div>
<?php tampil_flash(); ?>

<?php if ($mode_ubah): ?>
  <h2>Ubah data tenant</h2>
  <p><a href="tenant_detail.php?id=<?= $id ?>">Batal, kembali ke detail</a></p>
  <?php if ($err_form): ?><p class="ringkasan" role="alert">Ada <?= count($err_form) ?> isian yang perlu diperbaiki.</p><?php endif; ?>
  <?php form_tenant($v_form, $err_form, ['aksi' => 'ubah', 'tombol' => 'Simpan perubahan', 'lama' => $t, 'id' => $id, 'setuju' => false]); ?>
<?php else: ?>

<section class="kartu" aria-labelledby="h-data">
  <h2 id="h-data">Data pendaftaran</h2>
  <dl class="detail detail--lebar">
    <div><dt>Nama pemilik</dt><dd><?= e($t['nama_pemilik']) ?></dd></div>
    <div><dt>Email</dt><dd><a href="mailto:<?= e($t['email']) ?>"><?= e($t['email']) ?></a></dd></div>
    <div><dt>WhatsApp</dt><dd><a href="https://wa.me/62<?= e(substr($t['whatsapp'], 1)) ?>" rel="noopener"><?= e($t['whatsapp']) ?></a></dd></div>
    <div><dt>Alamat usaha</dt><dd><?= e($t['alamat']) ?></dd></div>
    <div><dt>Kategori</dt><dd><?= e($t['kategori']) ?></dd></div>
    <div><dt>Produk</dt><dd><?= e($t['produk']) ?></dd></div>
    <div><dt>Deskripsi usaha</dt><dd><?= teks_html($t['deskripsi']) ?></dd></div>
    <div><dt>Konsep booth</dt><dd><?= teks_html($t['konsep_booth']) ?></dd></div>
    <div><dt>Kebutuhan fasilitas</dt><dd><?= e($t['fasilitas'] !== '' ? $t['fasilitas'] : '–') ?><?= $t['fasilitas_lain'] ? '<br>Catatan: ' . e($t['fasilitas_lain']) : '' ?></dd></div>
    <div><dt>Jumlah penjaga</dt><dd><?= (int)$t['jumlah_penjaga'] ?> orang</dd></div>
    <div><dt>Biaya booth</dt><dd><?= e(rupiah((int)$t['biaya'])) ?> <?= (int)$t['setuju_biaya'] === 1 ? '(sudah disetujui tenant)' : '' ?></dd></div>
    <div><dt>Dikirim</dt><dd><?= e(waktu_singkat($t['dibuat_pada'])) ?><?= $pemilik_akun ? ' oleh akun ' . e($pemilik_akun['email']) : ' (input admin)' ?></dd></div>
    <div><dt>Berkas</dt><dd>
      <?php if ($t['foto_produk']): ?><a href="<?= e(url_berkas($id, 'foto')) ?>" target="_blank" rel="noopener">Foto produk</a><?php else: ?>Tidak ada foto<?php endif; ?>
      · <?php if ($t['dokumen']): ?><a href="<?= e(url_berkas($id, 'dokumen')) ?>" target="_blank" rel="noopener">Dokumen pendukung</a><?php else: ?>Tidak ada dokumen<?php endif; ?>
    </dd></div>
  </dl>
  <?php if ($t['foto_produk']): ?>
    <p><img class="foto-produk" src="<?= e(url_berkas($id, 'foto')) ?>" alt="Foto produk <?= e($t['nama_brand']) ?>" loading="lazy"></p>
  <?php endif; ?>
  <p><a class="tombol tombol--sekunder tombol--kecil" href="tenant_detail.php?id=<?= $id ?>&amp;ubah=1">Ubah data</a></p>
</section>

<!-- Keputusan -->
<section class="kartu" aria-labelledby="h-kep">
  <h2 id="h-kep">Keputusan</h2>
  <?php if ($t['status'] === 'menunggu'): ?>
    <?php if (isset($err_kep['_umum'])): ?><p class="ringkasan" role="alert"><?= e($err_kep['_umum']) ?></p><?php endif; ?>
    <?php $sisa = kuota()['tersedia']; ?>
    <p>Kuota stand: <strong><?= $sisa ?></strong> tersedia dari <?= kuota()['maks'] ?>. Alasan dan nomor stand akan dikirim ke tenant lewat email.</p>
    <form method="post" novalidate data-validasi data-konfirmasi="Kirim email keputusan ke <?= e($t['email']) ?> sekarang? Keputusan langsung disimpan dan tidak bisa dikirim dua kali tanpa tindakan baru." id="form-keputusan">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="keputusan">
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="isian">
        <p class="label-grup" id="label-kep">Keputusan <span class="wajib-tanda">*</span></p>
        <div class="opsi-grup" role="radiogroup" aria-labelledby="label-kep" aria-describedby="err-keputusan">
          <label class="opsi"><input type="radio" name="keputusan" value="setujui" required<?= $v_kep['keputusan'] === 'setujui' ? ' checked' : '' ?>> Setujui</label>
          <label class="opsi"><input type="radio" name="keputusan" value="tolak"<?= $v_kep['keputusan'] === 'tolak' ? ' checked' : '' ?>> Tolak</label>
        </div>
        <p class="error" id="err-keputusan"><?= e($err_kep['keputusan'] ?? '') ?></p>
      </div>
      <div id="blok-stand">
        <?= isian('text', 'nomor_stand', 'Nomor stand', $v_kep['nomor_stand'] !== '' ? $v_kep['nomor_stand'] : stand_berikutnya(), $err_kep['nomor_stand'] ?? null, [
            'maxlength' => 10, 'data-aturan' => 'stand', 'data-label' => 'Nomor stand', 'autocomplete' => 'off',
        ], 'Harus unik. Usulan otomatis: nomor terkecil yang masih kosong.') ?>
      </div>
      <?= isian('textarea', 'alasan', 'Pesan untuk tenant (muncul otomatis, boleh diedit)', $v_kep['alasan'], $err_kep['alasan'] ?? null, [
          'rows' => 6, 'required' => true, 'minlength' => 10, 'maxlength' => 500, 'data-aturan' => 'teks', 'data-min' => 10, 'data-max' => 500,
          'data-label' => 'Pesan',
          'data-pesan-setujui' => pesan_otomatis('setujui', $t),
          'data-pesan-tolak'   => pesan_otomatis('tolak', $t),
      ], 'Pilih Setujui atau Tolak, pesannya terisi otomatis. Cek dulu, ubah kalau perlu, lalu klik Kirim email. Pesan ini masuk ke dalam email tenant.') ?>
      <button type="submit" class="tombol">Kirim email ke tenant</button>
    </form>
  <?php else: ?>
    <dl class="detail">
      <div><dt>Hasil</dt><dd><?= lencana($t['status']) ?></dd></div>
      <?php if ($t['status'] === 'disetujui'): ?><div><dt>Nomor stand</dt><dd><strong><?= e((string)$t['nomor_stand']) ?></strong></dd></div><?php endif; ?>
      <div><dt>Alasan / catatan</dt><dd><?= teks_html((string)$t['alasan']) ?></dd></div>
      <div><dt>Diputuskan</dt><dd><?= e(waktu_singkat($t['ditinjau_pada'])) ?></dd></div>
    </dl>

    <?php if ($t['status'] === 'disetujui'): ?>
      <form method="post" novalidate data-validasi class="form-sebaris">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="stand"><input type="hidden" name="id" value="<?= $id ?>">
        <?= isian('text', 'nomor_stand', 'Ubah nomor stand', (string)($_POST['nomor_stand'] ?? $t['nomor_stand']), $err_stand, [
            'maxlength' => 10, 'required' => true, 'data-aturan' => 'stand', 'data-label' => 'Nomor stand', 'autocomplete' => 'off',
        ]) ?>
        <button type="submit" class="tombol tombol--kecil tombol--sekunder">Simpan nomor</button>
      </form>
    <?php endif; ?>

    <div class="aksi-baris">
      <form method="post" data-konfirmasi="Kirim ulang email keputusan ke <?= e($t['email']) ?>?">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="kirim_ulang"><input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" class="tombol tombol--kecil tombol--sekunder">Kirim ulang email</button>
      </form>
      <form method="post" data-konfirmasi="Batalkan keputusan? Nomor stand dilepas dan bukti pembayaran dihapus. Status kembali Menunggu Konfirmasi.">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" class="tombol tombol--kecil tombol--bahaya">Batalkan keputusan</button>
      </form>
    </div>
  <?php endif; ?>
</section>

<!-- Pembayaran -->
<?php if ($t['status'] === 'disetujui'): ?>
<section class="kartu" id="pembayaran" aria-labelledby="h-bayar">
  <h2 id="h-bayar">Pembayaran booth</h2>
  <dl class="detail">
    <div><dt>Tagihan</dt><dd><?= e(rupiah((int)$t['biaya'])) ?></dd></div>
    <div><dt>Status</dt><dd><?= lencana($t['status_bayar'], 'bayar') ?></dd></div>
    <div><dt>Bukti pembayaran</dt><dd>
      <?php if ($t['bukti_bayar']): ?>
        <a href="<?= e(url_berkas($id, 'bukti')) ?>" target="_blank" rel="noopener">Lihat bukti</a> (diunggah <?= e(waktu_singkat($t['bayar_diunggah_pada'])) ?>)
      <?php else: ?>Belum ada bukti diunggah<?php endif; ?>
    </dd></div>
    <?php if ($t['bayar_diverifikasi_pada']): ?><div><dt>Diverifikasi</dt><dd><?= e(waktu_singkat($t['bayar_diverifikasi_pada'])) ?></dd></div><?php endif; ?>
  </dl>
  <?php if ($err_bayar): ?><p class="ringkasan" role="alert"><?= e($err_bayar) ?></p><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="bayar"><input type="hidden" name="id" value="<?= $id ?>">
    <?= isian('select', 'status_bayar', 'Ubah status pembayaran', (string)($_POST['status_bayar'] ?? $t['status_bayar']), null,
        ['required' => true], '', LABEL_BAYAR) ?>
    <?= isian('textarea', 'catatan_bayar', 'Catatan untuk tenant <span class="opsional">(opsional; wajib bila bukti dikembalikan)</span>',
        (string)($_POST['catatan_bayar'] ?? $t['catatan_bayar'] ?? ''), null, ['rows' => 3, 'maxlength' => 300]) ?>
    <button type="submit" class="tombol tombol--kecil">Simpan status pembayaran</button>
  </form>
</section>
<?php endif; ?>

<!-- Riwayat email -->
<section class="kartu" id="email" aria-labelledby="h-email">
  <h2 id="h-email">Email keputusan</h2>
  <?php if (!$emails): ?>
    <p class="kosong">Belum ada email yang dikirim untuk tenant ini.</p>
  <?php else: ?>
    <ul class="daftar-ringkas">
      <?php foreach ($emails as $m): ?>
        <li>
          <span class="lencana lencana--<?= $m['status'] === 'terkirim' ? 'disetujui' : ($m['status'] === 'gagal' ? 'ditolak' : 'menunggu') ?>"><?= e(ucfirst($m['status'])) ?></span>
          <?= e($m['subjek']) ?> <small>ke <?= e($m['ke_email']) ?> · <?= e(waktu_singkat($m['dibuat_pada'])) ?></small>
          <?php if ($m['galat']): ?><br><small class="teks-galat"><?= e($m['galat']) ?></small><?php endif; ?>
          <br><a href="tenant_detail.php?id=<?= $id ?>&amp;email=<?= (int)$m['id'] ?>#email">Lihat isi email</a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if ($isi_email): ?>
    <h3>Pratinjau: <?= e($isi_email['subjek']) ?></h3>
    <iframe class="pratinjau-email" title="Pratinjau email" sandbox srcdoc="<?= e($isi_email['isi_html']) ?>"></iframe>
  <?php endif; ?>
</section>

<!-- Hapus -->
<section class="kartu kartu--bahaya" aria-labelledby="h-hapus">
  <h2 id="h-hapus">Hapus tenant</h2>
  <p>Menghapus data, berkas, notifikasi, dan riwayat email tenant ini secara permanen.</p>
  <form method="post" data-konfirmasi="Hapus tenant &quot;<?= e($t['nama_brand']) ?>&quot; secara permanen? Ini tidak bisa dibatalkan.">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $id ?>">
    <button type="submit" class="tombol tombol--kecil tombol--bahaya">Hapus tenant</button>
  </form>
</section>
<?php endif; ?>
<?php admin_bawah(); ?>