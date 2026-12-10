<<<<<<< HEAD
# Aplikasi Prediksi Panen Selada Hidroponik (PHP + MySQL, Laragon)

## 1. Pasang
1. Salin folder `aplikasi_selada` ke `C:\laragon\www\`.
2. Jalankan Laragon, klik **Start All**.
3. Buat database: buka phpMyAdmin (atau HeidiSQL dari menu Laragon), jalankan isi `database.sql`.
   - Jika database dari versi sebelumnya sudah dibuat (satu pengukuran per batch), jalankan `migrasi_v2_per_paralon.sql` sekali saja. Data lama dianggap paralon 1.
4. Buka `config.php`. Bila user/password MySQL Anda bukan bawaan Laragon (root, kosong), ubah `DB_USER` dan `DB_PASS`.
5. Buka di browser: `http://localhost/aplikasi_selada` atau `http://aplikasi_selada.test`.

## 2. Alur pemakaian
Halaman awal (`index.php`) adalah landing page publik berisi informasi selada hidroponik, fase pertumbuhan, parameter yang dipantau, tips, cara kerja aplikasi, dan FAQ. Dari sana pengguna masuk atau mendaftar.

Daftar akun → Buat batch (tanggal tanam) → Isi pengukuran harian (suhu dan kelembapan satu kali untuk batch; ppm dan pH untuk setiap paralon) → Lihat perkiraan tanggal panen (rata-rata seluruh paralon, plus prediksi tiap paralon) dan grafik → Saat panen, klik **Tandai sudah panen** dan isi tanggal panen nyata.

## 3. Daftar file
| File | Fungsi |
|---|---|
| `database.sql` | Membuat database dan tabel users, batches, measurements (satu baris per paralon per hari), predictions |
| `migrasi_v2_per_paralon.sql` | Mengubah database lama ke format per paralon |
| `config.php` | Koneksi database, sesi, fungsi keamanan (CSRF, validasi) |
| `layout.php` | Kepala dan kaki halaman |
| `index.php`, `assets/landing.css` | Landing page publik (informasi selada hidroponik dan pertumbuhannya) |
| `register.php`, `login.php`, `logout.php` | Akun pengguna |
| `dashboard.php` | Daftar batch, tambah batch |
| `batch.php` | Input harian, grafik, prediksi, panen nyata, riwayat |
| `simpan_prediksi.php` | Mencatat prediksi ke database |
| `export.php` | Unduh CSV untuk training ulang |
| `assets/model.js`, `assets/engine.js` | Model Random Forest dari Colab dan mesin pembacanya |
| `assets/app.js` | Menyusun 13 fitur dari deret waktu tiap paralon, menghitung prediksi per paralon lalu merata-ratakan per batch, grafik |

## 4. Memperbarui model setelah training ulang
Ganti `assets/model.js` dengan `model.js` hasil notebook Colab. Tidak ada kode lain yang perlu diubah.

## 5. Training ulang dengan data dari aplikasi
1. Buka Dashboard → **Unduh CSV semua batch**.
2. Di notebook Colab, ganti `pd.read_excel(FILE, header=2)` menjadi `pd.read_csv(FILE)` dan upload file CSV.
3. Kolom `tanggal_panen_aktual` hanya terisi untuk batch yang sudah ditandai panen. Jika ingin target dari tanggal panen nyata (bukan hari terakhir pengukuran), ubah definisi `akhir` di notebook sesuai kolom itu dan buang batch yang belum panen.
Catatan: CSV berisi satu baris per paralon per hari dan `Plant_ID` berbentuk `B<nomor batch>P<nomor paralon>`, sama granularitasnya dengan data latih (nutrisi dan pH per tanaman; suhu dan kelembapan sama untuk satu batch pada hari itu).

## 6. Keamanan yang sudah ada
Kata sandi di-hash (`password_hash`), semua query memakai prepared statement, token CSRF di setiap form, pengecekan kepemilikan batch di server, validasi rentang input di server, `session_regenerate_id` saat masuk. Sebelum dipublikasikan ke internet tambahkan: HTTPS, pembatasan percobaan login, dan password database khusus.

## 7. Pemeriksaan cepat setelah dipasang
- Daftar dua akun berbeda; pastikan akun B tidak bisa membuka `batch.php?id=` milik akun A (harus "Batch tidak ditemukan").
- Isi pengukuran dengan pH 12 atau tanggal besok; harus ditolak.
- Isi pengukuran di tanggal yang sama dua kali; harus menimpa, bukan menambah baris.
- Tandai panen, lalu cek riwayat prediksi menampilkan selisih.

## 8. Pembaruan ke dataset RIL
Model (`assets/model.js`), data halaman akurasi (`assets/hasil_training.json`, `assets/prediksi_training.csv`), dan beberapa teks (`index.php`, `akurasi.php`, batas umur di `assets/app.js`) sudah disesuaikan dengan `DatasetPenelitianRIl_revisi2.csv` (data latih) dan `data_pengujianRIILL_revisi2.xlsx` (data uji kronologis).
Skrip di folder `alat/` (perlu Python dengan pandas, numpy, scikit-learn, openpyxl; Node.js untuk verifikasi) bila dataset berubah:
```
cd alat
python buat_model_js.py data\DatasetPenelitianRIl_revisi2.csv ..\assets\model.js
cd ..\assets
python ..\alat\buat_data_akurasi.py ..\alat\data\DatasetPenelitianRIl_revisi2.csv - model.js ..\alat\data\data_pengujianRIILL_revisi2.xlsx
```
Setelah mengganti model: Ctrl+F5 di peramban, dan `DELETE FROM predictions;` bila ingin prediksi lama dihitung ulang. Langkah pemasangan di Windows ada di `PANDUAN_INSTALL_WINDOWS.md`.
=======
# prediksi_panen_selada_hidroponik
>>>>>>> d31db849f24a41ce6dbceaff23297b62c9f7653e
