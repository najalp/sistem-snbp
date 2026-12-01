<?php
/**
 * Seeder dummy data untuk pengujian beban & tampilan Sistem SNBP.
 *
 * Contoh:
 *   php core/tools/seeder.php --siswa=1000 --reset --hitung
 *   php core/tools/seeder.php --siswa=5000 --seed=7
 *
 * Data yang dibuat deterministik (bila --seed tetap) sehingga hasil
 * pengujian dapat diulang. Seeder tidak menghitung ranking kecuali
 * dipanggil dengan --hitung.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya dapat dijalankan dari CLI.' . PHP_EOL);
}

require_once dirname(__DIR__, 2) . '/koneksi.php';

const MAPEL = ['Matematika', 'Bahasa Indonesia', 'Bahasa Inggris', 'Fisika', 'Kimia', 'Biologi'];
const NAMA_DEPAN = [
    'Andi', 'Budi', 'Citra', 'Dewi', 'Eka', 'Fajar', 'Gita', 'Hadi', 'Indah', 'Joko',
    'Kartika', 'Lukman', 'Maya', 'Nanda', 'Oki', 'Putri', 'Raka', 'Sari', 'Taufik', 'Umi',
    'Vina', 'Wahyu', 'Yuni', 'Zaki', 'Ayu', 'Bayu', 'Dian', 'Farhan', 'Intan', 'Rizky',
];
const NAMA_BELAKANG = [
    'Wijaya', 'Santoso', 'Lestari', 'Pratama', 'Saputra', 'Hidayat', 'Nugroho', 'Permata',
    'Ramadhan', 'Safitri', 'Kusuma', 'Maulana', 'Firmansyah', 'Anggraini', 'Setiawan',
    'Wulandari', 'Halim', 'Purnama', 'Siregar', 'Simanjuntak',
];
const JALAN = ['Merdeka', 'Pahlawan', 'Sudirman', 'Gajah Mada', 'Diponegoro', 'Ahmad Yani', 'Pemuda', 'Veteran', 'Melati', 'Kenanga'];
const KOTA = ['Bandung', 'Jakarta', 'Surabaya', 'Yogyakarta', 'Semarang', 'Medan', 'Makassar', 'Denpasar', 'Palembang', 'Balikpapan'];

function parse_args(array $argv): array
{
    $opsi = [
        'siswa' => 1000,
        'semester' => 5,
        'mapel' => count(MAPEL),
        'seed' => 42,
        'batch' => 500,
        'reset' => false,
        'hitung' => false,
        'batas' => 75.0,
    ];
    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--reset') {
            $opsi['reset'] = true;
        } elseif ($arg === '--hitung') {
            $opsi['hitung'] = true;
        } elseif ($arg === '--help' || $arg === '-h') {
            echo "Pemakaian: php core/tools/seeder.php [--siswa=1000] [--semester=5] [--seed=42]" . PHP_EOL;
            echo "                           [--reset] [--hitung] [--batas=75]" . PHP_EOL;
            exit(0);
        } elseif (preg_match('/^--([a-z]+)=(.+)$/', $arg, $m)) {
            $kunci = $m[1];
            if (!array_key_exists($kunci, $opsi)) {
                fwrite(STDERR, "Opsi tidak dikenal: --{$kunci}" . PHP_EOL);
                exit(2);
            }
            $opsi[$kunci] = in_array($kunci, ['reset', 'hitung'], true)
                ? (bool) $m[2]
                : (is_float($opsi[$kunci]) ? (float) $m[2] : (int) $m[2]);
        } else {
            fwrite(STDERR, "Argumen tidak dikenal: {$arg}" . PHP_EOL);
            exit(2);
        }
    }
    if ($opsi['siswa'] < 1 || $opsi['siswa'] > 100000) {
        fwrite(STDERR, "Jumlah siswa harus 1-100000." . PHP_EOL);
        exit(2);
    }
    if ($opsi['semester'] < 1 || $opsi['semester'] > 6) {
        fwrite(STDERR, "Jumlah semester harus 1-6." . PHP_EOL);
        exit(2);
    }
    $opsi['mapel'] = max(1, min(count(MAPEL), $opsi['mapel']));
    $opsi['batch'] = max(1, min(2000, $opsi['batch']));
    return $opsi;
}

$opsi = parse_args($argv);
mt_srand($opsi['seed']);
$waktuMulai = microtime(true);
$dalamTransaksi = false;

try {
    if ($opsi['reset']) {
        echo "Menghapus data lama..." . PHP_EOL;
        $db->query('DELETE FROM snbp_score');
        $db->query('DELETE FROM nilai');
        $db->query('DELETE FROM siswa');
        $db->query('ALTER TABLE nilai AUTO_INCREMENT = 1');
    }

    $mulaiId = 1;
    $row = $db->query("SELECT MAX(CAST(SUBSTRING(id, 2) AS UNSIGNED)) AS maks FROM siswa WHERE id REGEXP '^S[0-9]+$'")->fetch_assoc();
    if ($row && $row['maks'] !== null) {
        $mulaiId = (int) $row['maks'] + 1;
    }

    $jumlahSiswa = $opsi['siswa'];
    $jumlahNilai = 0;
    $stmtSiswa = $db->prepare(
        'INSERT INTO siswa (id, nama, jeniskelamin, alamat) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE nama = VALUES(nama), jeniskelamin = VALUES(jeniskelamin), alamat = VALUES(alamat)'
    );
    $stmtNilai = $db->prepare(
        'INSERT INTO nilai (id_siswa, semester, mata_pelajaran, nilai_angka) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE nilai_angka = VALUES(nilai_angka)'
    );

    $db->begin_transaction();
    $dalamTransaksi = true;
    echo "Membuat {$jumlahSiswa} siswa x {$opsi['semester']} semester x {$opsi['mapel']} mapel..." . PHP_EOL;
    for ($i = 0; $i < $jumlahSiswa; $i++) {
        $id = 'S' . str_pad((string) ($mulaiId + $i), 5, '0', STR_PAD_LEFT);
        $nama = NAMA_DEPAN[mt_rand(0, count(NAMA_DEPAN) - 1)] . ' ' . NAMA_BELAKANG[mt_rand(0, count(NAMA_BELAKANG) - 1)];
        $jk = mt_rand(0, 1) === 0 ? 'Pria' : 'Wanita';
        $alamat = 'Jl. ' . JALAN[mt_rand(0, count(JALAN) - 1)] . ' No. ' . mt_rand(1, 200) . ', ' . KOTA[mt_rand(0, count(KOTA) - 1)];

        $stmtSiswa->bind_param('ssss', $id, $nama, $jk, $alamat);
        $stmtSiswa->execute();

        // Kemampuan dasar siswa: rata-rata 3 bilangan acak -> distribusi mendekati normal.
        $kemampuan = 60 + 35 * (mt_rand(0, 1000) + mt_rand(0, 1000) + mt_rand(0, 1000)) / 3000;
        $nilaiBatch = 0;
        for ($semester = 1; $semester <= $opsi['semester']; $semester++) {
            foreach (array_slice(MAPEL, 0, $opsi['mapel']) as $mapel) {
                $angka = max(0, min(100, $kemampuan + mt_rand(-900, 900) / 100.0));
                $nilai = round($angka, 2);
                $stmtNilai->bind_param('sisd', $id, $semester, $mapel, $nilai);
                $stmtNilai->execute();
                $jumlahNilai++;
                $nilaiBatch++;
            }
        }

        if (($i + 1) % $opsi['batch'] === 0 || $i + 1 === $jumlahSiswa) {
            echo sprintf("  %d/%d siswa (%d nilai)%s", $i + 1, $jumlahSiswa, $jumlahNilai, PHP_EOL);
        }
    }
    $db->commit();
    $dalamTransaksi = false;

    printf(
        "Selesai: %d siswa, %d nilai dalam %.2f detik.%s",
        $jumlahSiswa,
        $jumlahNilai,
        microtime(true) - $waktuMulai,
        PHP_EOL
    );

    if ($opsi['hitung']) {
        require_once dirname(__DIR__) . '/engine/jalankan.php';
        echo "Menghitung ranking..." . PHP_EOL;
        $hasil = jalankan_engine($db, (float) $opsi['batas']);
        $r = $hasil['ringkasan'];
        printf(
            "Ranking tersimpan: %d dihitung, %d Lulus, %d Tidak Lulus, %d tanpa nilai.%s",
            $r['dihitung'],
            $r['lulus'],
            $r['tidak_lulus'],
            $r['tanpa_nilai'],
            PHP_EOL
        );
    }
} catch (Throwable $e) {
    if ($dalamTransaksi) {
        $db->rollBack();
    }
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
