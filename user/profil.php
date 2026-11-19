<?php
$page_title = 'Profil Saya';
require_once '../includes/auth.php';
requireLogin();

// Halaman profil khusus pelanggan; admin diarahkan ke dashboard admin
if (($_SESSION['role'] ?? '') !== 'user') {
    header('Location: /smartclean/admin/dashboard.php'); exit;
}

require_once '../config/database.php';

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, email, phone FROM users WHERE id = ? AND role = 'user'");
$stmt->bind_param("i", $uid);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$me) {
    // Akun tidak ditemukan lagi: akhiri sesi
    header('Location: /smartclean/proses/logout.php'); exit;
}

include '../includes/header.php';

$error = $success = '';
if (isset($_SESSION['profil_error']))   { $error   = $_SESSION['profil_error'];   unset($_SESSION['profil_error']); }
if (isset($_SESSION['profil_success'])) { $success = $_SESSION['profil_success']; unset($_SESSION['profil_success']); }

// Isian terakhir (dipertahankan saat validasi gagal)
$old = $_SESSION['profil_old'] ?? null;
unset($_SESSION['profil_old']);
$val_name  = is_array($old) ? (string)($old['name']  ?? '') : (string)$me['name'];
$val_phone = is_array($old) ? (string)($old['phone'] ?? '') : (string)($me['phone'] ?? '');
?>

<div class="dash-header">
    <div>
        <h1>Profil Saya</h1>
        <p class="text-muted">Kelola informasi pribadi dan password akun Anda</p>
    </div>
</div>

<div class="form-narrow">

    <?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><span>Informasi Pribadi</span></div>
        <div class="card-body">
            <form method="POST" action="/smartclean/proses/profil_proses.php">
                <?= csrfInput() ?>

                <div class="form-group">
                    <label class="form-label" for="profilName">Nama Lengkap</label>
                    <input type="text" name="name" id="profilName" class="form-control"
                           value="<?= htmlspecialchars($val_name) ?>"
                           minlength="2" maxlength="100" required autocomplete="name">
                </div>

                <div class="form-group">
                    <label class="form-label" for="profilPhone">Nomor HP</label>
                    <input type="text" name="phone" id="profilPhone" class="form-control"
                           value="<?= htmlspecialchars($val_phone) ?>"
                           placeholder="08xxxxxxxxxx" maxlength="25" inputmode="tel" autocomplete="tel">
                    <p class="form-hint">Opsional. Contoh: 081234567890 atau +6281234567890.</p>
                </div>

                <div class="form-group">
                    <label class="form-label" for="profilEmail">Email</label>
                    <input type="email" id="profilEmail" class="form-control"
                           value="<?= htmlspecialchars($me['email']) ?>" readonly>
                    <p class="form-hint">Email tidak dapat diubah.</p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card" id="ganti-password">
        <div class="card-header"><span>Ganti Password</span></div>
        <div class="card-body">
            <form method="POST" action="/smartclean/proses/password_proses.php">
                <?= csrfInput() ?>

                <div class="form-group">
                    <label class="form-label" for="oldPassword">Password Lama</label>
                    <input type="password" name="old_password" id="oldPassword" class="form-control"
                           required autocomplete="current-password">
                </div>

                <div class="form-group">
                    <label class="form-label" for="newPassword">Password Baru</label>
                    <input type="password" name="new_password" id="newPassword" class="form-control"
                           placeholder="Min. 6 karakter" minlength="6" required autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirmPassword">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" id="confirmPassword" class="form-control"
                           placeholder="Ulangi password baru" required autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Ubah Password</button>
                </div>
            </form>
        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
