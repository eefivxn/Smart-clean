<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../user/history.php'); exit;
}

// CSRF
if (!validateCsrf()) {
    $_SESSION['order_error'] = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    header('Location: ../user/history.php'); exit;
}

$uid      = (int)$_SESSION['user_id'];
$order_id = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$reason   = trim((string)($_POST['cancel_reason'] ?? ''));

if ($order_id === false) {
    $_SESSION['order_error'] = 'Pesanan tidak valid.';
    header('Location: ../user/history.php'); exit;
}

// Alasan wajib 5–300 karakter (mb_strlen bila tersedia)
$len = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
if ($len < 5 || $len > 300) {
    $_SESSION['order_error'] = 'Alasan pembatalan harus diisi 5 sampai 300 karakter.';
    header('Location: ../user/history.php'); exit;
}

// Atomik: hanya pesanan milik user ini yang masih 'menunggu'
$ok = false;
$affected = 0;
$errMsg = '';
try {
    $stmt = $conn->prepare("
        UPDATE orders
        SET status = 'dibatalkan', cancel_reason = ?, cancelled_at = NOW(), cancelled_by = 'user'
        WHERE id = ? AND user_id = ? AND status = 'menunggu'
    ");
    $stmt->bind_param("sii", $reason, $order_id, $uid);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
} catch (Throwable $e) {
    $ok = false;
    // Penyebab asli dicatat di log PHP (xampp/apache/logs/error.log), bukan ditampilkan ke user
    error_log('[cancel_order] ' . $e->getMessage());
    // Error 1054 = "Unknown column": migrate_cancel_order.sql belum dijalankan
    if ((int)$e->getCode() === 1054) {
        $errMsg = 'Fitur pembatalan belum siap: jalankan migrate_cancel_order.sql pada database smartclean.';
    }
}

if (!$ok) {
    // Jangan menimpa pesan spesifik di atas dengan pesan umum
    $_SESSION['order_error'] = $errMsg !== '' ? $errMsg : 'Gagal membatalkan pesanan. Silakan coba lagi.';
} elseif ($affected < 1) {
    // Pesan umum: tidak membedakan sudah diproses / bukan milik user / tidak ada
    $_SESSION['order_error'] = 'Pesanan tidak dapat dibatalkan. Mungkin sudah diproses atau bukan milik Anda.';
} else {
    $_SESSION['order_success'] = "Pesanan #$order_id berhasil dibatalkan.";
}

$conn->close();
header('Location: ../user/history.php');