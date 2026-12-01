<?php
$cari = trim((string) ($_GET['cari'] ?? ''));
$like = '%' . $cari . '%';
$stmt = $db->prepare(
    'SELECT s.id, s.nama,
            COUNT(n.id) AS jumlah_nilai,
            AVG(n.nilai_angka) AS rata_rata
     FROM siswa s LEFT JOIN nilai n ON n.id_siswa = s.id
     WHERE s.id LIKE ? OR s.nama LIKE ?
     GROUP BY s.id, s.nama ORDER BY s.nama'
);
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$rows = $stmt->get_result();
?>
<h1>Nilai Siswa</h1>
<div class="action-row">
    <a class="btn btn-primary" href="<?= e(url('nilai-input')) ?>">+ Tambah Nilai</a>
    <form class="search-form" action="index.php" method="get">
        <input type="hidden" name="p" value="nilai">
        <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari NIS/NISN atau nama">
        <button class="btn" type="submit">Cari</button>
    </form>
</div>
<div class="card table-wrap">
    <table>
        <thead><tr><th>No</th><th>NIS/NISN</th><th>Nama</th><th>Jumlah Nilai</th><th>Rata-rata</th><th>Opsi</th></tr></thead>
        <tbody>
        <?php $n = 0; foreach ($rows as $row): $n++; ?>
            <tr>
                <td><?= $n ?></td><td><?= e($row['id']) ?></td><td><?= e($row['nama']) ?></td>
                <td><?= (int) $row['jumlah_nilai'] ?></td>
                <td><?= $row['rata_rata'] === null ? '-' : number_format((float) $row['rata_rata'], 2, ',', '.') ?></td>
                <td><a class="btn btn-small" href="<?= e(url('nilai-input', ['id' => $row['id']])) ?>">Input Nilai</a></td>
            </tr>
        <?php endforeach; if ($n === 0): ?>
            <tr><td colspan="6">Belum ada siswa atau nilai.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
