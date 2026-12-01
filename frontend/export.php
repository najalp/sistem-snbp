<?php
/**
 * Pintu masuk langsung untuk export laporan (selain lewat index.php?p=export).
 *
 * Contoh URL:
 *   export.php?format=csv
 *   export.php?format=xls&status=Lulus
 *   export.php?format=csv&cari=Andi
 *
 * Untuk PDF gunakan tombol "Cetak" pada halaman laporan (Print to PDF).
 */
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/koneksi.php';
require_login();

require __DIR__ . '/pages/export.php';
