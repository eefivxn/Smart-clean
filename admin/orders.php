<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$success = $error = '';
if (isset($_SESSION['ord_success'])) { $success = $_SESSION['ord_success']; unset($_SESSION['ord_success']); }
if (isset($_SESSION['ord_error']))   { $error   = $_SESSION['ord_error'];   unset($_SESSION['ord_error']); }

$filter = $_GET['status'] ?? '';
$allowed_filters = ['menunggu','diproses','selesai','dibatalkan'];

if ($filter && in_array($filter, $allowed_filters)) {
    $stmt = $conn->prepare("
        SELECT o.*, u.name AS user_name, u.phone AS user_phone, s.name AS service_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN services s ON o.service_id = s.id
        WHERE o.status = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param("s", $filter);
    $stmt->execute();
    $orders = $stmt->get_result();
    $stmt->close();
} else {
    $orders = $conn->query("
        SELECT o.*, u.name AS user_name, u.phone AS user_phone, s.name AS service_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN services s ON o.service_id = s.id
        ORDER BY o.created_at DESC
    ");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Pesanan — Smart Clean</title>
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
            <h1>Kelola Pesanan</h1>
            <p class="text-muted">Pantau dan perbarui status semua pesanan masuk</p>
        </div>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="filter-chips">
        <a href="orders.php" class="chip<?= !$filter ? ' active' : '' ?>">Semua</a>
        <a href="orders.php?status=menunggu"   class="chip<?= $filter==='menunggu'   ? ' active' : '' ?>">Menunggu</a>
        <a href="orders.php?status=diproses"   class="chip<?= $filter==='diproses'   ? ' active' : '' ?>">Diproses</a>
        <a href="orders.php?status=selesai"    class="chip<?= $filter==='selesai'    ? ' active' : '' ?>">Selesai</a>
        <a href="orders.php?status=dibatalkan" class="chip<?= $filter==='dibatalkan' ? ' active' : '' ?>">Dibatalkan</a>
    </div>

    <div class="card">
        <div class="card-header">
            <span>Daftar Pesanan</span>
            <div class="card-header__actions">
                <span class="text-muted"><?= (int)$orders->num_rows ?> pesanan ditemukan</span>
            </div>
        </div>
        <div class="table-wrapper">
            <?php if ($orders->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Pelanggan</th><th>Layanan</th><th>Sepatu</th>
                        <th>Tgl Antar</th><th>Tgl Ambil</th><th>Total</th>
                        <th>Status</th><th>Ubah Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($o = $orders->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= (int)$o['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($o['user_name']) ?></strong>
                            <?php if ($o['user_phone']): ?>
                            <span class="cell-sub"><?= htmlspecialchars($o['user_phone']) ?></span>
                            <?php endif; ?>
                            <?php if ($o['notes']): ?>
                            <span class="cell-note" title="<?= htmlspecialchars($o['notes']) ?>">Ada catatan</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($o['service_name']) ?></td>
                        <td><?= (int)$o['quantity'] ?> pasang</td>
                        <td><?= tglIndo($o['order_date']) ?></td>
                        <td><?= tglIndo($o['pickup_date']) ?></td>
                        <td><strong>Rp <?= number_format($o['total_price'], 0, ',', '.') ?></strong></td>
                        <td>
                            <?= statusBadge($o['status']) ?>
                            <?php if ($o['status'] === 'dibatalkan' && !empty($o['cancelled_by'])): ?>
                            <span class="cell-reason">Dibatalkan oleh <?= $o['cancelled_by'] === 'admin' ? 'Admin' : 'Pelanggan' ?><?php if (!empty($o['cancelled_at'])): ?> · <?= tglIndo($o['cancelled_at']) ?>, <?= date('H:i', strtotime($o['cancelled_at'])) ?><?php endif; ?></span>
                            <?php if (!empty($o['cancel_reason'])): ?>
                            <span class="cell-reason">Alasan: <?= htmlspecialchars($o['cancel_reason']) ?></span>
                            <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="/smartclean/proses/status_proses.php">
                                <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                <div class="inline-form">
                                    <select name="status" class="form-control select-inline">
                                        <option value="menunggu"   <?= $o['status']==='menunggu'   ? 'selected':'' ?>>Menunggu</option>
                                        <option value="diproses"   <?= $o['status']==='diproses'   ? 'selected':'' ?>>Diproses</option>
                                        <option value="selesai"    <?= $o['status']==='selesai'    ? 'selected':'' ?>>Selesai</option>
                                        <option value="dibatalkan" <?= $o['status']==='dibatalkan' ? 'selected':'' ?>>Dibatalkan</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm" aria-label="Simpan status">
                                        <svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>
                                    </button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <h3>Tidak ada pesanan<?= $filter ? ' dengan status <strong>' . htmlspecialchars($filter) . '</strong>' : '' ?></h3>
                <?php if ($filter): ?><a href="orders.php" class="btn btn-outline mt-2">Lihat Semua</a><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

</main>
</div>

<script src="/smartclean/assets/js/main.js"></script>
</body>
</html>
