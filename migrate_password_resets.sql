-- =====================================================================
-- Tabel `password_resets` (fitur Lupa Password).
--
-- Dipindahkan dari lupa-password/sql_forgot_password.sql agar definisinya
-- tidak hilang jika folder lupa-password/ dihapus. smartclean.sql (skema awal)
-- tidak memuat tabel ini.
--
-- Aman dijalankan berulang kali: memakai CREATE TABLE IF NOT EXISTS,
-- sehingga tidak mengubah tabel yang sudah ada.
-- Jalankan setelah memilih database aplikasi (default: smartclean).
-- =====================================================================
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_token_hash (token_hash),
    KEY idx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
