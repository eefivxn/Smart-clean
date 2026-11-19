<?php $cur = basename($_SERVER['PHP_SELF']); ?>
<?php include __DIR__ . '/topbar.php'; ?>

<?php
// Badge: jumlah pesan bantuan berstatus 'baru'
$_sc_bantuan_badge = 0;
if (!isset($conn)) { require_once __DIR__ . '/../config/database.php'; }
try {
    $r = $conn->query("SELECT COUNT(*) AS c FROM help_messages WHERE status = 'baru'");
    if ($r) { $_sc_bantuan_badge = (int)$r->fetch_assoc()['c']; }
} catch (Throwable $_e) { /* tabel belum ada: abaikan */ }
?>

<div class="sc-sidebar-overlay" id="sc-sidebar-overlay"></div>
<aside class="sc-sidebar" id="sc-sidebar" aria-label="Navigasi admin">
    <div class="sc-sidebar__label">Panel admin</div>
    <nav class="sc-sidebar__nav">
        <a href="dashboard.php" class="sc-sidebar__item<?= $cur === 'dashboard.php' ? ' active' : '' ?>"<?= $cur === 'dashboard.php' ? ' aria-current="page"' : '' ?>><svg class="icon" aria-hidden="true"><use href="#i-dashboard"/></svg><span>Dashboard</span></a>
        <a href="services.php" class="sc-sidebar__item<?= $cur === 'services.php' ? ' active' : '' ?>"<?= $cur === 'services.php' ? ' aria-current="page"' : '' ?>><svg class="icon" aria-hidden="true"><use href="#i-tag"/></svg><span>Kelola layanan</span></a>
        <a href="orders.php" class="sc-sidebar__item<?= $cur === 'orders.php' ? ' active' : '' ?>"<?= $cur === 'orders.php' ? ' aria-current="page"' : '' ?>><svg class="icon" aria-hidden="true"><use href="#i-list"/></svg><span>Kelola pesanan</span></a>
        <a href="bantuan.php" class="sc-sidebar__item<?= $cur === 'bantuan.php' ? ' active' : '' ?>"<?= $cur === 'bantuan.php' ? ' aria-current="page"' : '' ?>>
            <svg class="icon" aria-hidden="true"><use href="#i-help"/></svg>
            <span>Pesan Bantuan</span>
            <?php if ($_sc_bantuan_badge > 0): ?>
            <span class="badge badge-danger" style="margin-left:auto;font-size:.7rem;padding:.15em .5em;" aria-label="<?= (int)$_sc_bantuan_badge ?> pesan baru"><?= (int)$_sc_bantuan_badge ?></span>
            <?php endif; ?>
        </a>
    </nav>

    <div class="sc-sidebar__footer">
        <nav class="sc-sidebar__nav">
            <a href="/smartclean/proses/logout.php" class="sc-sidebar__item"><svg class="icon" aria-hidden="true"><use href="#i-logout"/></svg><span>Keluar</span></a>
        </nav>
        <div class="sc-sidebar__user">
            <div class="sc-sidebar__user-avatar"><?= htmlspecialchars($sc_initials) ?></div>
            <div class="sc-sidebar__user-info">
                <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
                <span>Administrator</span>
            </div>
        </div>
    </div>
</aside>
