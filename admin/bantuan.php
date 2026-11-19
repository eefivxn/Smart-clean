<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$success = $error = '';
if (isset($_SESSION['bantuan_success'])) { $success = $_SESSION['bantuan_success']; unset($_SESSION['bantuan_success']); }
if (isset($_SESSION['bantuan_error']))   { $error   = $_SESSION['bantuan_error'];   unset($_SESSION['bantuan_error']); }

// Ambil semua pesan bantuan beserta info pengirim, terbaru dulu
$messages = [];
try {
    $res = $conn->query("
        SELECT hm.id, hm.pesan, hm.status, hm.created_at,
               u.name AS user_name, u.email AS user_email
        FROM help_messages hm
        JOIN users u ON hm.user_id = u.id
        ORDER BY hm.created_at DESC
    ");
    while ($row = $res->fetch_assoc()) {
        $messages[] = $row;
    }
} catch (Throwable $e) {
    error_log('[admin/bantuan] ' . $e->getMessage());
    $error = 'Gagal memuat pesan bantuan. Pastikan migrate_help_messages.sql sudah dijalankan.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesan Bantuan — Smart Clean</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/smartclean/assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<?php include '../includes/icons.php'; ?>
<?php include '../includes/admin_sidebar.php'; ?>

<div class="sc-shell">
<main class="sc-content">

    <div class="dash-header">
        <div>
            <h1>Pesan Bantuan</h1>
            <p class="text-muted">Pesan yang dikirim pelanggan melalui halaman Bantuan</p>
        </div>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <span>Daftar Pesan</span>
            <div class="card-header__actions">
                <span class="text-muted"><?= count($messages) ?> pesan ditemukan</span>
            </div>
        </div>
        <div class="table-wrapper">
            <?php if ($messages): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pelanggan</th>
                        <th>Pesan</th>
                        <th>Waktu</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($messages as $m): ?>
                    <tr>
                        <td>#<?= (int)$m['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($m['user_name']) ?></strong>
                            <span class="cell-sub"><?= htmlspecialchars($m['user_email']) ?></span>
                        </td>
                        <td><?= nl2br(htmlspecialchars($m['pesan'])) ?></td>
                        <td>
                            <?= tglIndo($m['created_at']) ?>
                            <span class="cell-sub"><?= date('H:i', strtotime($m['created_at'])) ?></span>
                        </td>
                        <td>
                            <?php if ($m['status'] === 'baru'): ?>
                            <span class="badge badge-warning">Baru</span>
                            <?php else: ?>
                            <span class="badge badge-success">Dibaca</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($m['status'] === 'baru'): ?>
                            <form method="POST" action="/smartclean/proses/bantuan_status_proses.php" style="margin:0;">
                                <?= csrfInput() ?>
                                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Tandai dibaca</button>
                            </form>
                            <?php else: ?>
                            <span class="cell-empty">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <h3>Belum ada pesan bantuan</h3>
                <p>Pesan dari pelanggan akan muncul di sini.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

</main>
</div>

<script src="/smartclean/assets/js/main.js"></script>
</body>
</html>
