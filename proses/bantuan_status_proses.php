<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/bantuan.php'); exit;
}

// CSRF
if (!validateCsrf()) {
    $_SESSION['bantuan_error'] = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    header('Location: ../admin/bantuan.php'); exit;
}

// Validasi id: integer >= 1
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    $_SESSION['bantuan_error'] = 'ID pesan tidak valid.';
    header('Location: ../admin/bantuan.php'); exit;
}

$ok = false;
try {
    $stmt = $conn->prepare("UPDATE help_messages SET status = 'dibaca' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();
    $stmt->close();
} catch (Throwable $e) {
    $ok = false;
    error_log('[bantuan_status] ' . $e->getMessage());
}

if ($ok) {
    $_SESSION['bantuan_success'] = 'Pesan #' . $id . ' ditandai sudah dibaca.';
} else {
    $_SESSION['bantuan_error'] = 'Gagal memperbarui status pesan. Silakan coba lagi.';
}

$conn->close();
header('Location: ../admin/bantuan.php');
exit;
