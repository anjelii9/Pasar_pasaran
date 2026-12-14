<?php
declare(strict_types=1);

require_once __DIR__ . '/fungsi.php';

/* Email otomatis keputusan admin: template HTML bertema Pasar Pasaran + versi teks biasa,
   dikirim lewat SMTP (tanpa library tambahan). */

/** Bungkus isi email dalam kerangka bertema (tabel + gaya inline, supaya aman di Gmail/Outlook). */
function email_bungkus(string $isi, string $preheader): string
{
    $penyelenggara = e(atur('penyelenggara'));
    $kontak = [];
    if (atur('kontak_email') !== '') {
        $kontak[] = 'Email: ' . e(atur('kontak_email'));
    }
    if (atur('kontak_wa') !== '') {
        $kontak[] = 'WhatsApp: ' . e(atur('kontak_wa'));
    }

    return '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e(NAMA_ACARA) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#EADBC3;">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;">' . e($preheader) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EADBC3;"><tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#FBF5EA;border-radius:14px;overflow:hidden;font-family:Helvetica,Arial,sans-serif;color:#3B261A;">'
        // header
        . '<tr><td align="center" style="background:#B0532D;padding:30px 24px;">'
        . '<div style="font:700 12px Helvetica,Arial,sans-serif;letter-spacing:4px;color:#F6D9B8;">&#10022; &#10022; &#10022;</div>'
        . '<div style="font:700 28px Georgia,\'Times New Roman\',serif;letter-spacing:3px;color:#FFFFFF;margin-top:8px;">' . e(NAMA_ACARA) . '</div>'
        . '<div style="font:14px Helvetica,Arial,sans-serif;color:#F6D9B8;margin-top:4px;">Event komunitas Pasar Pasaran</div>'
        . '</td></tr>'
        // isi
        . $isi
        // footer
        . '<tr><td style="padding:24px 32px 30px 32px;border-top:1px solid #EADBC3;font:13px/1.6 Helvetica,Arial,sans-serif;color:#7A5C48;">'
        . ($kontak ? 'Ada pertanyaan? Hubungi panitia.<br>' . implode('<br>', $kontak) . '<br><br>' : '')
        . $penyelenggara . '<br>Email ini dikirim otomatis karena kamu mendaftar sebagai tenant ' . e(NAMA_ACARA) . '.'
        . '</td></tr></table></td></tr></table></body></html>';
}

function email_bagian(string $judul, string $isi): string
{
    return '<tr><td style="padding:22px 32px 0 32px;">'
         . '<h2 style="margin:0 0 10px 0;padding-bottom:6px;border-bottom:1px solid #EADBC3;font:700 17px Georgia,\'Times New Roman\',serif;color:#5A3A27;">' . e($judul) . '</h2>'
         . '<div style="font:15px/1.65 Helvetica,Arial,sans-serif;color:#3B261A;">' . $isi . '</div></td></tr>';
}

function email_baris_data(array $baris): string
{
    $h = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
    foreach ($baris as $label => $nilai) {
        $h .= '<tr><td style="padding:4px 12px 4px 0;width:38%;vertical-align:top;color:#7A5C48;font:14px Helvetica,Arial,sans-serif;">' . e($label) . '</td>'
            . '<td style="padding:4px 0;vertical-align:top;font:600 14px Helvetica,Arial,sans-serif;">' . $nilai . '</td></tr>';
    }
    return $h . '</table>';
}

/**
 * Susun email hasil seleksi dari baris tenant (status 'disetujui' atau 'ditolak').
 * @return array{0: string, 1: string, 2: string} [subjek, html, teks]
 */
