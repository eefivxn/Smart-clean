<?php
$page_title = 'Riwayat Pesanan';
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';
include '../includes/header.php';

$uid = $_SESSION['user_id'];

$success = $error = '';
if (isset($_SESSION['order_success'])) { $success = $_SESSION['order_success']; unset($_SESSION['order_success']); }
if (isset($_SESSION['order_error']))   { $error   = $_SESSION['order_error'];   unset($_SESSION['order_error']); }

$stmt = $conn->prepare("
    SELECT o.*, s.name AS service_name
    FROM orders o
    JOIN services s ON o.service_id = s.id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$stmt->bind_param("i", $uid);
$stmt->execute();
$orders = $stmt->get_result();
$stmt->close();
?>

<div class="dash-header">
    <div>
        <h1>Riwayat Pesanan</h1>
        <p class="text-muted">Semua pesanan yang pernah Anda buat</p>
    </div>
    <div class="dash-header__right">
        <a href="order.php" class="btn btn-primary">Buat Pesanan</a>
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
        <span>Semua Pesanan</span>
        <div class="card-header__actions"><span class="text-muted"><?= (int)$orders->num_rows ?> pesanan</span></div>
    </div>
    <div class="table-wrapper">
        <?php if ($orders->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Layanan</th>
                    <th>Sepatu</th>
                    <th>Tgl Antar</th>
                    <th>Tgl Ambil</th>
                    <th>Total</th>
                    <th>Catatan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($o = $orders->fetch_assoc()): ?>
                <tr>
                    <td>#<?= (int)$o['id'] ?></td>
                    <td><strong><?= htmlspecialchars($o['service_name']) ?></strong></td>
                    <td><?= (int)$o['quantity'] ?> pasang</td>
                    <td><?= tglIndo($o['order_date']) ?></td>
                    <td><?= tglIndo($o['pickup_date']) ?></td>
                    <td><strong>Rp <?= number_format($o['total_price'], 0, ',', '.') ?></strong></td>
                    <td class="cell-notes"><?= $o['notes'] ? nl2br(htmlspecialchars($o['notes'])) : '-' ?></td>
                    <td>
                        <?= statusBadge($o['status']) ?>
                        <?php if ($o['status'] === 'dibatalkan' && !empty($o['cancel_reason'])): ?>
                        <span class="cell-reason">Alasan: <?= htmlspecialchars($o['cancel_reason']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="cell-actions">
                        <?php if ($o['status'] === 'menunggu'): ?>
                        <button type="button" class="btn btn-outline btn-sm" data-cancel-order="<?= (int)$o['id'] ?>">Batalkan</button>
                        <?php else: ?>
                        <span class="cell-empty">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <h3>Belum ada pesanan</h3>
            <p>Pilih layanan, tentukan jumlah pasang, lalu antar sepatumu.</p>
            <a href="order.php" class="btn btn-primary mt-2">Buat pesanan pertama</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/cancel_modal.php'; ?>

<?php include '../includes/footer.php'; ?>
