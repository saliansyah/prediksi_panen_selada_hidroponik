-- Untuk database yang SUDAH dibuat dengan versi lama (satu pengukuran per batch per hari).
-- Data lama dipertahankan dan dianggap sebagai paralon 1. Jalankan sekali di phpMyAdmin (tab SQL).
USE selada_hidroponik;
ALTER TABLE measurements ADD COLUMN paralon TINYINT NOT NULL DEFAULT 1 AFTER tanggal;
ALTER TABLE measurements ADD UNIQUE KEY uq_batch_tanggal_paralon (batch_id, tanggal, paralon);
ALTER TABLE measurements DROP INDEX uq_batch_tanggal;
