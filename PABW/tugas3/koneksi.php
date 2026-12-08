<?php

$server = 'localhost';
$user = 'root';
$password = '';
$namaDatabase = 'pendaftaran_siswa';

mysqli_report(MYSQLI_REPORT_OFF);
$db = mysqli_connect($server, $user, $password, $namaDatabase);

if (!$db) {
    die('Gagal terhubung dengan database: ' . mysqli_connect_error());
}

mysqli_set_charset($db, 'utf8mb4');
