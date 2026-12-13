-- Untuk database yang SUDAH dibuat dengan database.sql versi lama. Jalankan sekali di phpMyAdmin (tab SQL).
-- Menambah kolom jumlah tanaman pada batch. Batch lama bernilai 0 (belum diisi); isi lewat menu Data Batch > Ubah.
USE selada_hidroponik;
ALTER TABLE batches ADD COLUMN jumlah_tanaman SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER jumlah_paralon;
