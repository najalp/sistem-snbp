<?php
require_once dirname(__DIR__) . '/fungsi.php';
require_once dirname(__DIR__) . '/koneksi.php';
require_login();
require_post();

$idSiswa = trim((string) ($_POST['id_siswa'] ?? ''));
$semester = filter_input(INPUT_POST, 'semester', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
$mataPelajaran = trim((string) ($_POST['mata_pelajaran'] ?? ''));
$nilai = filter_input(INPUT_POST, 'nilai_angka', FILTER_VALIDATE_FLOAT);
if ($idSiswa === '' || $semester === false || strlen($mataPelajaran) < 2 ||
    $nilai === false || $nilai < 0 || $nilai > 100) {
    flash('error', 'Data nilai tidak valid.');
    go('../index.php?p=nilai-input');
}
$stmt = $db->prepare(
    'INSERT INTO nilai (id_siswa, semester, mata_pelajaran, nilai_angka) VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE nilai_angka = VALUES(nilai_angka)'
);
$stmt->bind_param('sisd', $idSiswa, $semester, $mataPelajaran, $nilai);
try {
    $stmt->execute();
    flash('success', 'Nilai berhasil disimpan. Jalankan "Hitung Ulang Ranking" pada halaman laporan untuk memperbarui hasil.');
} catch (mysqli_sql_exception $e) {
    flash('error', 'Nilai tidak dapat disimpan.');
}
go('../index.php?p=nilai');
