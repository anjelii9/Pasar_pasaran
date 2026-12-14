<?php
declare(strict_types=1);
require __DIR__ . '/../fungsi.php';
mulai_sesi();
wajib_admin();

const JENIS_JADWAL = ['persiapan' => 'Jadwal persiapan tenant', 'acara' => 'Rundown acara'];

$edit_id = (int)($_GET['ubah'] ?? 0);
$edit    = $edit_id > 0 ? ambil_satu('SELECT * FROM jadwal WHERE id = ?', [$edit_id]) : null;
$v       = $edit ?? ['jenis' => (string)($_GET['jenis'] ?? 'persiapan'), 'waktu' => '', 'judul' => '', 'keterangan' => '', 'urutan' => ''];
$err     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $aksi = (string)($_POST['aksi'] ?? '');

    if ($aksi === 'hapus') {
        jalankan('DELETE FROM jadwal WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        flash('ok', 'Item jadwal dihapus.');
        arahkan('jadwal.php');
    }

    if ($aksi === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $d  = [
            'jenis'      => (string)($_POST['jenis'] ?? ''),
            'waktu'      => teks_bersih($_POST['waktu'] ?? ''),
            'judul'      => teks_bersih($_POST['judul'] ?? ''),
            'keterangan' => teks_bersih($_POST['keterangan'] ?? ''),
            'urutan'     => trim((string)($_POST['urutan'] ?? '')),
        ];
        if (!isset(JENIS_JADWAL[$d['jenis']]))                                   { $err['jenis'] = 'Pilih jenis jadwal.'; }
        if ($g = periksa_panjang($d['waktu'], 'Waktu', 2, 80))                   { $err['waktu'] = $g; }
        if ($g = periksa_panjang($d['judul'], 'Kegiatan', 3, 120))               { $err['judul'] = $g; }
        if (mb_strlen($d['keterangan']) > 300)                                   { $err['keterangan'] = 'Keterangan maksimal 300 karakter.'; }
        if ($d['urutan'] !== '' && !preg_match('/^\d{1,4}$/', $d['urutan']))     { $err['urutan'] = 'Urutan berupa angka 0–9999.'; }
        $v = $d;

        if (!$err) {
            $urut = $d['urutan'] === '' ? hitung('SELECT COALESCE(MAX(urutan), 0) + 1 FROM jadwal WHERE jenis = ?', [$d['jenis']]) : (int)$d['urutan'];
            if ($id > 0 && ambil_satu('SELECT id FROM jadwal WHERE id = ?', [$id]) !== null) {
                jalankan('UPDATE jadwal SET jenis = ?, waktu = ?, judul = ?, keterangan = ?, urutan = ? WHERE id = ?',
                    [$d['jenis'], $d['waktu'], $d['judul'], $d['keterangan'] ?: null, $urut, $id]);
                flash('ok', 'Item jadwal diperbarui.');
            } else {
                jalankan('INSERT INTO jadwal (jenis, waktu, judul, keterangan, urutan) VALUES (?, ?, ?, ?, ?)',
                    [$d['jenis'], $d['waktu'], $d['judul'], $d['keterangan'] ?: null, $urut]);
                flash('ok', 'Item jadwal ditambahkan.');
            }
            arahkan('jadwal.php');
        }
        $edit = $id > 0 ? ambil_satu('SELECT * FROM jadwal WHERE id = ?', [$id]) : null;
    }
}

admin_atas('Jadwal', 'jadwal');
?>
<h1>Jadwal event</h1>
<p>Jadwal persiapan tampil di dashboard dan email tenant yang disetujui. Rundown acara tampil di dashboard tenant.</p>
<?php tampil_flash(); ?>

<?php foreach (JENIS_JADWAL as $jenis => $judul): ?>
  <?php $rows = ambil_semua('SELECT * FROM jadwal WHERE jenis = ? ORDER BY urutan, id', [$jenis]); ?>
  <section class="kartu" aria-labelledby="h-<?= e($jenis) ?>">
    <h2 id="h-<?= e($jenis) ?>"><?= e($judul) ?></h2>
    <?php if (!$rows): ?><p class="kosong">Belum ada item.</p><?php else: ?>
      <div class="tabel-bungkus" tabindex="0" role="region" aria-label="<?= e($judul) ?>">
        <table>
          <thead><tr><th scope="col">Urutan</th><th scope="col">Waktu</th><th scope="col">Kegiatan</th><th scope="col">Keterangan</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= (int)$r['urutan'] ?></td><td><?= e($r['waktu']) ?></td><td><?= e($r['judul']) ?></td><td><?= e((string)$r['keterangan']) ?></td>
              <td class="sel-aksi">
                <a class="tombol tombol--kecil tombol--sekunder" href="jadwal.php?ubah=<?= (int)$r['id'] ?>#form-jadwal">Ubah</a>
                <form method="post" data-konfirmasi="Hapus item &quot;<?= e($r['judul']) ?>&quot;?">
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
<?php endforeach; ?>

<section class="kartu" id="form-jadwal" aria-labelledby="h-form-jadwal">
  <h2 id="h-form-jadwal"><?= $edit ? 'Ubah item jadwal' : 'Tambah item jadwal' ?></h2>
  <form method="post" novalidate data-validasi>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
    <?= isian('select', 'jenis', 'Jenis', (string)$v['jenis'], $err['jenis'] ?? null, ['required' => true, 'data-aturan' => 'wajib', 'data-label' => 'Jenis'], '', JENIS_JADWAL) ?>
    <?= isian('text', 'waktu', 'Waktu', (string)$v['waktu'], $err['waktu'] ?? null, ['required' => true, 'maxlength' => 80, 'data-aturan' => 'teks', 'data-min' => 2, 'data-max' => 80, 'data-label' => 'Waktu'], 'Bebas, contoh: 19 Des, 14.00–17.00 WIB atau 10.00') ?>
    <?= isian('text', 'judul', 'Kegiatan', (string)$v['judul'], $err['judul'] ?? null, ['required' => true, 'maxlength' => 120, 'data-aturan' => 'teks', 'data-min' => 3, 'data-max' => 120, 'data-label' => 'Kegiatan']) ?>
    <?= isian('text', 'keterangan', 'Keterangan (opsional)', (string)($v['keterangan'] ?? ''), $err['keterangan'] ?? null, ['maxlength' => 300]) ?>
    <?= isian('text', 'urutan', 'Urutan (opsional)', (string)$v['urutan'], $err['urutan'] ?? null, ['inputmode' => 'numeric', 'maxlength' => 4], 'Angka kecil tampil lebih dulu. Kosongkan untuk ditaruh paling akhir.') ?>
    <button type="submit" class="tombol"><?= $edit ? 'Simpan perubahan' : 'Tambah' ?></button>
    <?php if ($edit): ?><a class="tombol tombol--sekunder" href="jadwal.php">Batal</a><?php endif; ?>
  </form>
</section>
<?php admin_bawah(); ?>
