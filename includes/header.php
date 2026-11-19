<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?? 'Smart Clean' ?> — Shinning Clean</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/smartclean/assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<?php include __DIR__ . '/icons.php'; ?>
<?php include __DIR__ . '/topbar.php'; ?>

<div class="sc-sidebar-overlay" id="sc-sidebar-overlay"></div>
<aside class="sc-sidebar" id="sc-sidebar" aria-label="Navigasi utama">
<?php
$nav = [
    'dashboard.php' => ['Beranda', 'i-home'],
    'services.php'  => ['Layanan', 'i-tag'],
    'order.php'     => ['Pesan',   'i-plus'],
    'history.php'   => ['Riwayat', 'i-list'],
    'bantuan.php'   => ['Bantuan', 'i-help'],
    'profil.php'    => ['Profil',  'i-user'],
];
?>
    <div class="sc-sidebar__label">Menu</div>
    <nav class="sc-sidebar__nav">
<?php foreach ($nav as $file => [$label, $icon]): $on = ($current_page === $file); ?>
        <a href="/smartclean/user/<?= $file ?>" class="sc-sidebar__item<?= $on ? ' active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
            <svg class="icon" aria-hidden="true"><use href="#<?= $icon ?>"/></svg><span><?= $label ?></span>
        </a>
<?php endforeach; ?>
    </nav>

    <div class="sc-sidebar__footer">
        <nav class="sc-sidebar__nav">
            <a href="/smartclean/proses/logout.php" class="sc-sidebar__item">
                <svg class="icon" aria-hidden="true"><use href="#i-logout"/></svg><span>Keluar</span>
            </a>
        </nav>
        <div class="sc-sidebar__user">
            <div class="sc-sidebar__user-avatar"><?= htmlspecialchars($sc_initials) ?></div>
            <div class="sc-sidebar__user-info">
                <strong><?= htmlspecialchars($sc_name) ?></strong>
                <span>Pelanggan</span>
            </div>
        </div>
    </div>
</aside>

<div class="sc-shell">
<main class="sc-content">
