<?php
$selectedId = (string) ($_GET['id'] ?? '');
$students = $db->query('SELECT id, nama FROM siswa ORDER BY nama')->fetch_all(MYSQLI_ASSOC);
?>
<h1>Input Nilai Semester</h1>
<div class="card">
    <form action="proses/nilai-input.php" method="post" class="form-grid">
        <?= csrf_input() ?>
        <label for="id_siswa">Siswa</label>
        <select id="id_siswa" name="id_siswa" required>
            <option value="">Pilih siswa</option>
            <?php foreach ($students as $student): ?>
                <option value="<?= e($student['id']) ?>" <?= $selectedId === $student['id'] ? 'selected' : '' ?>>
                    <?= e($student['id'] . ' - ' . $student['nama']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="semester">Semester</label>
        <select id="semester" name="semester" required>
            <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>">Semester <?= $i ?></option><?php endfor; ?>
        </select>
        <label for="jurusan">Jurusan</label>
        <select id="jurusan" name="jurusan" required>
            <option value="IPA">IPA (Ilmu Pengetahuan Alam)</option>
            <option value="IPS">IPS (Ilmu Pengetahuan Sosial)</option>
        </select>
        <label for="nilai_angka">Nilai (0-100)</label>
        <input id="nilai_angka" name="nilai_angka" type="number" min="0" max="100" step="0.01" required>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Simpan Nilai</button>
            <a class="btn" href="<?= e(url('nilai')) ?>">Batal</a>
        </div>
    </form>
</div>
