<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

$token = $_GET['token'] ?? '';
$valid = false;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $hash = hash('sha256', $token);
    $stmt = $conn->prepare("SELECT id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()");
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    $valid = $stmt->get_result()->num_rows === 1;
    $stmt->close();
}

$error = '';
if (isset($_SESSION['error'])) { $error = $_SESSION['error']; unset($_SESSION['error']); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password — Smart Clean</title>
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
                <h1>Atur Password Baru</h1>
            </div>

            <?php if (!$valid): ?>
                <div class="alert alert-danger" role="alert">Link reset tidak valid atau sudah kedaluwarsa.</div>
                <a href="forgot_password.php" class="btn btn-primary btn-block btn-lg">Minta Link Baru</a>
            <?php else: ?>
                <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="proses/reset_proses.php">
                    <?= csrfInput() ?>
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    <div class="form-group">
                        <label class="form-label" for="password">Password Baru</label>
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Minimal 6 karakter" minlength="6" required autofocus>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="confirm">Ulangi Password Baru</label>
                        <input type="password" id="confirm" name="confirm_password" class="form-control"
                               placeholder="Ketik ulang password" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan Password</button>
                </form>
            <?php endif; ?>

            <p class="auth-alt"><a href="login.php">Kembali ke halaman masuk</a></p>
        </div>
    </main>
</div>
</body>
</html>