function susun_email(array $t): array
{
    $p        = pengaturan();
    $w        = waktu_event();
    $nama     = (string)$t['nama_pemilik'];
    $brand    = (string)$t['nama_brand'];
    $alasan   = (string)$t['alasan'];
    $acara    = NAMA_ACARA;
    $link     = URL_SITUS !== '' ? rtrim(URL_SITUS, '/') . '/dashboard.php' : '';
    $tombol   = $link !== ''
        ? '<tr><td align="center" style="padding:26px 32px 0 32px;"><a href="' . e($link) . '" style="display:inline-block;background:#B0532D;color:#FFFFFF;text-decoration:none;font:700 15px Helvetica,Arial,sans-serif;padding:13px 28px;border-radius:999px;">Buka dashboard tenant</a></td></tr>'
        : '';
    $tempat   = $p['event_lokasi'] . ($p['event_alamat'] !== '' ? ', ' . $p['event_alamat'] : '');

    if ($t['status'] === 'disetujui') {
        $subjek = "[DISETUJUI] Selamat! Booth {$brand} di {$acara}";
        $biaya  = rupiah($t['biaya']);
        $info   = trim($p['info_pembayaran']);
        $persiapan = jadwal_persiapan();
        $ketentuan = ketentuan_tenant();

        // ----- HTML -----
        $isi  = '<tr><td style="padding:30px 32px 0 32px;font:15px/1.65 Helvetica,Arial,sans-serif;">'
              . '<h1 style="margin:0 0 12px 0;font:700 24px Georgia,\'Times New Roman\',serif;color:#B0532D;">Selamat, pendaftaran disetujui!</h1>'
              . '<p style="margin:0 0 10px 0;">Halo <strong>' . e($nama) . '</strong>,</p>'
              . '<p style="margin:0;">Kami senang menyambut <strong>' . e($brand) . '</strong> sebagai tenant resmi ' . e($acara) . '. Berikut ringkasan untuk kamu.</p></td></tr>';

        $isi .= '<tr><td style="padding:22px 32px 0 32px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFFFFF;border:1px solid #EADBC3;border-radius:12px;"><tr><td align="center" style="padding:20px;">'
              . '<div style="font:700 12px Helvetica,Arial,sans-serif;letter-spacing:2px;color:#7A5C48;">NOMOR STAND KAMU</div>'
              . '<div style="font:700 44px Georgia,\'Times New Roman\',serif;color:#B0532D;line-height:1.2;">' . e((string)$t['nomor_stand']) . '</div>'
              . '</td></tr></table></td></tr>';

        $isi .= email_bagian('Rincian tenant', email_baris_data([
            'Nama tenant'  => e($brand),
            'Kategori'     => e((string)$t['kategori']),
            'Nomor stand'  => e((string)$t['nomor_stand']),
            'Biaya booth'  => e($biaya),
        ]));

        if ($alasan !== '') {
            $isi .= email_bagian('Catatan dari panitia', '<p style="margin:0;">' . teks_html($alasan) . '</p>');
        }

        $bayar  = '<p style="margin:0 0 8px 0;">Biaya sewa booth: <strong>' . e($biaya) . '</strong>.</p>';
        $bayar .= $info !== ''
            ? '<div style="background:#FFFFFF;border:1px solid #EADBC3;border-radius:10px;padding:12px 14px;margin:0 0 8px 0;">' . teks_html($info) . '</div>'
            : '<p style="margin:0 0 8px 0;">Panitia akan mengabarkan rekening atau metode pembayaran lewat dashboard dan WhatsApp.</p>';
        $bayar .= '<p style="margin:0;">Setelah transfer, unggah bukti pembayaran di dashboard tenant. Panitia akan memverifikasinya dan status berubah menjadi <strong>Lunas</strong>.</p>';
        $isi .= email_bagian('Informasi pembayaran', $bayar);

        $isi .= email_bagian('Tanggal dan waktu event', email_baris_data([
            'Tanggal' => e($w['tanggal']),
            'Waktu'   => e($w['jam']),
            'Lokasi'  => e($tempat),
        ]));

        if ($persiapan) {
            $li = '';
            foreach ($persiapan as $j) {
                $li .= '<tr><td style="padding:5px 12px 5px 0;vertical-align:top;white-space:nowrap;font:600 14px Helvetica,Arial,sans-serif;color:#B0532D;">' . e($j['waktu']) . '</td>'
                     . '<td style="padding:5px 0;vertical-align:top;font:14px/1.5 Helvetica,Arial,sans-serif;"><strong>' . e($j['judul']) . '</strong>'
                     . ($j['keterangan'] ? '<br><span style="color:#7A5C48;">' . e($j['keterangan']) . '</span>' : '') . '</td></tr>';
            }
            $isi .= email_bagian('Jadwal persiapan', '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $li . '</table>');
        }

        if ($ketentuan) {
            $li = '';
            foreach ($ketentuan as $i => $k) {
                $li .= '<p style="margin:0 0 8px 0;"><strong>' . ($i + 1) . '. ' . e($k['judul']) . '</strong><br>' . teks_html($k['isi']) . '</p>';
            }
            $isi .= email_bagian('Ketentuan tenant', $li);
        }

        $isi .= $tombol . '<tr><td style="padding:22px 32px 0 32px;font:15px/1.65 Helvetica,Arial,sans-serif;">Sampai jumpa di ' . e($acara) . '!</td></tr>';
        $html = email_bungkus($isi, "Booth {$brand} disetujui. Nomor stand kamu: " . $t['nomor_stand']);

        // ----- Teks biasa -----
        $teks  = "Selamat, pendaftaran disetujui!\n\nHalo {$nama},\n\n"
               . "Kami senang menyambut {$brand} sebagai tenant resmi {$acara}.\n\n"
               . "NOMOR STAND KAMU: " . $t['nomor_stand'] . "\n"
               . "Nama tenant : {$brand}\nKategori    : " . $t['kategori'] . "\nBiaya booth : {$biaya}\n\n";
        if ($alasan !== '') {
            $teks .= "CATATAN DARI PANITIA\n{$alasan}\n\n";
        }
        $teks .= "INFORMASI PEMBAYARAN\nBiaya sewa booth: {$biaya}\n"
               . ($info !== '' ? $info . "\n" : "Panitia akan mengabarkan rekening atau metode pembayaran lewat dashboard dan WhatsApp.\n")
               . "Setelah transfer, unggah bukti pembayaran di dashboard tenant.\n\n"
               . "TANGGAL DAN WAKTU EVENT\nTanggal: " . $w['tanggal'] . "\nWaktu  : " . $w['jam'] . "\nLokasi : {$tempat}\n\n";
        if ($persiapan) {
            $teks .= "JADWAL PERSIAPAN\n";
            foreach ($persiapan as $j) {
                $teks .= '- ' . $j['waktu'] . ' | ' . $j['judul'] . ($j['keterangan'] ? ' (' . $j['keterangan'] . ')' : '') . "\n";
            }
            $teks .= "\n";
        }
        if ($ketentuan) {
            $teks .= "KETENTUAN TENANT\n";
            foreach ($ketentuan as $i => $k) {
                $teks .= ($i + 1) . '. ' . $k['judul'] . ': ' . str_replace("\n", ' ', $k['isi']) . "\n";
            }
            $teks .= "\n";
        }
        if ($link !== '') {
            $teks .= "Dashboard tenant: {$link}\n\n";
        }
        $teks .= "Sampai jumpa di {$acara}!\n" . $p['penyelenggara'] . "\n";
    } else {
        $subjek = "[Belum disetujui] Pendaftaran booth {$brand} di {$acara}";
        $buka_lagi = pendaftaran_terbuka()
            ? 'Kamu masih bisa memperbaiki data lalu mendaftar kembali lewat dashboard selama pendaftaran masih dibuka.'
            : 'Kami berharap bisa bekerja sama di kesempatan berikutnya.';

        $isi  = '<tr><td style="padding:30px 32px 0 32px;font:15px/1.65 Helvetica,Arial,sans-serif;">'
              . '<h1 style="margin:0 0 12px 0;font:700 24px Georgia,\'Times New Roman\',serif;color:#5A3A27;">Terima kasih sudah mendaftar</h1>'
              . '<p style="margin:0 0 10px 0;">Halo <strong>' . e($nama) . '</strong>,</p>'
              . '<p style="margin:0;">Terima kasih sudah mendaftarkan <strong>' . e($brand) . '</strong> di ' . e($acara) . '. '
              . 'Setelah kami tinjau, pendaftaran ini <strong>belum dapat kami setujui</strong>.</p></td></tr>';
        $isi .= email_bagian('Alasan dari panitia', '<p style="margin:0;">' . teks_html($alasan) . '</p>');
        $isi .= email_bagian('Selanjutnya', '<p style="margin:0;">' . e($buka_lagi) . ' Kalau ada yang ingin ditanyakan, hubungi panitia lewat kontak di bawah.</p>');
        $isi .= $tombol . '<tr><td style="padding:22px 32px 0 32px;font:15px/1.65 Helvetica,Arial,sans-serif;">Salam hangat,<br>' . e($p['penyelenggara']) . '</td></tr>';
        $html = email_bungkus($isi, "Pendaftaran booth {$brand} belum dapat disetujui.");

        $teks  = "Terima kasih sudah mendaftar\n\nHalo {$nama},\n\n"
               . "Terima kasih sudah mendaftarkan {$brand} di {$acara}. Setelah kami tinjau, pendaftaran ini belum dapat kami setujui.\n\n"
               . "ALASAN DARI PANITIA\n{$alasan}\n\n{$buka_lagi}\n"
               . ($link !== '' ? "Dashboard tenant: {$link}\n" : '')
               . "\nSalam hangat,\n" . $p['penyelenggara'] . "\n";
    }

    return [$subjek, $html, $teks];
}

/**
 * Kirim email lewat SMTP (tanpa library tambahan; TLS/SSL butuh ekstensi openssl).
 * Melempar RuntimeException kalau gagal.
 */
function smtp_kirim(string $ke, string $subjek, string $html, string $teks): void
{
    if (!filter_var($ke, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Alamat email tujuan tidak valid.');
    }
    $dari = SMTP_DARI_EMAIL !== '' ? SMTP_DARI_EMAIL : SMTP_USER;
    if (!filter_var($dari, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('SMTP_DARI_EMAIL (atau SMTP_USER) di config.php belum berisi alamat email yang benar.');
    }

    $enkripsi = SMTP_ENKRIPSI;
    $alamat   = ($enkripsi === 'ssl' ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . SMTP_PORT;
    $konteks  = stream_context_create(['ssl' => [
        'verify_peer'      => SMTP_VERIFIKASI_SSL,
        'verify_peer_name' => SMTP_VERIFIKASI_SSL,
    ]]);

    $fp = @stream_socket_client($alamat, $no, $teks_galat, 12, STREAM_CLIENT_CONNECT, $konteks);
    if (!$fp) {
        throw new RuntimeException("Tidak bisa terhubung ke server email ({$alamat}): {$teks_galat}");
    }
    stream_set_timeout($fp, 12);

    // Baca satu balasan server (bisa beberapa baris: "250-..." sampai "250 ...").
    $baca = static function () use ($fp): string {
        $hasil = '';
        while (($baris = fgets($fp, 1024)) !== false) {
            $hasil .= $baris;
            if (strlen($baris) < 4 || $baris[3] === ' ') {
                break;
            }
        }
        return $hasil;
    };
    // Kirim perintah (kalau tidak kosong), lalu pastikan kode balasan sesuai harapan.
    $perintah = static function (string $cmd, array $kode) use ($fp, $baca): void {
        if ($cmd !== '') {
            fwrite($fp, $cmd . "\r\n");
        }
        $balasan = $baca();
        if (!in_array(substr($balasan, 0, 3), $kode, true)) {
            $balasan = trim($balasan);
            throw new RuntimeException('Server email menolak: ' . ($balasan !== '' ? $balasan : 'tidak ada balasan (timeout)'));
        }
    };

    $domain   = explode('@', $dari)[1] ?? 'localhost';
    $batas    = 'peken_' . bin2hex(random_bytes(8));
    $lipat    = static fn(string $s): string => chunk_split(base64_encode(str_replace("\n", "\r\n", str_replace("\r\n", "\n", $s))), 76, "\r\n");
    $header   = [
        'Date: ' . date('r'),
        'From: ' . mb_encode_mimeheader(SMTP_DARI_NAMA, 'UTF-8', 'B', "\r\n") . ' <' . $dari . '>',
        'To: <' . $ke . '>',
        'Subject: ' . mb_encode_mimeheader($subjek, 'UTF-8', 'B', "\r\n"),
        'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $batas . '"',
    ];
    // Semua isi di-base64 supaya aman untuk huruf non-ASCII dan baris yang diawali titik.
    $pesan = implode("\r\n", $header) . "\r\n\r\n"
           . '--' . $batas . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $lipat($teks)
           . '--' . $batas . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $lipat($html)
           . '--' . $batas . "--\r\n";

    try {
        $perintah('', ['220']);
        $perintah('EHLO localhost', ['250']);
        if ($enkripsi === 'tls') {
            $perintah('STARTTLS', ['220']);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Gagal mengaktifkan TLS ke server email (cek ekstensi openssl atau SMTP_VERIFIKASI_SSL).');
            }
            $perintah('EHLO localhost', ['250']);
        }
        if (SMTP_USER !== '') {
            $perintah('AUTH LOGIN', ['334']);
            $perintah(base64_encode(SMTP_USER), ['334']);
            $perintah(base64_encode(SMTP_PASS), ['235']);
        }
        $perintah('MAIL FROM:<' . $dari . '>', ['250']);
        $perintah('RCPT TO:<' . $ke . '>', ['250', '251']);
        $perintah('DATA', ['354']);
        fwrite($fp, $pesan . ".\r\n");   // $pesan sudah berakhir dengan CRLF
        $perintah('', ['250']);
        try {
            $perintah('QUIT', ['221']);
        } catch (RuntimeException) {
            // abaikan: pesan sudah diterima server
        }
    } finally {
        fclose($fp);
    }
}

/**
 * Susun email sesuai keputusan, coba kirim, lalu catat hasilnya di tabel pesan_email.
 * Dipanggil sekali per keputusan (dan lagi hanya kalau admin menekan "Kirim ulang").
 * @return array{status: string, galat: ?string} status: terkirim | gagal | tersimpan
 */
function kirim_email_keputusan(array $t): array
{
    [$subjek, $html, $teks] = susun_email($t);

    $status = 'tersimpan';
    $galat  = null;
    if (SMTP_HOST === '') {
        $galat = 'SMTP belum diatur di config.php, jadi email hanya disimpan (belum terkirim).';
    } else {
        try {
            smtp_kirim((string)$t['email'], $subjek, $html, $teks);
            $status = 'terkirim';
        } catch (Throwable $ex) {
            $status = 'gagal';
            $galat  = mb_substr($ex->getMessage(), 0, 250);
            error_log('[peken] Email gagal ke tenant #' . $t['id'] . ': ' . $ex->getMessage());
        }
    }

    jalankan(
        'INSERT INTO pesan_email (tenant_id, ke_email, subjek, isi_html, status, galat, dibuat_pada) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$t['id'], $t['email'], mb_substr($subjek, 0, 200), $html, $status, $galat, sekarang()]
    );

    return ['status' => $status, 'galat' => $galat];
}