<?php
/**
 * Isi export laporan SNBP (CSV / Excel).
 *
 * Berkas ini dipanggil oleh index.php (p=export) atau export.php.
 * Diasumsikan $db sudah tersedia dan pengguna sudah login.
 */
if (!isset($db)) {
    http_response_code(500);
    exit('Koneksi database tidak tersedia.');
}

/** Cegah formula injection saat sel CSV dibuka di Excel. */
function sel_aman($nilai): string
{
    $teks = (string) $nilai;
    return preg_match('/^[=+\-@\t\r]/', $teks) === 1 ? "'" . $teks : $teks;
}


$format = strtolower((string) ($_GET['format'] ?? 'csv'));
if (!in_array($format, ['csv', 'xls', 'excel'], true)) {
    http_response_code(400);
    exit('Format export tidak didukung. Gunakan csv atau xls.');
}
if ($format === 'excel') {
    $format = 'xls';
}

$status = (string) ($_GET['status'] ?? '');
if (!in_array($status, ['', 'Lulus', 'Tidak Lulus'], true)) {
    $status = '';
}
$cari = trim((string) ($_GET['cari'] ?? ''));
$batas = filter_input(INPUT_GET, 'batas', FILTER_VALIDATE_FLOAT);
$batas = ($batas === false || $batas === null || $batas < 0 || $batas > 100) ? 75.0 : (float) $batas;

$sql = "SELECT * FROM (
            SELECT s.id, s.nama, s.jeniskelamin, sc.total_nilai, sc.predikat,
                   ROW_NUMBER() OVER (ORDER BY sc.total_nilai DESC, s.nama ASC, s.id ASC) AS ranking
            FROM snbp_score sc
            JOIN siswa s ON s.id = sc.id_siswa
        ) AS t WHERE 1=1";
$types = '';
$params = [];
if ($status !== '') {
    $sql .= ' AND t.predikat = ?';
    $types .= 's';
    $params[] = $status;
}
if ($cari !== '') {
    $sql .= ' AND (t.nama LIKE ? OR t.id LIKE ?)';
    $types .= 'ss';
    $params[] = '%' . $cari . '%';
    $params[] = '%' . $cari . '%';
}
$sql .= ' ORDER BY t.ranking ASC';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$namaFile = 'laporan-snbp-' . date('Ymd-His');
$judul = 'Laporan Pemeringkatan Siswa Eligible SNBP';
$subjudul = 'Batas kelulusan: ' . number_format($batas, 2, ',', '.')
    . ($status !== '' ? ' | Status: ' . $status : '')
    . ($cari !== '' ? ' | Pencarian: ' . $cari : '');

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $namaFile . '.csv"');
    header('Cache-Control: no-store');

    $out = fopen('php://output', 'w');
    // BOM agar Excel membaca UTF-8 dengan benar.
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [$judul], ';');
    fputcsv($out, [$subjudul, 'Dicetak: ' . date('d-m-Y H:i')], ';');
    fputcsv($out, ['Ranking', 'NIS/NISN', 'Nama', 'Jenis Kelamin', 'Rata-rata', 'Status'], ';');
    foreach ($rows as $row) {
        fputcsv($out, [
            (int) $row['ranking'],
            sel_aman($row['id']),
            sel_aman($row['nama']),
            sel_aman($row['jeniskelamin']),
            number_format((float) $row['total_nilai'], 2, ',', '.'),
            sel_aman($row['predikat']),
        ], ';');
    }
    fclose($out);
    exit;
}

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $namaFile . '.xls"');
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= e($judul) ?></title>
<style>
    table { border-collapse: collapse; }
    th, td { border: 1px solid #999; padding: 6px 10px; }
    th { background: #dce6f1; }
    .judul { font-size: 16px; font-weight: bold; }
    .sub { color: #555; }
</style>
</head>
<body>
<table>
    <tr><td class="judul" colspan="6"><?= e($judul) ?></td></tr>
    <tr><td class="sub" colspan="6"><?= e($subjudul) ?></td></tr>
    <tr><td class="sub" colspan="6">Dicetak: <?= e(date('d-m-Y H:i')) ?></td></tr>
    <tr>
        <th>Ranking</th><th>NIS/NISN</th><th>Nama</th><th>Jenis Kelamin</th><th>Rata-rata</th><th>Status</th>
    </tr>
    <?php foreach ($rows as $row): ?>
        <tr>
            <td><?= (int) $row['ranking'] ?></td>
            <td><?= e($row['id']) ?></td>
            <td><?= e($row['nama']) ?></td>
            <td><?= e($row['jeniskelamin']) ?></td>
            <td><?= e(number_format((float) $row['total_nilai'], 2, ',', '.')) ?></td>
            <td><?= e($row['predikat']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
        <tr><td colspan="6">Belum ada data hasil perhitungan SNBP.</td></tr>
    <?php endif; ?>
</table>
</body>
</html>
