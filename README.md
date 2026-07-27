# Website Sistem Pendukung Keputusan (SPK) Pemilihan Gunung Terbaik untuk Pendaki Pemula

Website Sistem Pendukung Keputusan (SPK) yang dikembangkan untuk membantu pendaki pemula memilih gunung yang paling sesuai berdasarkan beberapa kriteria penilaian. Sistem ini mengimplementasikan dua metode Multi Criteria Decision Making (MCDM), yaitu Analytical Hierarchy Process (AHP) dan Simple Additive Weighting (SAW) sehingga pengguna dapat membandingkan hasil rekomendasi dari kedua metode.


## Fitur Utama

- Dashboard informasi
- Manajemen Data Gunung (CRUD)
- Manajemen Data Kriteria
- Perhitungan Bobot Menggunakan Metode AHP
- Perhitungan Nilai Preferensi Menggunakan Metode SAW
- Perbandingan Hasil AHP dan SAW
- Halaman Rekomendasi Gunung Terbaik

## Metode yang Digunakan

### 1. Analytical Hierarchy Process (AHP)

Metode AHP digunakan untuk:

- Menentukan tingkat kepentingan setiap kriteria.
- Menghasilkan bobot prioritas.
- Menghitung Consistency Ratio (CR) untuk memastikan penilaian konsisten.

### 2. Simple Additive Weighting (SAW)

Metode SAW digunakan untuk:

- Normalisasi data alternatif.
- Mengalikan nilai normalisasi dengan bobot AHP.
- Menghasilkan nilai preferensi.
- Melakukan perangkingan seluruh alternatif gunung.

## Kriteria Penilaian

Contoh kriteria yang digunakan:

- Tingkat Kesulitan
- Ketinggian Gunung
- Aksesbilitas
- Ketersediaan Air

## 💻 Teknologi yang Digunakan

| Teknologi | Keterangan |
|-----------|------------|
| PHP Native | Backend |
| MySQL | Database |
| HTML | Struktur Website |
| Tailwind CSS | User Interface |
| JavaScript | Interaksi Website |


---

## 🚀 Cara Menjalankan Project

### 1. Clone Repository

```bash
git clone https://github.com/username/spk-gunung-ahp-saw.git
```

### 2. Masuk Folder

```bash
cd spk-gunung-ahp-saw
```

### 3. Import Database

Import file SQL ke MySQL menggunakan phpMyAdmin.

### 4. Konfigurasi Database

Ubah file koneksi database.

```php
$host = "localhost";
$user = "root";
$password = "";
$database = "spk_gunung";
```

### 5. Jalankan Website

Jika menggunakan XAMPP:

```
http://localhost/spk_gunung/
```

### 6. Login Website

Admin
username : admin
password : admin123


## Hasil

Website mampu memberikan rekomendasi gunung terbaik berdasarkan hasil perhitungan metode AHP dan SAW sehingga pengguna memperoleh keputusan yang lebih objektif dibandingkan pemilihan secara manual.



## Tujuan Project

Project ini dibuat sebagai:

- Project Mandiri Tugas Kuliah
- Implementasi metode AHP dan SAW
- Pembelajaran Multi Criteria Decision Making (MCDM)



## Author

**Rian Nugraha**
