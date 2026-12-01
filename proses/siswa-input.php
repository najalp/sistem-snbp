<?php
require_once dirname(__DIR__) . '/fungsi.php';
require_once dirname(__DIR__) . '/koneksi.php';
require_login();
require_post();

$id = strtoupper(trim((string) ($_POST['id'] ?? '')));
$nama = trim((string) ($_POST['nama'] ?? ''));
$jk = (string) ($_POST['jeniskelamin'] ?? '');
$alamat = trim((string) ($_POST['alamat'] ?? ''));
if (!preg_match('/^[A-Z0-9]{5,12}$/', $id) || strlen($nama) < 3 || !in_array($jk, ['Pria', 'Wanita'], true) || strlen($alamat) < 3) {
    flash('error', 'Data siswa tidak valid.');
    go('../index.php?p=siswa-input');
}
$stmt = $db->prepare('INSERT INTO siswa (id, nama, jeniskelamin, alamat) VALUES (?, ?, ?, ?)');
$stmt->bind_param('ssss', $id, $nama, $jk, $alamat);
try {
    $stmt->execute();
    flash('success', 'Data siswa berhasil ditambahkan.');
} catch (mysqli_sql_exception $e) {
    flash('error', 'NIS/NISN sudah digunakan atau data tidak dapat disimpan.');
}
go('../index.php?p=siswa');
