<h1>Tambah Data Siswa</h1>
<div class="card">
    <form action="proses/siswa-input.php" method="post" class="form-grid">
        <?= csrf_input() ?>
        <label for="id">NIS/NISN</label>
        <input id="id" name="id" maxlength="12" pattern="[A-Za-z0-9]{5,12}" required>
        <label for="nama">Nama</label>
        <input id="nama" name="nama" maxlength="100" required>
        <label for="jeniskelamin">Jenis Kelamin</label>
        <select id="jeniskelamin" name="jeniskelamin" required>
            <option value="">Pilih jenis kelamin</option><option value="Pria">Pria</option><option value="Wanita">Wanita</option>
        </select>
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" maxlength="500" rows="3" required></textarea>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Simpan</button>
            <a class="btn" href="<?= e(url('siswa')) ?>">Batal</a>
        </div>
    </form>
</div>
