<?php
// Topbar bersama (admin + user). Hanya presentasi — tidak ada logika bisnis.
// Inisial avatar: aman untuk nama satu kata / kosong.
$sc_name  = trim((string)($_SESSION['user_name'] ?? ''));
$sc_parts = preg_split('/\s+/', $sc_name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
// Pakai mbstring bila tersedia; fallback agar tidak fatal jika ekstensi nonaktif.
$sc_up  = function_exists('mb_strtoupper') ? 'mb_strtoupper' : 'strtoupper';
$sc_sub = function_exists('mb_substr')     ? 'mb_substr'     : 'substr';
$sc_initials = '';
if ($sc_parts) {
    $sc_initials = $sc_up($sc_sub($sc_parts[0], 0, 1));
    if (count($sc_parts) > 1) {
        $sc_initials .= $sc_up($sc_sub(end($sc_parts), 0, 1));
    }
}
if ($sc_initials === '') $sc_initials = '?';
$sc_home = (($_SESSION['role'] ?? '') === 'admin')
    ? '/smartclean/admin/dashboard.php'
    : '/smartclean/user/dashboard.php';
?>
<header class="sc-topbar">
    <button type="button" class="sc-topbar__hamburger" id="sc-hamburger" aria-label="Buka menu" aria-controls="sc-sidebar" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>

    <a href="<?= htmlspecialchars($sc_home) ?>" class="sc-topbar__logo">
        <img src="/smartclean/assets/img/logo.png" alt="Shinning Clean">
        <span class="sc-topbar__logo-text">Smart Clean</span>
    </a>

    <div class="sc-topbar__actions">
<?php if (($_SESSION['role'] ?? '') === 'user'): ?>
        <a href="/smartclean/user/profil.php" class="sc-topbar__avatar" title="<?= htmlspecialchars($sc_name) ?>" aria-label="Profil saya"><?= htmlspecialchars($sc_initials) ?></a>
<?php else: ?>
        <div class="sc-topbar__avatar" title="<?= htmlspecialchars($sc_name) ?>"><?= htmlspecialchars($sc_initials) ?></div>
<?php endif; ?>
    </div>
</header>
