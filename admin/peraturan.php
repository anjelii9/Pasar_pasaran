<?php
declare(strict_types=1);
require __DIR__ . '/../fungsi.php';
mulai_sesi();
wajib_admin();

const JENIS_ATURAN = ['tenant' => 'Ketentuan tenant (masuk email dan dashboard tenant)', 'umum' => 'Informasi tambahan event'];

$edit_id = (int)($_GET['ubah'] ?? 0);
$edit    = $edit_id > 0 ? ambil_satu('SELECT * FROM peraturan WHERE id = ?', [$edit_id]) : null;
$v       = $edit ?? ['untuk' => 'tenant', 'judul' => '', 'isi' => '', 'urutan' => ''];
$err     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $aksi = (string)($_POST['aksi'] ?? '');

    if ($aksi === 'hapus') {
        jalankan('DELETE FROM peraturan WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        flash('ok', 'Peraturan dihapus.');
        arahkan('peraturan.php');
    }

    if ($aksi === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $d  = [
            'untuk'  => (string)($_POST['untuk'] ?? ''),
            'judul'  => teks_bersih($_POST['judul'] ?? ''),
            'isi'    => teks_bersih($_POST['isi'] ?? '', true),
            'urutan' => trim((string)($_POST['urutan'] ?? '')),
        ];
        if (!isset(JENIS_ATURAN[$d['untuk']]))                               { $err['untuk'] = 'Pilih jenis peraturan.'; }
        if ($g = periksa_panjang($d['judul'], 'Judul', 3, 120))              { $err['judul'] = $g; }
        if ($g = periksa_panjang($d['isi'], 'Isi', 10, 1000))                { $err['isi'] = $g; }
        if ($d['urutan'] !== '' && !preg_match('/^\d{1,4}$/', $d['urutan'])) { $err['urutan'] = 'Urutan berupa angka 0–9999.'; }
        $v = $d;

        if (!$err) {
            $urut = $d['urutan'] === '' ? hitung('SELECT COALESCE(MAX(urutan), 0) + 1 FROM peraturan WHERE untuk = ?', [$d['untuk']]) : (int)$d['urutan'];
            if ($id > 0 && ambil_satu('SELECT id FROM peraturan WHERE id = ?', [$id]) !== null) {
                jalankan('UPDATE peraturan SET untuk = ?, judul = ?, isi = ?, urutan = ? WHERE id = ?', [$d['untuk'], $d['judul'], $d['isi'], $urut, $id]);
                flash('ok', 'Peraturan diperbarui.');
            } else {
                jalankan('INSERT INTO peraturan (untuk, judul, isi, urutan) VALUES (?, ?, ?, ?)', [$d['untuk'], $d['judul'], $d['isi'], $urut]);
                flash('ok', 'Peraturan ditambahkan.');
            }
            arahkan('peraturan.php');
        }
        $edit = $id > 0 ? ambil_satu('SELECT * FROM peraturan WHERE id = ?', [$id]) : null;
    }
}

$rows = ambil_semua("SELECT * FROM peraturan ORDER BY CASE untuk WHEN 'tenant' THEN 0 ELSE 1 END, urutan, id");

admin_atas('Peraturan', 'peraturan');
?>
<h1>Peraturan dan informasi tambahan</h1>
<p>Ketentuan tenant masuk ke email dan dashboard tenant yang disetujui. Semua item juga tampil di landing page.</p>
<?php tampil_flash(); ?>

<section class="kartu" aria-labelledby="h-daftar-aturan">
  <h2 id="h-daftar-aturan">Daftar</h2>
  <?php if (!$rows): ?><p class="kosong">Belum ada peraturan.</p><?php else: ?>
    <div class="tabel-bungkus" tabindex="0" role="region" aria-label="Daftar peraturan">
      <table>
        <thead><tr><th scope="col">Urutan</th><th scope="col">Jenis</th><th scope="col">Judul</th><th scope="col">Isi</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= (int)$r['urutan'] ?></td>
            <td><?= $r['untuk'] === 'tenant' ? 'Ketentuan tenant' : 'Informasi' ?></td>
            <td><?= e($r['judul']) ?></td>
            <td><?= e(mb_strimwidth($r['isi'], 0, 90, '…')) ?></td>
            <td class="sel-aksi">
              <a class="tombol tombol--kecil tombol--sekunder" href="peraturan.php?ubah=<?= (int)$r['id'] ?>#form-aturan">Ubah</a>
              <form method="post" data-konfirmasi="Hapus peraturan &quot;<?= e($r['judul']) ?>&quot;?">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button type="submit" class="tombol tombol--kecil tombol--bahaya">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="kartu" id="form-aturan" aria-labelledby="h-form-aturan">
  <h2 id="h-form-aturan"><?= $edit ? 'Ubah peraturan' : 'Tambah peraturan' ?></h2>
  <form method="post" novalidate data-validasi>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    <?= isian('select', 'untuk', 'Jenis', (string)$v['untuk'], $err['untuk'] ?? null, ['required' => true, 'data-aturan' => 'wajib', 'data-label' => 'Jenis'], '', JENIS_ATURAN) ?>
    <?= isian('text', 'judul', 'Judul', (string)$v['judul'], $err['judul'] ?? null, ['required' => true, 'maxlength' => 120, 'data-aturan' => 'teks', 'data-min' => 3, 'data-max' => 120, 'data-label' => 'Judul']) ?>
    <?= isian('textarea', 'isi', 'Isi', (string)$v['isi'], $err['isi'] ?? null, ['rows' => 5, 'required' => true, 'maxlength' => 1000, 'data-aturan' => 'teks', 'data-min' => 10, 'data-max' => 1000, 'data-label' => 'Isi']) ?>
    <?= isian('text', 'urutan', 'Urutan (opsional)', (string)$v['urutan'], $err['urutan'] ?? null, ['inputmode' => 'numeric', 'maxlength' => 4], 'Angka kecil tampil lebih dulu.') ?>
    <button type="submit" class="tombol"><?= $edit ? 'Simpan perubahan' : 'Tambah' ?></button>
    <?php if ($edit): ?><a class="tombol tombol--sekunder" href="peraturan.php">Batal</a><?php endif; ?>
  </form>
</section>
<?php admin_bawah(); ?>
