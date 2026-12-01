# PRD: Sistem Informasi Pemeringkatan dan Penetapan Siswa Eligible SNBP

## 1. Tujuan
Membangun sistem untuk mengelola data nilai siswa, menghitung pemeringkatan secara otomatis berdasarkan aturan SNBP (Seleksi Nasional Berdasarkan Prestasi), dan menentukan siswa yang memenuhi syarat (eligible) untuk didaftarkan.

## 2. Fitur Utama
- **Manajemen Data**: CRUD Siswa, Nilai Semester 1-5, dan Data Sekolah.
- **Engine Perhitungan**: Kalkulasi rata-rata nilai, pembobotan (jika ada), dan perankingan otomatis.
- **Export/Report**: Cetak daftar siswa eligible ke PDF/Excel.
- **Keamanan**: Autentikasi Admin/Guru.

## 3. Teknologi
- **Backend**: PHP (Native/MVC Ringan) + Python (untuk engine perhitungan).
- **Frontend**: Bootstrap / CSS Custom.
- **Database**: MySQL.
