<?php
declare(strict_types=1);
require __DIR__ . '/../fungsi.php';
mulai_sesi();
wajib_admin();

$q        = teks_bersih($_GET['q'] ?? '');
$kategori = (string)($_GET['kategori'] ?? '');
$status   = (string)($_GET['status'] ?? '');
$bayar    = (string)($_GET['bayar'] ?? '');
if (!in_array($kategori, KATEGORI, true)) { $kategori = ''; }
if (!isset(LABEL_STATUS[$status]))        { $status = ''; }
if (!isset(LABEL_BAYAR[$bayar]))          { $bayar = ''; }

$where = [];
$par   = [];
if ($q !== '') {
    $like    = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($q, 0, 80)) . '%';
    $where[] = "(nama_brand LIKE ? ESCAPE '!' OR nama_pemilik LIKE ? ESCAPE '!' OR nomor_stand LIKE ? ESCAPE '!')";
    array_push($par, $like, $like, $like);
}
if ($kategori !== '') { $where[] = 'kategori = ?';     $par[] = $kategori; }
if ($status !== '')   { $where[] = 'status = ?';       $par[] = $status; }
if ($bayar !== '')    { $where[] = 'status_bayar = ?'; $par[] = $bayar; }
$sql_where = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// Ekspor CSV dari hasil saringan yang sama.
if (isset($_GET['csv'])) {
    $baris = ambil_semua('SELECT * FROM tenant' . $sql_where . ' ORDER BY id', $par);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="tenant-pasar-pasaran.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['ID', 'Brand', 'Pemilik', 'Email', 'WhatsApp', 'Kategori', 'Produk', 'Penjaga', 'Status', 'Nomor stand', 'Biaya', 'Pembayaran', 'Dikirim'], ',', '"', '\\');
    $aman = static fn(string $s): string => preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;   // cegah formula injection di Excel
    foreach ($baris as $r) {
        fputcsv($o, [$r['id'], $aman($r['nama_brand']), $aman($r['nama_pemilik']), $r['email'], $r['whatsapp'], $r['kategori'],
            $aman($r['produk']), $r['jumlah_penjaga'], LABEL_STATUS[$r['status']], $r['nomor_stand'], $r['biaya'],
            LABEL_BAYAR[$r['status_bayar']], $r['dibuat_pada']], ',', '"', '\\');
    }
    exit;
}

$per_hal = 15;
$total   = hitung('SELECT COUNT(*) FROM tenant' . $sql_where, $par);
$hal_maks = max(1, (int)ceil($total / $per_hal));
$hal     = min($hal_maks, max(1, (int)($_GET['hal'] ?? 1)));
$offset  = ($hal - 1) * $per_hal;
$baris   = ambil_semua('SELECT * FROM tenant' . $sql_where . ' ORDER BY id DESC LIMIT ' . $per_hal . ' OFFSET ' . $offset, $par);

$saring = array_filter(['q' => $q, 'kategori' => $kategori, 'status' => $status, 'bayar' => $bayar], static fn($v) => $v !== '');
$tautan = static fn(array $tambah): string => 'tenant.php?' . http_build_query($tambah + $saring);

admin_atas('Tenant', 'tenant');
?>
<h1>Data tenant</h1>
<?php tampil_flash(); ?>

<form method="get" class="saring" role="search" aria-label="Cari dan saring tenant">
  <div class="isian"><label for="q">Cari nama usaha / pemilik / stand</label>
    <input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="mis. Kopi Bali"></div>
  <div class="isian"><label for="kategori">Kategori</label>
    <select id="kategori" name="kategori"><option value="">Semua</option>
      <?php foreach (KATEGORI as $kat): ?><option value="<?= e($kat) ?>"<?= $kat === $kategori ? ' selected' : '' ?>><?= e($kat) ?></option><?php endforeach; ?>
    </select></div>
  <div class="isian"><label for="status">Status</label>
    <select id="status" name="status"><option value="">Semua</option>
      <?php foreach (LABEL_STATUS as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $status ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="isian"><label for="bayar">Pembayaran</label>
    <select id="bayar" name="bayar"><option value="">Semua</option>
      <?php foreach (LABEL_BAYAR as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $bayar ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="saring__aksi">
    <button type="submit" class="tombol tombol--kecil">Terapkan</button>
    <a class="tombol tombol--sekunder tombol--kecil" href="tenant.php">Reset</a>
  </div>
</form>

<div class="aksi-baris">
  <p><strong><?= $total ?></strong> tenant ditemukan.</p>
  <a class="tombol tombol--sekunder tombol--kecil" href="<?= e($tautan(['csv' => 1])) ?>">Unduh CSV</a>
  <a class="tombol tombol--kecil" href="tenant_detail.php?baru=1">+ Tambah manual</a>
</div>

<?php if (!$baris): ?>
  <p class="kosong">Tidak ada tenant yang cocok dengan pencarian.</p>
<?php else: ?>
  <div class="tabel-bungkus" tabindex="0" role="region" aria-label="Daftar tenant (geser untuk melihat semua kolom)">
    <table>
      <caption class="sr-only">Daftar pendaftar tenant</caption>
      <thead><tr><th scope="col">Brand</th><th scope="col">Pemilik</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Stand</th><th scope="col">Pembayaran</th><th scope="col">Dikirim</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
      <tbody>
      <?php foreach ($baris as $r): ?>
        <tr>
          <th scope="row"><?= e($r['nama_brand']) ?></th>
          <td><?= e($r['nama_pemilik']) ?></td>
          <td><?= e($r['kategori']) ?></td>
          <td><?= lencana($r['status']) ?></td>
          <td><?= $r['nomor_stand'] ? e((string)$r['nomor_stand']) : '–' ?></td>
          <td><?= $r['status'] === 'disetujui' ? lencana($r['status_bayar'], 'bayar') : '–' ?></td>
          <td><?= e(waktu_singkat($r['dibuat_pada'])) ?></td>
          <td><a class="tombol tombol--kecil tombol--sekunder" href="tenant_detail.php?id=<?= (int)$r['id'] ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($hal_maks > 1): ?>
    <nav class="paginasi" aria-label="Halaman daftar tenant">
      <?php if ($hal > 1): ?><a href="<?= e($tautan(['hal' => $hal - 1])) ?>" rel="prev">← Sebelumnya</a><?php endif; ?>
      <span>Halaman <?= $hal ?> dari <?= $hal_maks ?></span>
      <?php if ($hal < $hal_maks): ?><a href="<?= e($tautan(['hal' => $hal + 1])) ?>" rel="next">Berikutnya →</a><?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php admin_bawah(); ?>