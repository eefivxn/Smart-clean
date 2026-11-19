<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: user/dashboard.php"); exit;
}
$error = $success = '';
if (isset($_SESSION['error']))   { $error   = $_SESSION['error'];   unset($_SESSION['error']); }
if (isset($_SESSION['success'])) { $success = $_SESSION['success']; unset($_SESSION['success']); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar — Smart Clean</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/smartclean/assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="auth-shell">
    <header class="auth-topbar">
        <a href="index.php" class="auth-topbar__brand">
            <img src="/smartclean/assets/img/logo.png" alt="Smart Clean" onerror="this.style.display='none'">
            <span>Smart Clean</span>
        </a>
    </header>
    <main class="auth-body">
        <?php $bubble_count = 14; include __DIR__ . '/includes/bubbles.php'; ?>
        <div class="auth-card">
            <div class="auth-logo">
                <h1>Buat akun baru</h1>
                <p>Shinning Clean — Daftar gratis dalam semenit</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="proses/register_proses.php">
                <div class="form-group">
                    <label class="form-label" for="name">Nama Lengkap</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="Masukkan nama lengkap" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="email@example.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Nomor HP</label>
                    <input type="text" id="phone" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Min. 6 karakter" required minlength="6">
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Konfirmasi Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Ulangi password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg">Daftar Sekarang</button>
            </form>

            <p class="auth-alt">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
        </div>
    </main>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
