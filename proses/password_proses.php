<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../user/profil.php'); exit;
}

// Hanya pelanggan; admin tidak punya halaman profil
if (($_SESSION['role'] ?? '') !== 'user') {
    header('Location: ../admin/dashboard.php'); exit;
}

$balik = '../user/profil.php#ganti-password';

// CSRF
if (!validateCsrf()) {
    $_SESSION['profil_error'] = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    header("Location: $balik"); exit;
}

$uid     = (int)$_SESSION['user_id'];
$old     = (string)($_POST['old_password'] ?? '');
$new     = (string)($_POST['new_password'] ?? '');
$confirm = (string)($_POST['confirm_password'] ?? '');

if ($old === '' || $new === '' || $confirm === '') {
    $_SESSION['profil_error'] = 'Semua kolom password wajib diisi.';
    header("Location: $balik"); exit;
}

// Ambil hash dari DB berdasarkan user di session
$row = null;
try {
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ? AND role = 'user'");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} catch (Throwable $e) {
    error_log('[password] ' . $e->getMessage());
}
if (!$row) {
    $_SESSION['profil_error'] = 'Gagal memproses permintaan. Silakan coba lagi.';
    header("Location: $balik"); exit;
}

if (!password_verify($old, $row['password'])) {
    $_SESSION['profil_error'] = 'Password lama tidak sesuai.';
    header("Location: $balik"); exit;
}
if (strlen($new) < 6) {
    $_SESSION['profil_error'] = 'Password baru minimal 6 karakter.';
    header("Location: $balik"); exit;
}
if ($new !== $confirm) {
    $_SESSION['profil_error'] = 'Konfirmasi password baru tidak cocok.';
    header("Location: $balik"); exit;
}
if ($new === $old) {
    $_SESSION['profil_error'] = 'Password baru tidak boleh sama dengan password lama.';
    header("Location: $balik"); exit;
}

$conn->begin_transaction();
try {
    $newHash = password_hash($new, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'user'");
    $stmt->bind_param("si", $newHash, $uid);
    $stmt->execute();
    $stmt->close();

    // Nonaktifkan semua link reset password lama milik user ini
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $stmt->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('[password] ' . $e->getMessage());
    $_SESSION['profil_error'] = 'Gagal menyimpan password. Coba lagi.';
    header("Location: $balik"); exit;
}

// Ganti ID sesi setelah kredensial berubah (data sesi tetap terbawa)
session_regenerate_id(true);
$_SESSION['profil_success'] = 'Password berhasil diubah.';

$conn->close();
header('Location: ../user/profil.php');
exit;
