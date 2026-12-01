<?php
/**
 * Jembatan PHP <-> Python untuk perhitungan pemeringkatan SNBP.
 *
 * PHP menyiapkan data siswa & nilai sebagai JSON, engine Python menghitung
 * rata-rata/predikat/ranking, lalu hasilnya disimpan ke tabel snbp_score.
 * Pemisahan ini membuat engine mudah diuji tanpa database.
 */

if (!function_exists('jalankan_engine')) {
    /**
     * @return array{ringkasan: array, disimpan: int, batas: float}
     *
     * @throws RuntimeException bila engine gagal dijalankan.
     */
    function jalankan_engine(mysqli $db, float $batas = 75.0, ?string $python = null): array
    {
        $python = $python ?: (getenv('SNBP_PYTHON') ?: 'python3');
        $script = dirname(__DIR__) . '/engine/kalkulasi.py';
        if (!is_file($script)) {
            throw new RuntimeException('Script engine tidak ditemukan: ' . $script);
        }

        $siswa = [];
        $sql = 'SELECT s.id, s.nama, n.nilai_angka
                FROM siswa s
                LEFT JOIN nilai n ON n.id_siswa = s.id
                ORDER BY s.id, n.semester, n.mata_pelajaran';
        $result = $db->query($sql);
        while ($row = $result->fetch_assoc()) {
            $id = (string) $row['id'];
            if (!isset($siswa[$id])) {
                $siswa[$id] = ['id' => $id, 'nama' => (string) $row['nama'], 'nilai' => []];
            }
            if ($row['nilai_angka'] !== null) {
                $siswa[$id]['nilai'][] = ['nilai_angka' => (float) $row['nilai_angka']];
            }
        }

        $payload = json_encode(
            ['batas' => $batas, 'siswa' => array_values($siswa)],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $command = escapeshellarg($python) . ' ' . escapeshellarg($script);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Tidak dapat menjalankan engine Python.');
        }
        fwrite($pipes[0], $payload);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $hasil = json_decode((string) $stdout, true);
        if ($exitCode !== 0 || !is_array($hasil) || empty($hasil['ok'])) {
            $pesan = is_array($hasil) && isset($hasil['error']) ? $hasil['error'] : trim((string) $stderr);
            throw new RuntimeException('Engine Python gagal: ' . ($pesan !== '' ? $pesan : 'keluaran tidak valid'));
        }

        $db->begin_transaction();
        try {
            $db->query('DELETE FROM snbp_score');
            $stmt = $db->prepare(
                'INSERT INTO snbp_score (id_siswa, total_nilai, predikat, calculated_at)
                 VALUES (?, ?, ?, NOW())'
            );
            $disimpan = 0;
            foreach ($hasil['hasil'] as $row) {
                $idSiswa = (string) $row['id_siswa'];
                $total = (float) $row['total_nilai'];
                $predikat = (string) $row['predikat'];
                $stmt->bind_param('sds', $idSiswa, $total, $predikat);
                $stmt->execute();
                $disimpan++;
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw new RuntimeException('Gagal menyimpan hasil perhitungan: ' . $e->getMessage(), 0, $e);
        }

        return [
            'ringkasan' => $hasil['ringkasan'],
            'disimpan' => $disimpan,
            'batas' => (float) $hasil['batas'],
        ];
    }
}
