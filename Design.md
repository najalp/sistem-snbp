# Design: Sistem Informasi Pemeringkatan dan Penetapan Siswa Eligible SNBP

## 1. Arsitektur Sistem
- **Tier 1 (Backend)**: PHP sebagai routing & koneksi database.
- **Tier 2 (Calculation Engine)**: Python script untuk perhitungan pemeringkatan (SNBP Score).
- **Tier 3 (Database)**: MySQL dengan skema berikut:

## 2. Skema Database (Tabel Utama)

### Tabel: `users`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | INT AUTO_INCREMENT | Primary Key |
| nama | VARCHAR(100) | Nama lengkap |
| username | VARCHAR(50) UNIQUE | Untuk login |
| password | VARCHAR(255) | Hash bcrypt |
| role | ENUM('admin', 'guru') | Peran pengguna |

### Tabel: `siswa`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | VARCHAR(12) PRIMARY KEY | NIS/NISN |
| nama | VARCHAR(100) | Nama siswa |
| jeniskelamin | ENUM('Pria', 'Wanita') | Jenis kelamin |
| alamat | VARCHAR(500) | Alamat lengkap |

### Tabel: `nilai`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | INT AUTO_INCREMENT PK |
| id_siswa | VARCHAR(12) FK -> siswa.id |
| semester | TINYINT | 1-5 |
| mata_pelajaran | VARCHAR(100) | Nama pelajaran |
| nilai_angka | DECIMAL(5,2) | Nilai 0-100 |

### Tabel: `snbp_score`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id_siswa | VARCHAR(12) PK -> siswa.id |
| total_nilai | DECIMAL(10,2) | Rata-rata semua mata pelajaran |
| predikat | ENUM('Lulus', 'Tidak Lulus') | Hasil SNBP |
| calculated_at | TIMESTAMP | Waktu perhitungan |

## 3. Alur Perhitungan SNBP
1. Ambil semua nilai semester untuk setiap siswa dari tabel `nilai`.
2. Kalkulasi total_nilai = RATA-RATA semua nilai_angka per `id_siswa`.
3. Batas lulus ditetapkan di rata-rata >= 75.00 (contoh).
4. Masukkan hasil ke `snbp_score` dengan predikat 'Lulus' jika total_nilai >= 75.00, else 'Tidak Lulus'.

## 4. Routing Halaman (PHP)
- `/` -> beranda (dashboard admin)
- `/login` -> halaman login
- `/siswa` -> halaman daftar dan CRUD siswa
- `/nilai` -> halaman entry nilai per siswa per semester
- `/laporan` -> halaman cetak/export daftar eligible SNBP

## 5. Keamanan
- Proteksi session login (cocokkan username/password dari tabel `users`).
- Escape query MySQL untuk mencegah SQL Injection.
- Validasi input sisi client & server.
