<?php
require_once dirname(__DIR__) . '/fungsi.php';
require_once dirname(__DIR__) . '/koneksi.php';
require_login();
require_post();

$idLama = trim((string) ($_POST['id_lama'] ?? ''));
$id = strtoupper(trim((string) ($_POST['id'] ?? '')));
$nama = trim((string) ($_POST['nama'] ?? ''));
$jk = (string) ($_POST['jeniskelamin'] ?? '');
$alamat = trim((string) ($_POST['alamat'] ?? ''));
if ($idLama === '' || !preg_match('/^[A-Z0-9]{5,12}$/', $id) || strlen($nama) < 3 ||
    !in_array($jk, ['Pria', 'Wanita'], true) || strlen($alamat) < 3) {
    flash('error', 'Data siswa tidak valid.');
    go('../index.php?p=siswa');
}

$db->begin_transaction();
try {
    if ($id !== $idLama) {
        $db->query('SET FOREIGN_KEY_CHECKS=0');
        $stmt = $db->prepare('UPDATE nilai SET id_siswa = ? WHERE id_siswa = ?');
        $stmt->bind_param('ss', $id, $idLama);
        $stmt->execute();
        $stmt = $db->prepare('UPDATE snbp_score SET id_siswa = ? WHERE id_siswa = ?');
        $stmt->bind_param('ss', $id, $idLama);
        $stmt->execute();
    }
    $stmt = $db->prepare('UPDATE siswa SET id = ?, nama = ?, jeniskelamin = ?, alamat = ? WHERE id = ?');
    $stmt->bind_param('sssss', $id, $nama, $jk, $alamat, $idLama);
    $stmt->execute();
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    $db->commit();
    flash('success', 'Data siswa berhasil diperbarui.');
} catch (mysqli_sql_exception $e) {
    $db->rollBack();
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    flash('error', 'NIS/NISN sudah digunakan atau data tidak dapat disimpan.');
}
go('../index.php?p=siswa');
