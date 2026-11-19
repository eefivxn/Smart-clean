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

// CSRF
if (!validateCsrf()) {
    $_SESSION['profil_error'] = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    header('Location: ../user/profil.php'); exit;
}

$uid      = (int)$_SESSION['user_id'];
$phoneRaw = trim((string)($_POST['phone'] ?? ''));

// Nama: trim + rapikan spasi ganda (null jika bukan UTF-8 valid -> dianggap kosong)
$tidy = preg_replace('/\s+/u', ' ', (string)($_POST['name'] ?? ''));
$name = $tidy === null ? '' : trim($tidy);

// Isian dipertahankan jika validasi gagal
$_SESSION['profil_old'] = ['name' => $name, 'phone' => $phoneRaw];

$len = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
if ($len < 2 || $len > 100) {
    $_SESSION['profil_error'] = 'Nama lengkap wajib diisi, 2 sampai 100 karakter.';
    header('Location: ../user/profil.php'); exit;
}

// Nomor HP: opsional. Jika diisi, buang spasi & tanda hubung lalu cek format Indonesia
$phone = '';
if ($phoneRaw !== '') {
    $phone  = preg_replace('/[\s-]+/u', '', $phoneRaw) ?? $phoneRaw;
    $digits = strlen(ltrim($phone, '+'));
    if (!preg_match('/^(?:08|628|\+628)[0-9]+$/D', $phone) || $digits < 9 || $digits > 15) {
        $_SESSION['profil_error'] = 'Nomor HP tidak valid. Gunakan format Indonesia, contoh: 081234567890.';
        header('Location: ../user/profil.php'); exit;
    }
}

$ok = false;
try {
    $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ? AND role = 'user'");
    $stmt->bind_param("ssi", $name, $phone, $uid);
    $ok = $stmt->execute();
    $stmt->close();
} catch (Throwable $e) {
    $ok = false;
    // Penyebab asli dicatat di log PHP, bukan ditampilkan ke user
    error_log('[profil] ' . $e->getMessage());
}

if ($ok) {
    unset($_SESSION['profil_old']);
    // Sapaan, avatar, dan sidebar membaca nama dari session
    $_SESSION['user_name']     = $name;
    $_SESSION['profil_success'] = 'Informasi pribadi berhasil diperbarui.';
} else {
    $_SESSION['profil_error'] = 'Gagal menyimpan perubahan. Silakan coba lagi.';
}

$conn->close();
header('Location: ../user/profil.php');
exit;
