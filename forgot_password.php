<?php
session_start();
require_once 'includes/auth.php';
if (isset($_SESSION['user_id'])) {
    $redirect = $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php';
    header("Location: $redirect"); exit;
}
$error = $success = $devLink = '';
if (isset($_SESSION['error']))      { $error   = $_SESSION['error'];   unset($_SESSION['error']); }
if (isset($_SESSION['success']))    { $success = $_SESSION['success']; unset($_SESSION['success']); }
if (isset($_SESSION['dev_link']))   { $devLink = $_SESSION['dev_link']; unset($_SESSION['dev_link']); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lupa Password — Smart Clean</title>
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
                <h1>Lupa Password</h1>
                <p>Masukkan email akun Anda. Kami akan membuat link untuk mengatur ulang password.</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if ($devLink): ?>
            <div class="alert alert-info auth-devlink">
                <strong>Mode lokal</strong> (email tidak dikirim). Klik link ini untuk reset:<br>
                <a href="<?= htmlspecialchars($devLink) ?>"><?= htmlspecialchars($devLink) ?></a>
            </div>
            <?php endif; ?>

            <form method="POST" action="proses/forgot_proses.php">
                <?= csrfInput() ?>
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="email@example.com" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg">Kirim Link Reset</button>
            </form>

            <p class="auth-alt">Ingat password? <a href="login.php">Kembali masuk</a></p>
        </div>
    </main>
</div>
</body>
</html>
