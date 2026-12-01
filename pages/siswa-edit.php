<?php
$id = (string) ($_GET['id'] ?? '');
$stmt = $db->prepare('SELECT id, nama, jeniskelamin, alamat FROM siswa WHERE id = ?');
$stmt->bind_param('s', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) {
    echo '<div class="alert error">Data siswa tidak ditemukan.</div>';
    return;
}
?>
<h1>Edit Data Siswa</h1>
<div class="card">
    <form action="proses/siswa-edit.php" method="post" class="form-grid">
        <?= csrf_input() ?><input type="hidden" name="id_lama" value="<?= e($row['id']) ?>">
        <label for="id">NIS/NISN</label>
        <input id="id" name="id" value="<?= e($row['id']) ?>" maxlength="12" pattern="[A-Za-z0-9]{5,12}" required>
        <label for="nama">Nama</label>
        <input id="nama" name="nama" value="<?= e($row['nama']) ?>" maxlength="100" required>
        <label for="jeniskelamin">Jenis Kelamin</label>
        <select id="jeniskelamin" name="jeniskelamin" required>
            <option value="Pria" <?= $row['jeniskelamin'] === 'Pria' ? 'selected' : '' ?>>Pria</option>
            <option value="Wanita" <?= $row['jeniskelamin'] === 'Wanita' ? 'selected' : '' ?>>Wanita</option>
        </select>
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" maxlength="500" rows="3" required><?= e($row['alamat']) ?></textarea>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="<?= e(url('siswa')) ?>">Batal</a>
        </div>
    </form>
</div>
