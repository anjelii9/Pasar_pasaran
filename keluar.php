<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
mulai_sesi();

// Logout harus lewat POST + token CSRF, supaya tidak bisa dipicu dari situs lain.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid($_POST['csrf'] ?? null)) {
    keluarkan_pengguna();
}
arahkan('index.php');
