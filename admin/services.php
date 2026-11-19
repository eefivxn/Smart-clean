<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$error = $success = '';
if (isset($_SESSION['svc_error']))   { $error   = $_SESSION['svc_error'];   unset($_SESSION['svc_error']); }
if (isset($_SESSION['svc_success'])) { $success = $_SESSION['svc_success']; unset($_SESSION['svc_success']); }

$edit_data = null;
if (isset($_GET['edit'])) {
    $s = $conn->prepare("SELECT * FROM services WHERE id = ?");
    $s->bind_param("i", $_GET['edit']);
    $s->execute();
    $edit_data = $s->get_result()->fetch_assoc();
    $s->close();
}

$services = $conn->query("SELECT * FROM services ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Layanan — Smart Clean</title>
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
            <h1>Kelola Layanan</h1>
            <p class="text-muted">Tambah, edit, dan hapus layanan cuci sepatu</p>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card-grid card-grid-1-2 card-grid--start">

        <div class="card">
            <div class="card-header">
                <?php if ($edit_data): ?>
                <svg class="icon" aria-hidden="true"><use href="#i-edit"/></svg> <span>Edit Layanan</span>
                <?php else: ?>
                <svg class="icon" aria-hidden="true"><use href="#i-plus"/></svg> <span>Tambah Layanan</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="POST" action="/smartclean/proses/servis_proses.php">
                    <?php if ($edit_data): ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= (int)$edit_data['id'] ?>">
                    <?php else: ?>
                    <input type="hidden" name="action" value="add">
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label" for="svc-name">Nama Layanan</label>
                        <input type="text" id="svc-name" name="name" class="form-control"
                               value="<?= htmlspecialchars($edit_data['name'] ?? '') ?>"
                               placeholder="Contoh: Deep Clean" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="svc-desc">Deskripsi</label>
                        <textarea id="svc-desc" name="description" class="form-control"
                                  placeholder="Deskripsi layanan..."><?= htmlspecialchars($edit_data['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="svc-price">Harga (Rp)</label>
                        <input type="number" id="svc-price" name="price" class="form-control"
                               value="<?= htmlspecialchars((string)($edit_data['price'] ?? '')) ?>"
                               min="1000" placeholder="Contoh: 45000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="svc-dur">Estimasi Selesai (hari)</label>
                        <input type="number" id="svc-dur" name="duration_days" class="form-control"
                               value="<?= (int)($edit_data['duration_days'] ?? 3) ?>"
                               min="1" max="30" required>
                    </div>
                    <?php if ($edit_data): ?>
                    <div class="form-group">
                        <label class="form-label" for="svc-status">Status Layanan</label>
                        <select id="svc-status" name="is_active" class="form-control">
                            <option value="1" <?= ($edit_data['is_active'] ?? 1) ? 'selected' : '' ?>>Aktif</option>
                            <option value="0" <?= !($edit_data['is_active'] ?? 1) ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex gap-1">
                        <button type="submit" class="btn btn-primary">
                            <svg class="icon" aria-hidden="true"><use href="#i-<?= $edit_data ? 'check' : 'plus' ?>"/></svg>
                            <?= $edit_data ? 'Simpan Perubahan' : 'Tambah Layanan' ?>
                        </button>
                        <?php if ($edit_data): ?>
                        <a href="services.php" class="btn btn-outline">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <svg class="icon" aria-hidden="true"><use href="#i-list"/></svg>
                <span>Semua Layanan (<?= (int)$services->num_rows ?>)</span>
            </div>
            <div class="table-wrapper">
                <?php if ($services->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr><th>#</th><th>Nama Layanan</th><th>Harga</th><th>Estimasi</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php $n = 1; while ($s = $services->fetch_assoc()): ?>
                        <tr>
                            <td><?= $n++ ?></td>
                            <td>
                                <strong><?= htmlspecialchars($s['name']) ?></strong>
                                <?php if ($s['description']): ?>
                                <span class="cell-sub"><?= htmlspecialchars(mb_substr($s['description'], 0, 40)) ?>...</span>
                                <?php endif; ?>
                            </td>
                            <td>Rp <?= number_format($s['price'], 0, ',', '.') ?></td>
                            <td><?= (int)$s['duration_days'] ?> hari</td>
                            <td>
                                <?php if ($s['is_active']): ?>
                                <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                <span class="badge badge-danger">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-actions">
                                <a href="services.php?edit=<?= (int)$s['id'] ?>" class="btn btn-warning btn-sm">
                                    <svg class="icon" aria-hidden="true"><use href="#i-edit"/></svg> Edit
                                </a>
                                <a href="/smartclean/proses/servis_proses.php?action=delete&id=<?= (int)$s['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   data-confirm="Yakin ingin menghapus layanan '<?= htmlspecialchars($s['name']) ?>'?">
                                    <svg class="icon" aria-hidden="true"><use href="#i-trash"/></svg> Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <h3>Belum ada layanan</h3>
                    <p>Tambahkan layanan pertama menggunakan form di samping.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</main>
</div>

<script src="/smartclean/assets/js/main.js"></script>
</body>
</html>
