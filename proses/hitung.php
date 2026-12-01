<?php
/**
 * Proses hitung ulang ranking dari halaman laporan.
 * Dipanggil via POST (tombol "Hitung Ulang Ranking").
 */
require_once dirname(__DIR__) . '/fungsi.php';
require_once dirname(__DIR__) . '/koneksi.php';
require_once dirname(__DIR__) . '/core/engine/jalankan.php';
require_login();
require_post();

$batas = filter_input(INPUT_POST, 'batas', FILTER_VALIDATE_FLOAT);
if ($batas === false || $batas === null || $batas < 0 || $batas > 100) {
    $batas = 75.0;
}

try {
    $hasil = jalankan_engine($db, (float) $batas);
    $r = $hasil['ringkasan'];
    flash(
        'success',
        sprintf(
            'Perhitungan selesai: %d siswa dihitung, %d Lulus, %d Tidak Lulus, %d tanpa nilai.',
            (int) $r['dihitung'],
            (int) $r['lulus'],
            (int) $r['tidak_lulus'],
            (int) $r['tanpa_nilai']
        )
    );
} catch (Throwable $e) {
    flash('error', 'Perhitungan gagal: ' . $e->getMessage());
}
go('../index.php?p=laporan');
