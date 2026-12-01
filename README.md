# Sistem Informasi Pemeringkatan & Penetapan Siswa Eligible SNBP

Aplikasi PHP + Python untuk mengelola data siswa, mencatat nilai per semester,
menghitung rata-rata dan peringkat secara otomatis, serta mengekspor laporan
siswa *eligible* SNBP.

## Fitur

- Login admin/guru dengan password ter-hash (`password_hash`) dan proteksi CSRF.
- CRUD data siswa (NIS/NISN, nama, jenis kelamin, alamat) dengan pencarian.
- Input nilai semester 1-5 per mata pelajaran (input ulang memperbarui nilai).
- Engine perhitungan Python: rata-rata, pembulatan 2 desimal, predikat, dan
  peringkat dengan *tie-breaking* nama/id.
- Laporan peringkat dengan filter status/pencarian.
- Export laporan ke **CSV** dan **Excel (`.xls`)**; tombol **Cetak/PDF**
  menggunakan print browser.
- Seeder data dummy deterministik untuk pengujian ribuan siswa.
- Unit test Python + uji integrasi skema/seeder/engine/validasi SQL.

## Teknologi

- PHP 8.x (native), MySQL/MariaDB
- Python 3 (engine kalkulasi, tanpa dependensi eksternal)
- HTML5 + CSS

## Struktur Direktori

```text
sistem_snbp/
├── engine/
│   ├── kalkulasi.py        # Engine murni: rata-rata, predikat, ranking
│   └── jalankan.php        # Jembatan PHP -> Python -> tabel snbp_score
├── pages/                  # Halaman: beranda, siswa, nilai, laporan
├── proses/                 # Handler POST (CRUD, input nilai, hitung)
├── tools/
│   ├── seeder.php          # Generator data dummy
│   └── hitung.php          # CLI hitung ranking
├── tests/
│   ├── test_kalkulasi.py   # Unit test engine
│   └── uji_integrasi.sh    # Uji end-to-end (DB + seeder + engine)
├── index.php               # Router utama
├── export.php              # Export CSV/Excel
├── db_snbp.sql             # Skema + data demo + index
├── koneksi.php             # Koneksi DB (mendukung environment variable)
└── fungsi.php              # Helper: escape, URL, flash, CSRF, auth
```

## Instalasi

1. Import skema database (idempoten, aman diulang):

   ```bash
   mysql -u root -p < db_snbp.sql
   ```

2. Sesuaikan koneksi bila perlu. Default: host `localhost`, user `root`,
   password kosong, database `db_snbp`. Nilai dapat ditimpa lewat environment:

   ```bash
   export DB_HOST=localhost DB_PORT=3306 DB_USER=root DB_PASS= DB_NAME=db_snbp
   ```

3. Jalankan server pengembangan:

   ```bash
   php -S 127.0.0.1:8000
   ```

4. Buka <http://127.0.0.1:8000/login.php>.
   Login default: **admin / admin123**.

## Menjalankan dengan XAMPP

XAMPP 8.3.37 tersedia di `/opt/lampp`, tetapi instalasi standarnya membutuhkan
root dan port 80/3306 sudah dipakai Apache/MariaDB sistem. Karena itu tersedia
instalasi XAMPP **user-space** di `~/xampp-user` (memakai biner XAMPP resmi,
tanpa mengubah layanan sistem):

```bash
xampp start      # Apache :8080 + MariaDB :3307
xampp status
xampp stop
```

- Aplikasi: <http://localhost:8080/sistem_snbp/>
- phpMyAdmin: <http://localhost:8080/phpmyadmin/> (root, tanpa password)
- Database: `db_snbp` di `127.0.0.1:3307`, data di `~/xampp-user/mysql/data`
- Log: `~/xampp-user/logs/` (`error_log`, `mysql.err`)

Untuk menjalankan seeder/engine lewat CLI terhadap database XAMPP:

```bash
export DB_HOST=127.0.0.1 DB_PORT=3307 DB_USER=root DB_PASS= DB_NAME=db_snbp
php tools/seeder.php --siswa=1000 --reset --hitung
```

