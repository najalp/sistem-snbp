<?php
$cari = trim((string) ($_GET['cari'] ?? ''));
$like = '%' . $cari . '%';
$stmt = $db->prepare('SELECT id, nama, jeniskelamin, alamat FROM siswa WHERE id LIKE ? OR nama LIKE ? OR alamat LIKE ? ORDER BY nama');
$stmt->bind_param('sss', $like, $like, $like);
$stmt->execute();
$rows = $stmt->get_result();
?>
<h1>Data Siswa</h1>
<div class="action-row">
    <a class="btn btn-primary" href="<?= e(url('siswa-input')) ?>">+ Tambah Siswa</a>
    <form class="search-form" action="index.php" method="get">
        <input type="hidden" name="p" value="siswa">
        <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari NIS/NISN, nama, atau alamat">
        <button class="btn" type="submit">Cari</button>
    </form>
</div>
<div class="card table-wrap">
    <table>
        <thead><tr><th>No</th><th>NIS/NISN</th><th>Nama</th><th>Jenis Kelamin</th><th>Alamat</th><th>Opsi</th></tr></thead>
        <tbody>
        <?php $n = 0; foreach ($rows as $row): $n++; ?>
            <tr>
                <td><?= $n ?></td><td><?= e($row['id']) ?></td><td><?= e($row['nama']) ?></td>
                <td><?= e($row['jeniskelamin']) ?></td><td><?= e($row['alamat']) ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="<?= e(url('siswa-edit', ['id' => $row['id']])) ?>">Edit</a>
                    <form method="post" action="proses/siswa-hapus.php" onsubmit="return confirm('Hapus data siswa ini?')">
                        <?= csrf_input() ?><input type="hidden" name="id" value="<?= e($row['id']) ?>">
                        <button class="btn btn-small btn-danger" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; if ($n === 0): ?>
            <tr><td colspan="6">Belum ada data siswa.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
