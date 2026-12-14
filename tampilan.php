<?php
declare(strict_types=1);

/* Kerangka halaman (header, navigasi, footer) dan pembantu pembuat isian formulir.
   Dimuat otomatis oleh fungsi.php. */

/** Susun atribut HTML dari array. true = atribut tanpa nilai, false/null = dilewati. */
function atribut(array $a): string
{
    $out = '';
    foreach ($a as $k => $v) {
        if ($v === false || $v === null) {
            continue;
        }
        $out .= ' ' . $k . ($v === true ? '' : '="' . e((string)$v) . '"');
    }
    return $out;
}

/**
 * Satu isian formulir lengkap: label, kontrol, teks bantuan, dan tempat pesan error.
 * $label dan $bantu boleh berisi HTML (pemanggil bertanggung jawab meng-escape bagian dinamis).
 * @param string $jenis  text|tel|email|password|number|datetime-local|textarea|select
 * @param array  $pilihan untuk select: daftar nilai (atau nilai => label)
 */
function isian(string $jenis, string $nama, string $label, string $nilai, ?string $galat,
               array $attr = [], string $bantu = '', array $pilihan = [], string $kelas = ''): string
{
    $hitung = ($jenis === 'textarea' && isset($attr['maxlength']))
        ? ' <span class="hitung"><span data-hitung="' . e($nama) . '">' . mb_strlen($nilai) . '</span>/' . (int)$attr['maxlength'] . '</span>'
        : '';
    $ada_bantu = $bantu !== '' || $hitung !== '';

    $dasar = [
        'id'               => $nama,
        'name'             => $nama,
        'aria-describedby' => ($ada_bantu ? 'bantu-' . $nama . ' ' : '') . 'err-' . $nama,
        'aria-invalid'     => $galat ? 'true' : null,
    ];
    $a = atribut($dasar + $attr);

    $h = '<div class="isian' . ($kelas !== '' ? ' ' . e($kelas) : '') . '">';
    $h .= '<label for="' . e($nama) . '">' . $label . '</label>';

    if ($jenis === 'textarea') {
        $h .= '<textarea' . $a . '>' . e($nilai) . '</textarea>';
    } elseif ($jenis === 'select') {
        $h .= '<select' . $a . '><option value="">— Pilih —</option>';
        foreach ($pilihan as $k => $v) {
            $nilai_opsi = is_int($k) ? (string)$v : (string)$k;
            $h .= '<option value="' . e($nilai_opsi) . '"' . ($nilai === $nilai_opsi ? ' selected' : '') . '>' . e((string)$v) . '</option>';
        }
        $h .= '</select>';
    } else {
        $h .= '<input type="' . e($jenis) . '" value="' . e($nilai) . '"' . $a . '>';
    }

    if ($ada_bantu) {
        $h .= '<p class="bantu" id="bantu-' . e($nama) . '">' . $bantu . $hitung . '</p>';
    }
    $h .= '<p class="error" id="err-' . e($nama) . '">' . e($galat ?? '') . '</p></div>';
    return $h;
}

/** Isian unggah berkas. $attr: accept, data-maks-mb, data-tipe, required, dll. */
function isian_berkas(string $nama, string $label, ?string $galat, string $bantu, array $attr = []): string
{
    $a = atribut([
        'id'               => $nama,
        'name'             => $nama,
        'aria-describedby' => 'bantu-' . $nama . ' err-' . $nama,
        'aria-invalid'     => $galat ? 'true' : null,
        'data-aturan'      => 'berkas',
        'data-label'       => strip_tags($label),
    ] + $attr);
    return '<div class="isian"><label for="' . e($nama) . '">' . $label . '</label>'
         . '<input type="file"' . $a . '>'
         . '<p class="bantu" id="bantu-' . e($nama) . '">' . $bantu . '</p>'
         . '<p class="error" id="err-' . e($nama) . '">' . e($galat ?? '') . '</p></div>';
}

