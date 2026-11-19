<?php
session_start();
if (isset($_SESSION['user_id'])) {
    $redirect = $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php';
    header("Location: $redirect"); exit;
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
<title>Masuk — Smart Clean</title>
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
                <h1>Masuk ke Smart Clean</h1>
                <p>Shinning Clean — Silakan masuk</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="proses/login_proses.php">
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="email@example.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Password Anda" required>
                </div>
                <p class="auth-forgot"><a href="forgot_password.php">Lupa password?</a></p>
                <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk</button>
            </form>

            <p class="auth-alt">Belum punya akun? <a href="register.php">Daftar gratis</a></p>
        </div>
    </main>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
