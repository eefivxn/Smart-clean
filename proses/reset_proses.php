<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php'); exit;
}

$token    = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$balik    = '../reset_password.php?token=' . urlencode($token);

if (!validateCsrf()) {
    $_SESSION['error'] = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    header("Location: $balik"); exit;
}
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    $_SESSION['error'] = 'Link reset tidak valid.';
    header('Location: ../forgot_password.php'); exit;
}
if (strlen($password) < 6) {
    $_SESSION['error'] = 'Password minimal 6 karakter.';
    header("Location: $balik"); exit;
}
if ($password !== $confirm) {
    $_SESSION['error'] = 'Konfirmasi password tidak cocok.';
    header("Location: $balik"); exit;
}

$hash = hash('sha256', $token);
$stmt = $conn->prepare("SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()");
$stmt->bind_param("s", $hash);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    $_SESSION['error'] = 'Link reset sudah kedaluwarsa atau pernah dipakai. Minta link baru.';
    header('Location: ../forgot_password.php'); exit;
}

$conn->begin_transaction();
try {
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $newHash, $row['user_id']);
    $stmt->execute();
    $stmt->close();

    // Token sekali pakai: hapus semua token akun ini
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
    $stmt->bind_param("i", $row['user_id']);
    $stmt->execute();
    $stmt->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['error'] = 'Gagal menyimpan password. Coba lagi.';
    header("Location: $balik"); exit;
}

$_SESSION['success'] = 'Password berhasil diubah. Silakan masuk dengan password baru.';
header('Location: ../login.php');
$conn->close();
