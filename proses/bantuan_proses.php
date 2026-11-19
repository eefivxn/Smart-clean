<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../user/bantuan.php'); exit;
}

// Hanya pelanggan; admin tidak memakai form ini
if (($_SESSION['role'] ?? '') !== 'user') {
    header('Location: ../admin/dashboard.php'); exit;
}

// CSRF
if (!validateCsrf()) {
    $_SESSION['bantuan_error'] = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    header('Location: ../user/bantuan.php'); exit;
}

$pesan = trim((string)($_POST['pesan'] ?? ''));

// Isian dipertahankan jika validasi gagal
$_SESSION['bantuan_old'] = $pesan;

// Validasi panjang server-side (mb_strlen UTF-8): 10–500 inklusif
$len = mb_strlen($pesan, 'UTF-8');
if ($len < 10 || $len > 500) {
    $_SESSION['bantuan_error'] = 'Pesan bantuan harus diisi 10 sampai 500 karakter.';
    header('Location: ../user/bantuan.php'); exit;
}

$uid = (int)$_SESSION['user_id'];
$ok  = false;
try {
    $stmt = $conn->prepare(
        "INSERT INTO help_messages (user_id, pesan, status) VALUES (?, ?, 'baru')"
    );
    $stmt->bind_param("is", $uid, $pesan);
    $ok = $stmt->execute();
    $stmt->close();
} catch (Throwable $e) {
    $ok = false;
    // Penyebab asli dicatat di log PHP (xampp/apache/logs/error.log), bukan ditampilkan ke user
    error_log('[bantuan] ' . $e->getMessage());
    // Error 1146 = "Table doesn't exist": migrate_help_messages.sql belum dijalankan
    if ((int)$e->getCode() === 1146) {
        $_SESSION['bantuan_error'] = 'Fitur pesan bantuan belum siap: jalankan migrate_help_messages.sql pada database smartclean.';
        $conn->close();
        header('Location: ../user/bantuan.php'); exit;
    }
}

if ($ok) {
    unset($_SESSION['bantuan_old']);
    $_SESSION['bantuan_success'] = 'Pesan bantuan berhasil dikirim.';
} else {
    $_SESSION['bantuan_error'] = 'Gagal mengirim pesan. Silakan coba lagi.';
}

$conn->close();
header('Location: ../user/bantuan.php');
exit;
