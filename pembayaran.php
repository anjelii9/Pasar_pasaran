<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
mulai_sesi();
$u = wajib_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    arahkan('dashboard.php');
}
wajib_csrf();

$id = (int)($_POST['id'] ?? 0);
$t  = ambil_satu('SELECT * FROM tenant WHERE id = ? AND pengguna_id = ?', [$id, $u['id']]);

if ($t === null || $t['status'] !== 'disetujui') {
    flash('galat', 'Pembayaran hanya bisa dikirim untuk pendaftaran yang sudah disetujui.');
    arahkan('dashboard.php');
}
if ($t['status_bayar'] === 'lunas') {
    flash('ok', 'Pembayaran ini sudah lunas, tidak perlu diunggah lagi.');
    arahkan('dashboard.php');
}

$berkas = $_FILES['bukti'] ?? null;
if (!ada_unggahan($berkas)) {
    flash('galat', 'Pilih file bukti pembayaran dulu (JPG, PNG, WEBP, atau PDF).');
    arahkan('dashboard.php');
}
if ($g = periksa_unggahan($berkas, TIPE_DOKUMEN, 3)) {
    flash('galat', 'Bukti pembayaran: ' . $g);
    arahkan('dashboard.php');
}
$nama = simpan_unggahan($berkas, 'privat', TIPE_DOKUMEN, 'bukti');
if ($nama === null) {
    flash('galat', 'Bukti pembayaran gagal disimpan. Coba lagi.');
    arahkan('dashboard.php');
}

hapus_berkas('privat', $t['bukti_bayar']);
jalankan(
    "UPDATE tenant SET bukti_bayar = ?, status_bayar = 'menunggu_verifikasi', catatan_bayar = NULL,
            bayar_diunggah_pada = ?, bayar_diverifikasi_pada = NULL
     WHERE id = ? AND status_bayar <> 'lunas'",
    [$nama, sekarang(), $t['id']]
);
buat_notifikasi((int)$u['id'], 'Bukti pembayaran diterima', 'Bukti pembayaranmu sudah kami terima dan menunggu verifikasi panitia.', (int)$t['id']);
flash('ok', 'Bukti pembayaran terkirim. Panitia akan memverifikasinya.');
arahkan('dashboard.php');