function kotak_cek(string $nama, string $label_html, bool $dicek, ?string $galat, array $attr = [], string $nilai = '1'): string
{
    $a = atribut([
        'id'               => $nama,
        'name'             => $nama,
        'value'            => $nilai,
        'checked'          => $dicek,
        'aria-describedby' => 'err-' . $nama,
        'aria-invalid'     => $galat ? 'true' : null,
        'data-aturan'      => 'cek',
    ] + $attr);
    return '<div class="isian isian--cek"><input type="checkbox"' . $a . '>'
         . '<label for="' . e($nama) . '">' . $label_html . '</label>'
         . '<p class="error" id="err-' . e($nama) . '">' . e($galat ?? '') . '</p></div>';
}

/** Awal halaman: <head>, header + navigasi, dan pembuka <main>. */
function tampil_atas(string $judul, array $opsi = []): void
{
    $b      = basis();
    $u      = pengguna_sekarang();
    $kelas  = (string)($opsi['kelas'] ?? '');
    $menu   = $opsi['menu'] ?? [];
    $menu_admin = $opsi['menu_admin'] ?? [];
    $aktif_admin = (string)($opsi['aktif_admin'] ?? '');
    $ikon   = $b . 'assets/img/logo-64.png';

    echo '<!DOCTYPE html>' . "\n" . '<html lang="id">' . "\n<head>\n";
    echo '<meta charset="utf-8">' . "\n";
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
    echo '<title>' . e($judul) . ' – ' . e(NAMA_ACARA) . '</title>' . "\n";
    echo '<meta name="description" content="' . e($opsi['deskripsi'] ?? ('Pendaftaran tenant UMKM ' . NAMA_ACARA . ', event pasar komunitas Pasar Pasaran bernuansa Bali.')) . '">' . "\n";
    echo '<meta name="theme-color" content="#B0532D">' . "\n";
    echo '<link rel="icon" type="image/png" href="' . e($ikon) . '">' . "\n";
    echo '<link rel="stylesheet" href="' . $b . 'assets/style.css">' . "\n";
    echo "<script>document.documentElement.classList.add('js')</script>\n";
    echo '<script src="' . $b . 'assets/script.js" defer></script>' . "\n";
    echo '</head>' . "\n" . '<body' . ($kelas !== '' ? ' class="' . e($kelas) . '"' : '') . ">\n";
    echo '<a class="lompat" href="#konten">Langsung ke konten</a>' . "\n";

    echo '<header class="kepala' . (!empty($opsi['kepala_hero']) ? ' kepala--hero' : '') . '">';
    echo '<div class="wadah kepala__isi">';
    echo '<a class="logo" href="' . $b . 'index.php"><img class="logo__gambar" src="' . $b . 'assets/img/logo.png" width="40" height="40" alt="Logo Pasar Pasaran"> <span class="logo__teks">' . e(NAMA_ACARA) . '</span></a>';
    echo '<button type="button" class="menu-tombol" aria-expanded="false" aria-controls="menu-panel" aria-label="Buka menu"><span class="menu-tombol__garis" aria-hidden="true"></span></button>';
    echo '<div class="menu-latar" data-tutup-menu hidden></div>';
    echo '<nav class="menu-panel" id="menu-panel" aria-label="Navigasi utama">';
    echo '<div class="menu-panel__kepala"><span>Menu</span><button type="button" class="menu-panel__tutup" data-tutup-menu aria-label="Tutup menu">&times;</button></div>';
    if ($menu_admin) {
        echo '<p class="menu-panel__judul menu-admin-judul">Menu admin</p><ul class="menu menu-admin">';
        foreach ($menu_admin as $kunci => [$teks, $href]) {
            echo '<li><a href="' . e($href) . '"' . ($kunci === $aktif_admin ? ' aria-current="page"' : '') . '>' . e($teks) . '</a></li>';
        }
        echo '</ul><p class="menu-panel__judul menu-admin-judul">Akun</p>';
    }
    echo '<ul class="menu">';
    foreach ($menu as [$teks, $href]) {
        echo '<li><a href="' . e($href) . '">' . e($teks) . '</a></li>';
    }
    if ($u === null) {
        echo '<li><a href="' . $b . 'masuk.php">Masuk</a></li>';
        echo '<li><a class="menu__cta" href="' . $b . 'registrasi.php">Daftar</a></li>';
    } else {
        echo '<li><a href="' . e(beranda_untuk($u)) . '">' . ($u['peran'] === 'admin' ? 'Dashboard admin' : 'Dashboard') . '</a></li>';
        echo '<li><a href="' . $b . 'akun.php">Akun</a></li>';
        echo '<li><form method="post" action="' . $b . 'keluar.php" class="form-keluar">' . csrf_field()
           . '<button type="submit" class="menu__tombol">Keluar</button></form></li>';
    }
    echo '</ul></nav></div></header>' . "\n";
    echo '<main id="konten" tabindex="-1">' . "\n";
}

