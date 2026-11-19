-- =====================================================================
-- MIGRASI: fitur "Kirim Pesan Bantuan" oleh pelanggan
--
-- Membuat tabel baru `help_messages`:
--   id          INT AUTO_INCREMENT PRIMARY KEY
--   user_id     INT NOT NULL (FK ke users.id ON DELETE CASCADE)
--   pesan       VARCHAR(500) NOT NULL
--   status      ENUM('baru','dibaca') NOT NULL DEFAULT 'baru'
--   created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--
-- Dipakai oleh proses/bantuan_proses.php, proses/bantuan_status_proses.php,
-- user/bantuan.php dan admin/bantuan.php.
-- smartclean.sql (skema awal) sengaja TIDAK diubah.
--
-- ---------------------------------------------------------------------
-- 1) CEK DULU apakah tabelnya sudah ada
-- ---------------------------------------------------------------------
--   SHOW TABLES LIKE 'help_messages';
--
--   * Hasil KOSONG (0 baris)  -> tabel belum ada, lanjut ke langkah 2.
--   * Hasil ADA 1 baris       -> migrasi sudah pernah dijalankan; JANGAN
--                                jalankan lagi.
--
-- ---------------------------------------------------------------------
-- 2) CARA MENJALANKAN DI phpMyAdmin (XAMPP) — cukup SATU KALI
-- ---------------------------------------------------------------------
--   a. Buka http://localhost/phpmyadmin lalu klik database `smartclean`
--      di panel kiri (file ini tidak memuat perintah USE).
--   b. Buka tab "SQL".
--   c. Salin perintah CREATE TABLE di bawah (mulai dari "CREATE TABLE"
--      sampai tanda titik koma terakhir), tempel ke kotak SQL, klik
--      "Kirim"/"Go".
--      Alternatif: tab "Impor" -> pilih file ini -> "Kirim".
--   d. Pastikan muncul pesan sukses hijau, lalu jalankan lagi
--      SHOW TABLES LIKE 'help_messages';  -> harus 1 baris.
--
-- Perintah di bawah satu pernyataan, sehingga berhasil seluruhnya atau
-- gagal seluruhnya. Jika dijalankan dua kali, MySQL menolak dengan error
-- #1050 "Table already exists" dan tidak ada yang berubah.
--
-- URUTAN DEPLOY: jalankan migrasi ini SEBELUM memasang file PHP baru.
-- proses/bantuan_proses.php dan admin/bantuan.php memakai tabel ini,
-- jadi tanpa migrasi, fitur pesan bantuan akan error.
-- ---------------------------------------------------------------------

CREATE TABLE help_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    pesan      VARCHAR(500) NOT NULL,
    status     ENUM('baru','dibaca') NOT NULL DEFAULT 'baru',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- (Opsional) MEMBATALKAN MIGRASI -- hapus tanda komentar bila perlu.
-- Perhatian: semua pesan bantuan yang sudah tersimpan ikut terhapus.
--
-- DROP TABLE IF EXISTS help_messages;
-- =====================================================================
