<?php
require_once dirname(__DIR__) . '/fungsi.php';
require_once dirname(__DIR__) . '/koneksi.php';
require_login();
require_post();

$id = trim((string) ($_POST['id'] ?? ''));
if ($id === '') {
    flash('error', 'Siswa tidak valid.');
    go('../index.php?p=siswa');
}
$stmt = $db->prepare('DELETE FROM siswa WHERE id = ?');
$stmt->bind_param('s', $id);
$stmt->execute();
flash('success', 'Data siswa berhasil dihapus.');
go('../index.php?p=siswa');
