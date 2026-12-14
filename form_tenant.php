<?php
declare(strict_types=1);

/**
 * Formulir data tenant. Dipakai bersama oleh pendaftaran.php (user) dan admin/tenant_detail.php (admin).
 *
 * @param array $v   nilai isian (dari POST, atau dari database lewat nilai_form_dari_baris())
 * @param array $err pesan error per kolom
 * @param array $o   opsi: aksi (nilai input hidden "aksi"), tombol (teks tombol), lama (baris tenant lama atau null),
 *                   id (id tenant, untuk tautan berkas), setuju (true = tampilkan kotak persetujuan biaya dan data)
 */
function form_tenant(array $v, array $err, array $o): void
{
    $lama = $o['lama'] ?? null;
    $nilai = static fn(string $k): string => (string)($v[$k] ?? '');
    $dipilih = is_array($v['fasilitas'] ?? null) ? $v['fasilitas'] : [];
    $harga = rupiah(harga_booth());
    ?>
    <form method="post" enctype="multipart/form-data" novalidate data-validasi id="form-tenant">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="<?= e($o['aksi']) ?>">

      <fieldset>
        <legend>Data pemilik</legend>
        <?= isian('text', 'nama_pemilik', 'Nama pemilik', $nilai('nama_pemilik'), $err['nama_pemilik'] ?? null, [
            'autocomplete' => 'name', 'required' => true, 'minlength' => 3, 'maxlength' => 60,
            'data-aturan' => 'nama', 'data-label' => 'Nama pemilik',
        ], 'Nama penanggung jawab usaha, 3–60 huruf.') ?>
        <?= isian('email', 'email', 'Email', $nilai('email'), $err['email'] ?? null, [
            'autocomplete' => 'email', 'required' => true, 'maxlength' => 120, 'data-aturan' => 'email',
        ], 'Hasil seleksi dikirim ke email ini, jadi pastikan aktif.') ?>
        <?= isian('tel', 'whatsapp', 'Nomor WhatsApp', $nilai('whatsapp'), $err['whatsapp'] ?? null, [
            'inputmode' => 'numeric', 'autocomplete' => 'tel', 'required' => true, 'maxlength' => 18, 'data-aturan' => 'wa',
        ], 'Contoh: 081234567890. Format +62 juga boleh.') ?>
      </fieldset>

      <fieldset>
        <legend>Data usaha</legend>
        <?= isian('text', 'nama_brand', 'Nama brand/UMKM', $nilai('nama_brand'), $err['nama_brand'] ?? null, [
            'required' => true, 'minlength' => 2, 'maxlength' => 80, 'data-aturan' => 'brand',
        ], 'Contoh: Kopi Senja, Snap Booth.') ?>
        <?= isian('textarea', 'alamat', 'Alamat usaha', $nilai('alamat'), $err['alamat'] ?? null, [
            'rows' => 2, 'required' => true, 'minlength' => 10, 'maxlength' => 255, 'autocomplete' => 'street-address',
            'data-aturan' => 'teks', 'data-label' => 'Alamat usaha', 'data-min' => 10, 'data-max' => 255,
        ], 'Alamat tempat usaha atau produksi (bukan alamat rumah pribadi kalau berbeda).') ?>
        <?= isian('select', 'kategori', 'Kategori usaha', $nilai('kategori'), $err['kategori'] ?? null, [
            'required' => true, 'data-aturan' => 'pilih', 'data-label' => 'kategori usaha',
        ], '', KATEGORI) ?>
        <?= isian('textarea', 'produk', 'Produk yang dijual', $nilai('produk'), $err['produk'] ?? null, [
            'rows' => 2, 'required' => true, 'minlength' => 5, 'maxlength' => 300,
            'data-aturan' => 'teks', 'data-label' => 'Produk yang dijual', 'data-min' => 5, 'data-max' => 300,
        ], 'Sebutkan produk utama, pisahkan dengan koma. Contoh: kopi susu, es teh, roti bakar.') ?>
        <?= isian('textarea', 'deskripsi', 'Deskripsi usaha', $nilai('deskripsi'), $err['deskripsi'] ?? null, [
            'rows' => 4, 'required' => true, 'minlength' => 30, 'maxlength' => 1000,
            'data-aturan' => 'teks', 'data-label' => 'Deskripsi usaha', 'data-min' => 30, 'data-max' => 1000,
        ], 'Ceritakan usahamu: sejak kapan, ciri khas, dan target pembeli. Minimal 30 karakter. ') ?>
      </fieldset>

      <fieldset>
        <legend>Rencana booth</legend>
        <?= isian('textarea', 'konsep_booth', 'Konsep booth', $nilai('konsep_booth'), $err['konsep_booth'] ?? null, [
            'rows' => 4, 'required' => true, 'minlength' => 20, 'maxlength' => 1000,
            'data-aturan' => 'teks', 'data-label' => 'Konsep booth', 'data-min' => 20, 'data-max' => 1000,
        ], 'Gambarkan tampilan booth: tema, dekorasi, cara melayani pembeli. Selaras dengan nuansa Bali menjadi nilai plus. ') ?>

        <div class="isian">
          <p class="label-grup" id="label-fasilitas">Kebutuhan fasilitas <span class="opsional">(opsional)</span></p>
          <div class="opsi-grup" role="group" aria-labelledby="label-fasilitas" aria-describedby="err-fasilitas">
            <?php foreach (FASILITAS as $i => $f): ?>
              <label class="opsi">
                <input type="checkbox" name="fasilitas[]" value="<?= e($f) ?>" <?= in_array($f, $dipilih, true) ? 'checked' : '' ?>>
                <?= e($f) ?>
              </label>
            <?php endforeach; ?>
          </div>
          <p class="error" id="err-fasilitas"><?= e($err['fasilitas'] ?? '') ?></p>
        </div>

        <?= isian('text', 'fasilitas_lain', 'Kebutuhan fasilitas lain <span class="opsional">(opsional)</span>',
            $nilai('fasilitas_lain'), $err['fasilitas_lain'] ?? null, [
                'maxlength' => 200, 'data-aturan' => 'teks-opsional', 'data-label' => 'Catatan fasilitas', 'data-max' => 200,
            ], 'Contoh: butuh 2 stop kontak, atau meja tambahan.') ?>

        <?= isian('number', 'jumlah_penjaga', 'Jumlah anggota penjaga stand', $nilai('jumlah_penjaga') ?: '1', $err['jumlah_penjaga'] ?? null, [
            'inputmode' => 'numeric', 'required' => true, 'min' => 1, 'max' => MAKS_PENJAGA, 'step' => 1,
            'data-aturan' => 'angka', 'data-label' => 'Jumlah penjaga', 'data-min' => 1, 'data-max' => MAKS_PENJAGA,
        ], 'Berapa orang yang berjaga di stand (1–' . MAKS_PENJAGA . ' orang).') ?>
      </fieldset>

      <fieldset>
        <legend>Berkas</legend>
        <?php
        $foto_lama = ($lama['foto_produk'] ?? '') !== '' ? ' Sudah ada foto: <a href="' . e(url_berkas((int)$lama['id'], 'foto')) . '" target="_blank" rel="noopener">lihat foto saat ini</a>. Pilih file baru hanya kalau mau menggantinya.' : '';
        $dok_lama  = ($lama['dokumen'] ?? '') !== '' ? ' Sudah ada dokumen: <a href="' . e(url_berkas((int)$lama['id'], 'dokumen')) . '" target="_blank" rel="noopener">lihat dokumen saat ini</a>.' : '';
        echo isian_berkas('foto_produk', 'Foto produk', $err['foto_produk'] ?? null,
            'JPG, PNG, atau WEBP, maksimal 2 MB.' . $foto_lama,
            ['accept' => 'image/jpeg,image/png,image/webp', 'data-maks-mb' => 2, 'data-tipe' => 'jpg,jpeg,png,webp',
             'required' => $lama === null || ($lama['foto_produk'] ?? '') === '' ? true : null,
             'data-wajib' => ($lama === null || ($lama['foto_produk'] ?? '') === '') ? '1' : null]);
        echo isian_berkas('dokumen', 'Dokumen pendukung <span class="opsional">(opsional)</span>', $err['dokumen'] ?? null,
            'Misalnya izin usaha, NIB, atau sertifikat PIRT. PDF, JPG, PNG, atau WEBP, maksimal 3 MB. Jangan unggah KTP.' . $dok_lama,
            ['accept' => 'application/pdf,image/jpeg,image/png,image/webp', 'data-maks-mb' => 3, 'data-tipe' => 'pdf,jpg,jpeg,png,webp']);
        ?>
      </fieldset>

      <?php if (!empty($o['setuju'])): ?>
        <fieldset>
          <legend>Biaya dan persetujuan</legend>
          <div class="kotak-harga">
            <p class="kotak-harga__label">Biaya sewa booth</p>
            <p class="kotak-harga__angka"><?= e($harga) ?> <span>per booth</span></p>
            <p class="bantu">Dibayar setelah pendaftaran disetujui panitia. Instruksi pembayaran muncul di dashboard dan dikirim lewat email.</p>
          </div>
          <?= kotak_cek('setuju_biaya', 'Saya menyetujui biaya sewa booth sebesar <strong>' . e($harga) . '</strong> apabila pendaftaran saya disetujui.',
              !empty($v['setuju_biaya']), $err['setuju_biaya'] ?? null, ['required' => true, 'data-label' => 'persetujuan biaya']) ?>
          <?= kotak_cek('setuju_data', 'Saya setuju data ini dipakai panitia untuk keperluan seleksi dan penyelenggaraan acara saja.',
              !empty($v['setuju_data']), $err['setuju_data'] ?? null, ['required' => true, 'data-label' => 'persetujuan data']) ?>
        </fieldset>
      <?php endif; ?>

      <button type="submit" class="tombol"><?= e($o['tombol']) ?></button>
    </form>
    <?php
}
