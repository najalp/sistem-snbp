<?php
$countSiswa = (int) $db->query('SELECT COUNT(*) FROM siswa')->fetch_row()[0];
$countLulus = (int) $db->query("SELECT COUNT(*) FROM snbp_score WHERE predikat = 'Lulus'")->fetch_row()[0];
$countTidak = (int) $db->query("SELECT COUNT(*) FROM snbp_score WHERE predikat = 'Tidak Lulus'")->fetch_row()[0];
?>
<h1>Beranda</h1>
<div class="stat-grid">
    <div class="stat-card"><span>Total Siswa</span><strong><?= $countSiswa ?></strong></div>
    <div class="stat-card success"><span>Eligible</span><strong><?= $countLulus ?></strong></div>
    <div class="stat-card danger"><span>Tidak Eligible</span><strong><?= $countTidak ?></strong></div>
</div>
<div class="card">
    <h2>Ringkasan Sistem</h2>
    <p>Kelola identitas siswa, input nilai setiap semester, dan lihat hasil pemeringkatan SNBP.</p>
    <div class="action-row">
        <a class="btn btn-primary" href="<?= e(url('siswa-input')) ?>">Tambah Siswa</a>
        <a class="btn" href="<?= e(url('nilai')) ?>">Kelola Nilai</a>
        <a class="btn" href="<?= e(url('laporan')) ?>">Lihat Laporan</a>
    </div>
</div>
