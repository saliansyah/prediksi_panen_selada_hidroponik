# Panduan menjalankan website di Windows (dari nol)

## 1. Pasang VS Code
Unduh dari https://code.visualstudio.com (Download for Windows), jalankan installer, centang "Add to PATH" dan "Open with Code". Opsional: ekstensi "PHP Intelephense".

## 2. Pasang Laragon
1. Unduh **Laragon Full** (64-bit) dari https://laragon.org/download, instal ke `C:\laragon` (lokasi bawaan).
2. Jendela "License Key" boleh ditutup: Laragon gratis untuk penggunaan non-komersial dan pendidikan.
3. Jika Windows Firewall bertanya soal Apache atau MySQL, pilih Allow access.
Laragon Full sudah berisi Apache, MySQL/MariaDB, PHP, Node.js. PHP tidak perlu dipasang terpisah.

## 3. Jalankan server
Buka Laragon, klik **Start All**. Bila Apache gagal start karena port 80 dipakai program lain, ubah di Menu > Preferences > Services & Ports.

## 4. Letakkan folder website
Ekstrak folder `aplikasi_selada` ke `C:\laragon\www\` sehingga ada `C:\laragon\www\aplikasi_selada\index.php`.

## 5. Buat database
1. Di Laragon klik tombol **Database** (HeidiSQL terbuka, user root tanpa kata sandi; bila muncul Session Manager pilih "Laragon" lalu Open).
2. File > Load SQL file... > pilih `database.sql` > klik Execute (F9).
3. Refresh daftar di kiri: database `selada_hidroponik` berisi 4 tabel (users, batches, measurements, predictions).
Jangan jalankan `migrasi_v2_per_paralon.sql` pada database baru.
`config.php` tidak perlu diubah (root, kata sandi kosong) selama memakai MySQL bawaan Laragon.

## 6. Buka website
http://localhost/aplikasi_selada  (atau http://aplikasi_selada.test setelah Stop All lalu Start All).

## 7. Uji cepat
1. Daftar akun (kata sandi minimal 8 karakter).
2. Buat batch dengan tanggal tanam minimal 20 hari lalu (model dilatih mulai umur 16 hari).
3. Isi pengukuran untuk beberapa tanggal (mis. suhu 27, kelembapan 56, ppm 900, pH 6,5). Grafik muncul setelah minimal 2 hari data dan memerlukan internet (Chart.js dari CDN).
4. Cek kotak "Perkiraan panen" dan halaman Akurasi model.

## 8. Mengedit kode
VS Code > File > Open Folder... > `C:\laragon\www\aplikasi_selada`. Setelah menyimpan, muat ulang peramban (Ctrl+F5).

## Masalah umum
- Halaman error koneksi database: MySQL belum jalan atau `database.sql` belum dijalankan.
- Tampilan berantakan: `style.css` dan `landing.css` harus ada di folder `assets`.
- Halaman akurasi kosong: `assets/hasil_training.json` tidak ada.
- Grafik tidak muncul: tidak ada internet atau data kurang dari 2 hari.
