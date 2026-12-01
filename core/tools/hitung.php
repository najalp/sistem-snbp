<?php
/**
 * CLI: hitung ulang ranking SNBP.
 *
 * Contoh:
 *   DB_PORT=3307 php core/tools/hitung.php --batas=75
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya dapat dijalankan dari CLI.' . PHP_EOL);
}
require_once dirname(__DIR__, 2) . '/koneksi.php';
require_once dirname(__DIR__) . '/engine/jalankan.php';

$batas = 75.0;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--batas=([0-9.]+)$/', $arg, $m)) {
        $batas = (float) $m[1];
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Pemakaian: php core/tools/hitung.php [--batas=75]" . PHP_EOL;
        exit(0);
    } else {
        fwrite(STDERR, "Argumen tidak dikenal: {$arg}" . PHP_EOL);
        exit(2);
    }
}
if ($batas < 0 || $batas > 100) {
    fwrite(STDERR, "Batas kelulusan harus 0-100." . PHP_EOL);
    exit(2);
}

try {
    $mulai = microtime(true);
    $hasil = jalankan_engine($db, $batas);
    $r = $hasil['ringkasan'];
    printf(
        "Selesai dalam %.2f detik: %d dihitung, %d Lulus, %d Tidak Lulus, %d tanpa nilai (batas %.2f).%s",
        microtime(true) - $mulai,
        $r['dihitung'],
        $r['lulus'],
        $r['tidak_lulus'],
        $r['tanpa_nilai'],
        $hasil['batas'],
        PHP_EOL
    );
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
