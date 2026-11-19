<?php
$page_title = 'Dashboard';
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';
include '../includes/header.php';

$uid = $_SESSION['user_id'];

$stats = [];
foreach (['menunggu','diproses','selesai'] as $s) {
    $r = $conn->prepare("SELECT COUNT(*) AS c FROM orders WHERE user_id=? AND status=?");
    $r->bind_param("is", $uid, $s);
    $r->execute();
    $stats[$s] = $r->get_result()->fetch_assoc()['c'];
    $r->close();
}

$recent = $conn->prepare("
    SELECT o.*, s.name AS service_name
    FROM orders o
    JOIN services s ON o.service_id = s.id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC LIMIT 5
");
$recent->bind_param("i", $uid);
$recent->execute();
$orders = $recent->get_result();
$recent->close();

$error = $success = '';
if (isset($_SESSION['order_error']))   { $error   = $_SESSION['order_error'];   unset($_SESSION['order_error']); }
if (isset($_SESSION['order_success'])) { $success = $_SESSION['order_success']; unset($_SESSION['order_success']); }
?>

<div class="dash-header">
    <div>
        <h1>Halo, <?= htmlspecialchars($_SESSION['user_name']) ?></h1>
        <p class="text-muted">Selamat datang di Smart Clean — Shinning Clean</p>
    </div>
    <div class="dash-header__right">
        <a href="order.php" class="btn btn-primary">Buat Pesanan</a>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="card-grid card-grid-3 mb-3">
    <div class="kpi-card">
        <span class="kpi-card__label">Menunggu</span>
        <span class="kpi-card__value"><?= (int)$stats['menunggu'] ?></span>
        <span class="kpi-card__note">Belum diproses admin</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-card__label">Diproses</span>
        <span class="kpi-card__value"><?= (int)$stats['diproses'] ?></span>
        <span class="kpi-card__note">Sedang dikerjakan</span>
    </div>
    <div class="kpi-card">
        <span class="kpi-card__label">Selesai</span>
        <span class="kpi-card__value"><?= (int)$stats['selesai'] ?></span>
        <span class="kpi-card__note">Siap diambil atau sudah diterima</span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>Pesanan Terbaru</span>
        <div class="card-header__actions"><a href="history.php" class="btn btn-outline btn-sm">Lihat Semua</a></div>
    </div>
    <div class="table-wrapper">
        <?php if ($orders->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Layanan</th>
                    <th>Sepatu</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($o = $orders->fetch_assoc()): ?>
                <tr>
                    <td>#<?= (int)$o['id'] ?></td>
                    <td><?= htmlspecialchars($o['service_name']) ?></td>
                    <td><?= (int)$o['quantity'] ?> pasang</td>
                    <td><?= tglIndo($o['order_date']) ?></td>
                    <td><strong>Rp <?= number_format($o['total_price'], 0, ',', '.') ?></strong></td>
                    <td><?= statusBadge($o['status']) ?></td>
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
