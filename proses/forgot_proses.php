<?php
session_start();
require_once '../config/database.php';
require_once '../config/app.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot_password.php'); exit;
}
if (!validateCsrf()) {
    $_SESSION['error'] = 'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.';
    header('Location: ../forgot_password.php'); exit;
}

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Format email tidak valid.';
    header('Location: ../forgot_password.php'); exit;
}

// Pesan yang sama dipakai untuk email terdaftar maupun tidak,
// supaya orang lain tidak bisa menebak email mana yang terdaftar.
$pesanUmum = 'Jika email terdaftar, link reset password sudah dibuat. Berlaku ' . RESET_EXPIRE_MINUTES . ' menit.';

$stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($user) {
    // Batasi: maksimal 3 permintaan per 15 menit per akun
    $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $n = (int)$stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();

    if ($n >= 3) {
        $_SESSION['error'] = 'Terlalu banyak permintaan. Coba lagi dalam 15 menit.';
        header('Location: ../forgot_password.php'); exit;
    }

    // Bersihkan token yang sudah lama kedaluwarsa (token lama yang masih berlaku tetap
    // disimpan agar hitungan pembatasan di atas akurat; semuanya dihapus saat reset berhasil)
    $conn->query("DELETE FROM password_resets WHERE expires_at < (NOW() - INTERVAL 1 DAY)");

    $token = bin2hex(random_bytes(32));           // dikirim ke user
    $hash  = hash('sha256', $token);              // disimpan di database
    $menit = (int)RESET_EXPIRE_MINUTES;

    $stmt = $conn->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))");
    $stmt->bind_param("isi", $user['id'], $hash, $menit);
    $stmt->execute();
    $stmt->close();

    $link = APP_URL . '/reset_password.php?token=' . $token;

    if (RESET_DEV_MODE) {
        $_SESSION['dev_link'] = $link;            // tampil di layar (hanya untuk lokal)
    } else {
        $subject = 'Reset Password — Smart Clean';
        $body    = "Halo {$user['name']},\n\n"
                 . "Klik link berikut untuk mengatur ulang password Anda (berlaku {$menit} menit):\n"
                 . "$link\n\n"
                 . "Jika Anda tidak meminta ini, abaikan email ini.\n";
        $headers = "From: " . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8";
        @mail($email, $subject, $body, $headers);
    }
}

$_SESSION['success'] = $pesanUmum;
header('Location: ../forgot_password.php');
$conn->close();