Konfigurasi Apache hasil generate ada di `~/xampp-user/etc/httpd.conf`
(dibuat ulang dengan `python3 ~/xampp-user/bin/build-httpd-conf.py`).

## Alur Pemakaian

1. Tambah siswa pada menu **Data Siswa**.
2. Input nilai per semester pada menu **Nilai Siswa**.
3. Buka **Laporan Eligible** lalu klik **Hitung Ulang Ranking**.
4. Filter/lihat hasil, lalu **Export CSV**, **Export Excel**, atau **Cetak/PDF**.

Aturan perhitungan (sesuai `Design.md`):

- `total_nilai` = rata-rata seluruh `nilai_angka` milik siswa, dibulatkan
  2 desimal (HALF_UP).
- `predikat` = `Lulus` bila `total_nilai >= batas` (default 75.00), selain itu
  `Tidak Lulus`.
- Peringkat diurutkan menurun; nilai sama mendapat peringkat sama
  (contoh: 1, 1, 3), tie-break berdasarkan nama lalu id.
- Siswa tanpa nilai tidak dihitung dan dilaporkan pada ringkasan.

## Seeder Data Dummy

```bash
# 1000 siswa x 5 semester x 6 mapel, lalu hitung ranking
php tools/seeder.php --siswa=1000 --reset --hitung

# 5000 siswa, data deterministik dengan seed tertentu
php tools/seeder.php --siswa=5000 --seed=7 --reset

# Opsi: --semester=N --batch=N --batas=75
```

Seeder membuat NIS berurutan (`S00001`, `S00002`, ...) dan memakai transaksi
serta batch insert agar cepat. Pada mesin uji, 300 siswa + 9.000 nilai selesai
sekitar 2,4 detik; 2.000 siswa + 60.000 nilai sekitar 14 detik. Perhitungan
engine untuk 2.000 siswa sekitar 1,5 detik.

## Setup Otomatis

```bash
bash tools/setup.sh                          # import skema saja
SEED_SISWA=1000 bash tools/setup.sh          # import + 1000 siswa + hitung ranking
SEED_SISWA=1000 RESET=1 bash tools/setup.sh  # hapus data lama lalu seed ulang
```

## Menjalankan Engine

- Dari web: tombol **Hitung Ulang Ranking** pada halaman laporan
  (`proses/hitung.php`, terproteksi login + CSRF).
- Dari CLI:

  ```bash
  php tools/hitung.php --batas=75
  ```

Engine Python juga dapat dipakai mandiri (tanpa database):

```bash
echo '{"batas":75,"siswa":[{"id":"S1","nama":"Andi","nilai":[{"nilai_angka":80},{"nilai_angka":90}]}]}' \
  | python3 engine/kalkulasi.py --pretty
```

## Pengujian

```bash
# Unit test engine (tanpa database)
python3 tests/test_kalkulasi.py

# Uji integrasi: sintaks PHP + unit test + import skema + seeder + engine + validasi SQL
db_snbp_uji dibuat otomatis lalu dihapus, gunakan KEEP=1 untuk menyimpannya.
DB_HOST=127.0.0.1 DB_PORT=3306 DB_USER=root bash tests/uji_integrasi.sh
# DB_NAME harus database khusus uji (default db_snbp_uji)
```

Validasi integrasi mencakup:

- Semua siswa memiliki skor setelah engine dijalankan.
- Rata-rata engine sama dengan `AVG()` MySQL (toleransi 0,001).
- Predikat konsisten dengan batas kelulusan.
- Peringkat dimulai dari 1 dan berakhir di jumlah siswa.
- Seeder `--reset` tidak menggandakan data (idempoten).

## Catatan Keamanan

- Semua query yang menerima input pengguna memakai *prepared statement*.
- Output di-escape dengan `htmlspecialchars` melalui helper `e()`.
- Form POST diverifikasi dengan token CSRF; halaman dan proses export wajib login.
- Nilai divalidasi 0-100 di sisi server (PHP), database (`CHECK`), dan engine Python.
