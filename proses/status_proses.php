<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/orders.php'); exit;
}

$order_id = intval($_POST['order_id'] ?? 0);
$status   = $_POST['status'] ?? '';
$allowed  = ['menunggu', 'diproses', 'selesai', 'dibatalkan'];

if (!$order_id || !in_array($status, $allowed)) {
    header('Location: ../admin/orders.php'); exit;
}

if ($status === 'dibatalkan') {
    // Dibatalkan admin: catat pelaku & waktu (alasan dibiarkan NULL).
    // Bila pesanan sudah berstatus dibatalkan, data pembatalan yang ada tidak ditimpa.
    $stmt = $conn->prepare("
        UPDATE orders
        SET status = 'dibatalkan', cancelled_by = 'admin', cancelled_at = NOW()
        WHERE id = ? AND status <> 'dibatalkan'
    ");
    $stmt->bind_param("i", $order_id);
} else {
    // Status selain dibatalkan: kosongkan data pembatalan (bila sebelumnya dibatalkan).
    $stmt = $conn->prepare("
        UPDATE orders
        SET status = ?, cancel_reason = NULL, cancelled_at = NULL, cancelled_by = NULL
        WHERE id = ?
    ");
    $stmt->bind_param("si", $status, $order_id);
}

if ($stmt->execute()) {
    $_SESSION['ord_success'] = "Status pesanan #$order_id berhasil diubah menjadi '$status'.";
} else {
    $_SESSION['ord_error'] = 'Gagal mengubah status.';
}
$stmt->close();
$conn->close();

header('Location: ../admin/orders.php');
