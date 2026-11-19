-- =====================================================================
-- MIGRASI: fitur "Batalkan pesanan" oleh pelanggan
--
-- Menambah tiga kolom di tabel `orders`:
--   cancel_reason  VARCHAR(300) NULL        alasan pembatalan (diisi pelanggan)
--   cancelled_at   DATETIME     NULL        waktu pesanan dibatalkan
--   cancelled_by   ENUM('user','admin') NULL  siapa yang membatalkan
--
-- Dipakai oleh proses/cancel_order_proses.php, proses/status_proses.php,
-- user/history.php dan admin/orders.php.
-- smartclean.sql (skema awal) sengaja TIDAK diubah.
--
-- ---------------------------------------------------------------------
-- 1) CEK DULU apakah kolomnya sudah ada
-- ---------------------------------------------------------------------
--   SHOW COLUMNS FROM orders LIKE 'cancel_reason';
--
--   * Hasil KOSONG (0 baris)  -> kolom belum ada, lanjut ke langkah 2.
--   * Hasil ADA 1 baris       -> migrasi sudah pernah dijalankan; JANGAN
--                                jalankan lagi.
--
-- ---------------------------------------------------------------------
-- 2) CARA MENJALANKAN DI phpMyAdmin (XAMPP) — cukup SATU KALI
-- ---------------------------------------------------------------------
--   a. Buka http://localhost/phpmyadmin lalu klik database `smartclean`
--      di panel kiri (file ini tidak memuat perintah USE).
--   b. Buka tab "SQL".
--   c. Salin perintah ALTER TABLE di bawah (mulai dari "ALTER TABLE"
--      sampai tanda titik koma), tempel ke kotak SQL, klik "Kirim"/"Go".
--      Alternatif: tab "Impor" -> pilih file ini -> "Kirim".
--   d. Pastikan muncul pesan sukses hijau, lalu jalankan lagi
--      SHOW COLUMNS FROM orders LIKE 'cancel_reason';  -> harus 1 baris.
--
-- Perintah di bawah satu pernyataan, sehingga berhasil seluruhnya atau
-- gagal seluruhnya. Jika dijalankan dua kali, MySQL menolak dengan error
-- #1060 "Duplicate column name" dan tidak ada yang berubah.
--
-- URUTAN DEPLOY: jalankan migrasi ini SEBELUM memasang file PHP baru.
-- proses/status_proses.php versi baru memakai kolom ini, jadi tanpa
-- migrasi, tombol ubah status di admin akan error.
-- ---------------------------------------------------------------------

ALTER TABLE orders
  ADD COLUMN cancel_reason VARCHAR(300) NULL AFTER status,
  ADD COLUMN cancelled_at  DATETIME     NULL AFTER cancel_reason,
  ADD COLUMN cancelled_by  ENUM('user','admin') NULL AFTER cancelled_at;

-- ---------------------------------------------------------------------
-- (Opsional) MEMBATALKAN MIGRASI — hapus tanda komentar bila perlu.
-- Perhatian: data alasan/waktu/pelaku pembatalan ikut terhapus.
--
-- ALTER TABLE orders
--   DROP COLUMN cancelled_by,
--   DROP COLUMN cancelled_at,
--   DROP COLUMN cancel_reason;
-- =====================================================================
