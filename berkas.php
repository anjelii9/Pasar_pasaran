<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
mulai_sesi();
$u = wajib_masuk();

// Berkas tenant (foto, dokumen, bukti bayar) bersifat pribadi: hanya admin dan pemilik pendaftaran yang boleh melihat.
$id    = (int)($_GET['id'] ?? 0);
$jenis = (string)($_GET['j'] ?? '');
$kolom = ['foto' => 'foto_produk', 'dokumen' => 'dokumen', 'bukti' => 'bukti_bayar'][$jenis] ?? null;
if ($kolom === null) {
    tampil_galat(404, 'Berkas tidak ditemukan.');
}

$t = ambil_satu('SELECT pengguna_id, ' . $kolom . ' AS berkas FROM tenant WHERE id = ?', [$id]);
if ($t === null || $t['berkas'] === null || !preg_match(REGEX_BERKAS, (string)$t['berkas'])) {
    tampil_galat(404, 'Berkas tidak ditemukan.');
}
if ($u['peran'] !== 'admin' && (int)$t['pengguna_id'] !== (int)$u['id']) {
    tampil_galat(403, 'Kamu tidak punya akses ke berkas ini.');
}

$jalur = UPLOAD_DIR . '/privat/' . $t['berkas'];
if (!is_file($jalur)) {
    tampil_galat(404, 'Berkas tidak ditemukan di server.');
}

$tipe = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
$ext  = strtolower(pathinfo((string)$t['berkas'], PATHINFO_EXTENSION));

header('Content-Type: ' . ($tipe[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($jalur));
header('Content-Disposition: inline; filename="' . $t['berkas'] . '"');
header('X-Content-Type-Options: nosniff');
if ($ext !== 'pdf') {   // sandbox akan memblokir penampil PDF bawaan browser, jadi hanya untuk gambar
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
}
header('Cache-Control: private, no-store');
readfile($jalur);
