<?php

require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['daftar'])) {
    http_response_code(403);
    die('Akses dilarang...');
}

$requiredFields = ['nama', 'alamat', 'jenis_kelamin', 'agama', 'sekolah_asal'];

foreach ($requiredFields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        header('Location: form-daftar.php?status=gagal');
        exit;
    }
}

$nama = trim($_POST['nama']);
$alamat = trim($_POST['alamat']);
$jenisKelamin = trim($_POST['jenis_kelamin']);
$agama = trim($_POST['agama']);
$sekolahAsal = trim($_POST['sekolah_asal']);

$sql = 'INSERT INTO calon_siswa
        (nama, alamat, jenis_kelamin, agama, sekolah_asal)
        VALUES (?, ?, ?, ?, ?)';

$statement = mysqli_prepare($db, $sql);

if (!$statement) {
    header('Location: form-daftar.php?status=gagal');
    exit;
}

mysqli_stmt_bind_param(
    $statement,
    'sssss',
    $nama,
    $alamat,
    $jenisKelamin,
    $agama,
    $sekolahAsal
);

if (mysqli_stmt_execute($statement)) {
    $status = 'sukses';
} else {
    $status = 'gagal';
}

mysqli_stmt_close($statement);

header('Location: form-daftar.php?status=' . $status);
