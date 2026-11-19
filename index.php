<?php
session_start();
if (isset($_SESSION['user_id'])) {
    $redirect = $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php';
    header("Location: $redirect"); exit;
}

// Daftar layanan untuk landing page. Jika database tidak tersedia, bagian layanan disembunyikan.
$landing_services = [];
try {
    require_once 'config/database.php';
    $res = $conn->query("SELECT name, description, price, duration_days FROM services WHERE is_active = 1 ORDER BY price ASC LIMIT 6");
    while ($row = $res->fetch_assoc()) { $landing_services[] = $row; }
} catch (Throwable $e) {
    $landing_services = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Smart Clean — Shinning Clean</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/smartclean/assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="landing-shell">

    <header class="landing-topbar">
        <a href="index.php" class="landing-topbar__logo">
            <img src="/smartclean/assets/img/logo.png" alt="Smart Clean" onerror="this.style.display='none'">
            <span>Smart Clean</span>
        </a>
        <nav class="landing-topbar__nav" aria-label="Navigasi utama">
            <a href="login.php">Masuk</a>
            <a href="register.php" class="btn btn-outline btn-sm">Daftar Gratis</a>
        </nav>
    </header>

    <main>
        <section class="hero-section">
            <div class="hero-section__inner">
                <div class="hero-panel">
                    <?php $bubble_count = 22; include __DIR__ . '/includes/bubbles.php'; ?>
                    <div class="hero-content">
                        <span class="hero-pill">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                            Smart Clean
                        </span>
                        <h1 class="hero-title">Layanan Profesional.</h1>
                        <p class="hero-desc">Sepatu bersih, hati senang.</p>
                        <div class="hero-cta">
                            <a href="register.php" class="hero-btn hero-btn--primary">
                                Mulai Sekarang
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </a>
                            <a href="login.php" class="hero-btn hero-btn--outline">Sudah Punya Akun</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="landing-benefits">
            <h2>Mengapa Memilih Shinning Clean?</h2>
            <p class="landing-benefits__sub">Kepercayaan Anda adalah prioritas utama kami</p>
            <div class="landing-benefits-grid">
                <div class="benefit-card">
                    <div class="benefit-card__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg></div>
                    <h3>Produk Premium</h3>
                    <p>Menggunakan bahan pembersih khusus sepatu yang aman dan teruji</p>
                </div>
                <div class="benefit-card">
                    <div class="benefit-card__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
                    <h3>Proses Cepat</h3>
                    <p>Selesai dalam 2–7 hari sesuai jenis layanan yang dipilih</p>
                </div>
                <div class="benefit-card">
                    <div class="benefit-card__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
                    <h3>Tracking Pesanan</h3>
                    <p>Pantau status pesanan Anda secara real-time kapan saja</p>
                </div>
                <div class="benefit-card">
                    <div class="benefit-card__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg></div>
                    <h3>Garansi Kepuasan</h3>
                    <p>Tidak puas? Kami akan bersihkan ulang secara gratis</p>
                </div>
            </div>
        </section>

        <?php if ($landing_services): ?>
        <section class="landing-services">
            <h2>Layanan Kami</h2>
            <div class="landing-services-grid">
                <?php foreach ($landing_services as $s): ?>
                <div class="service-card">
                    <h3><?= htmlspecialchars($s['name']) ?></h3>
                    <p><?= htmlspecialchars($s['description']) ?></p>
                    <div class="service-price">
                        Rp <?= number_format($s['price'], 0, ',', '.') ?>
                        <span class="service-unit">/ pasang</span>
                    </div>
                    <div class="service-duration">
                        <svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        Selesai dalam <?= (int)$s['duration_days'] ?> hari
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="landing-services-cta">
                <a href="register.php" class="btn btn-primary btn-lg">Daftar untuk Memesan</a>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <footer class="site-footer">
        <p>© <?= date('Y') ?> <strong>Shinning Clean</strong> — Smart Clean System. All rights reserved.</p>
    </footer>

</div>
<script src="assets/js/main.js"></script>
</body>
</html>
