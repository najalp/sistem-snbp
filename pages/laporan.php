<?php
$status = (string) ($_GET['status'] ?? '');
if (!in_array($status, ['', 'Lulus', 'Tidak Lulus'], true)) {
    $status = '';
}
$cari = trim((string) ($_GET['cari'] ?? ''));

$stat = $db->query("SELECT
        (SELECT COUNT(*) FROM siswa) AS total_siswa,
        (SELECT COUNT(*) FROM snbp_score) AS dihitung,
        (SELECT COUNT(*) FROM snbp_score WHERE predikat = 'Lulus') AS lulus,
        (SELECT COUNT(*) FROM snbp_score WHERE predikat = 'Tidak Lulus') AS tidak_lulus,
        (SELECT MAX(calculated_at) FROM snbp_score) AS terakhir_dihitung
    ")->fetch_assoc();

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
$rows = $stmt->get_result();

$tautanExport = ['status' => $status, 'cari' => $cari];
?>
<h1>Laporan Pemeringkatan SNBP</h1>

<div class="stat-grid">
    <div class="stat-card"><span>Total Siswa</span><strong><?= (int) $stat['total_siswa'] ?></strong></div>
    <div class="stat-card success"><span>Eligible / Lulus</span><strong><?= (int) $stat['lulus'] ?></strong></div>
    <div class="stat-card danger"><span>Tidak Eligible</span><strong><?= (int) $stat['tidak_lulus'] ?></strong></div>
</div>

<div class="action-row">
    <form class="search-form" action="index.php" method="get">
        <input type="hidden" name="p" value="laporan">
        <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari NIS/NISN atau nama">
        <select name="status">
            <option value="">Semua status</option>
            <option value="Lulus" <?= $status === 'Lulus' ? 'selected' : '' ?>>Lulus</option>
            <option value="Tidak Lulus" <?= $status === 'Tidak Lulus' ? 'selected' : '' ?>>Tidak Lulus</option>
        </select>
        <button class="btn" type="submit">Filter</button>
    </form>
    <div class="actions">
        <a class="btn" href="<?= e(url('export', $tautanExport + ['format' => 'csv'])) ?>">Export CSV</a>
        <a class="btn" href="<?= e(url('export', $tautanExport + ['format' => 'xls'])) ?>">Export Excel</a>
        <button class="btn btn-primary" type="button" onclick="window.print()">Cetak / PDF</button>
    </div>
</div>

<div class="card">
    <h2>Hitung Ulang Peringkat</h2>
    <p>
        Perhitungan dijalankan oleh engine Python berdasarkan rata-rata seluruh nilai siswa.
        <?php if ($stat['terakhir_dihitung']): ?>
            Terakhir dihitung: <strong><?= e(date('d-m-Y H:i', strtotime($stat['terakhir_dihitung']))) ?></strong>.
        <?php else: ?>
            Hasil belum pernah dihitung.
        <?php endif; ?>
        <?php if ((int) $stat['total_siswa'] > (int) $stat['dihitung']): ?>
            <span class="badge badge-danger"><?= (int) $stat['total_siswa'] - (int) $stat['dihitung'] ?> siswa belum dihitung</span>
        <?php endif; ?>
    </p>
    <form action="proses/hitung.php" method="post" class="search-form" onsubmit="return confirm('Hitung ulang ranking seluruh siswa?')">
        <?= csrf_input() ?>
        <label for="batas" style="align-self:center">Batas lulus</label>
        <input id="batas" name="batas" type="number" min="0" max="100" step="0.01" value="75" style="width:110px">
        <button class="btn btn-primary" type="submit">Hitung Ulang Ranking</button>
    </form>
</div>

<div class="card table-wrap">
    <table>
        <thead><tr><th>Ranking</th><th>NIS/NISN</th><th>Nama</th><th>Jenis Kelamin</th><th>Rata-rata</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (!$rows->num_rows): ?>
            <tr><td colspan="6">Belum ada hasil perhitungan SNBP. Klik "Hitung Ulang Ranking" untuk memulai.</td></tr>
        <?php else: foreach ($rows as $row): ?>
            <tr>
                <td><?= (int) $row['ranking'] ?></td>
                <td><?= e($row['id']) ?></td>
                <td><?= e($row['nama']) ?></td>
                <td><?= e($row['jeniskelamin']) ?></td>
                <td><?= e(number_format((float) $row['total_nilai'], 2, ',', '.')) ?></td>
                <td><span class="badge <?= $row['predikat'] === 'Lulus' ? 'badge-success' : 'badge-danger' ?>"><?= e($row['predikat']) ?></span></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