/** Akhir halaman: tutup <main> dan footer berisi kontak penyelenggara. */
function tampil_bawah(): void
{
    $p = pengaturan();
    echo "\n</main>\n";
    echo '<footer class="kaki" id="kontak"><div class="wadah kaki__isi">';
    echo '<div class="kaki__merek"><img src="' . basis() . 'assets/img/logo.png" width="64" height="64" alt="Logo Pasar Pasaran" loading="lazy"><div><h2 class="kaki__judul">' . e(NAMA_ACARA) . '</h2><p>Event komunitas Pasar Pasaran bernuansa Bali. Tempat UMKM bertemu pengunjung.</p></div></div>';
    echo '<div><h2 class="kaki__judul">Kontak penyelenggara</h2><address>';
    if ($p['kontak_email'] !== '') {
        echo 'Email: <a href="mailto:' . e($p['kontak_email']) . '">' . e($p['kontak_email']) . '</a><br>';
    }
    if ($p['kontak_wa'] !== '') {
        $wa = normalisasi_wa($p['kontak_wa']);
        echo 'WhatsApp: <a href="https://wa.me/62' . e(substr($wa, 1)) . '" rel="noopener">' . e($p['kontak_wa']) . '</a><br>';
    }
    if ($p['kontak_instagram'] !== '') {
        $ig = ltrim($p['kontak_instagram'], '@');
        echo 'Instagram: <a href="https://www.instagram.com/pasarpasaran__?gwpx=d3plY245bjdybXZ0' . e(rawurlencode($ig)) . '" rel="noopener">@' . e($ig) . '</a><br>';
    }
    if ($p['kontak_alamat'] !== '') {
        echo e($p['kontak_alamat']);
    }
    echo '</address></div>';
    echo '<p class="kaki__hak">&copy; ' . date('Y') . ' ' . e($p['penyelenggara']) . '</p>';
    echo '</div></footer>' . "\n</body>\n</html>\n";
}

/** Awal halaman admin: header biasa + menu tab admin. */
function admin_atas(string $judul, string $aktif): void
{
    $tab = [
        'index'     => ['Dashboard', 'index.php'],
        'tenant'    => ['Tenant', 'tenant.php'],
        'event'     => ['Pengaturan event', 'event.php'],
        'jadwal'    => ['Jadwal', 'jadwal.php'],
        'galeri'    => ['Galeri', 'galeri.php'],
        'peraturan' => ['Peraturan', 'peraturan.php'],
    ];
    tampil_atas('Admin · ' . $judul, ['kelas' => 'halaman-admin', 'menu_admin' => $tab, 'aktif_admin' => $aktif]);
    echo '<div class="tab-admin"><nav class="wadah" aria-label="Menu admin"><ul>';
    foreach ($tab as $kunci => [$teks, $href]) {
        echo '<li><a href="' . $href . '"' . ($kunci === $aktif ? ' aria-current="page"' : '') . '>' . e($teks) . '</a></li>';
    }
    echo '</ul></nav></div><div class="wadah admin">';
}

function admin_bawah(): void
{
    echo '</div>';
    tampil_bawah();
}

/** Halaman galat sederhana (403, 404, 413, ...). */
function tampil_galat(int $kode, string $pesan): never
{
    http_response_code($kode);
    tampil_atas('Terjadi kendala');
    echo '<section class="wadah bagian bagian--sempit"><h1>Ups, ada kendala</h1><p>' . e($pesan) . '</p>'
       . '<p><a class="tombol tombol--kecil" href="' . basis() . 'index.php">Kembali ke beranda</a></p></section>';
    tampil_bawah();
    exit;
}