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
- Skrip pemeriksaan sintaks PHP, Python, dan Bash.

## Teknologi

- PHP 8.x (native), MySQL/MariaDB
- Python 3 (engine kalkulasi, tanpa dependensi eksternal)
- HTML5 + CSS

## Struktur Direktori

```text
sistem_snbp_final/
├── assets/
│   ├── css/                # style.css, style_login.css
│   ├── js/
│   └── img/
├── core/
│   ├── engine/             # kalkulasi.py, jalankan.php
│   └── tools/              # seeder.php, setup.sh, hitung.php
├── database/
│   └── db_snbp.sql
├── pages/                  # Halaman yang di-include oleh router
├── proses/                 # Handler POST/action
├── index.php               # Entry point dan router
├── login.php
├── logout.php
├── cek_login.php
├── koneksi.php
├── fungsi.php
└── README.md
```

## Instalasi

1. Import skema database (idempoten, aman diulang):

   ```bash
   mysql -u root -p < database/db_snbp.sql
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
php core/tools/seeder.php --siswa=1000 --reset --hitung

# 5000 siswa, data deterministik dengan seed tertentu
php core/tools/seeder.php --siswa=5000 --seed=7 --reset

# Opsi: --semester=N --batch=N --batas=75
```

Seeder membuat NIS berurutan (`S00001`, `S00002`, ...) dan memakai transaksi
serta batch insert agar cepat. Pada mesin uji, 300 siswa + 9.000 nilai selesai
sekitar 2,4 detik; 2.000 siswa + 60.000 nilai sekitar 14 detik. Perhitungan
engine untuk 2.000 siswa sekitar 1,5 detik.

## Setup Otomatis

```bash
bash core/tools/setup.sh                          # import skema saja
SEED_SISWA=1000 bash core/tools/setup.sh          # import + 1000 siswa + hitung ranking
SEED_SISWA=1000 RESET=1 bash core/tools/setup.sh  # hapus data lama lalu seed ulang
```

## Menjalankan Engine

- Dari web: tombol **Hitung Ulang Ranking** pada halaman laporan
  (`proses/hitung.php`, terproteksi login + CSRF).
- Dari CLI:

  ```bash
  php core/tools/hitung.php --batas=75
  ```

Engine Python juga dapat dipakai mandiri (tanpa database):

```bash
echo '{"batas":75,"siswa":[{"id":"S1","nama":"Andi","nilai":[{"nilai_angka":80},{"nilai_angka":90}]}]}' \
  | python3 core/engine/kalkulasi.py --pretty
```

## Pemeriksaan sintaks

```bash
find . -type f -name '*.php' -print0 | xargs -0 -n1 php -l
python3 -c "from pathlib import Path; compile(Path('core/engine/kalkulasi.py').read_text(), 'core/engine/kalkulasi.py', 'exec')"
bash -n core/tools/setup.sh
```

## Catatan Keamanan

- Semua query yang menerima input pengguna memakai *prepared statement*.
- Output di-escape dengan `htmlspecialchars` melalui helper `e()`.
- Form POST diverifikasi dengan token CSRF; halaman dan proses export wajib login.
- Nilai divalidasi 0-100 di sisi server (PHP), database (`CHECK`), dan engine Python.
