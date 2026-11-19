<?php
$page_title = 'Layanan';
require_once '../includes/auth.php';
requireLogin();
require_once '../config/database.php';
include '../includes/header.php';

// ── Search & Filter: capture and sanitise inputs ────────────────
$search_keyword = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
$sort_option    = (isset($_GET['sort']) && is_string($_GET['sort'])) ? $_GET['sort'] : 'price_asc';
$search_error   = '';

// Batas panjang keyword (kolom name = VARCHAR(100))
$kw_len = function_exists('mb_strlen') ? mb_strlen($search_keyword, 'UTF-8') : strlen($search_keyword);
if ($kw_len > 100) {
    $search_error   = 'Kata kunci maksimal 100 karakter.';
    $search_keyword = '';
}

// ── Build query with prepared statement (prevents SQL injection) ─
$allowed_sorts = [
    'price_asc'  => 'price ASC',
    'price_desc' => 'price DESC',
    'name_asc'   => 'name ASC',
    'name_desc'  => 'name DESC',
    'duration'   => 'duration_days ASC',
];
$order_clause = $allowed_sorts[$sort_option] ?? 'price ASC';

if ($search_keyword !== '') {
    // Escape LIKE wildcards agar %, _ cocok secara literal
    $esc  = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search_keyword);
    $like = '%' . $esc . '%';
    $sql  = "SELECT * FROM services WHERE is_active = 1 AND name LIKE ? ESCAPE '!' ORDER BY $order_clause";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $like);
} else {
    $sql  = "SELECT * FROM services WHERE is_active = 1 ORDER BY $order_clause";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<div class="dash-header">
    <div>
        <h1>Layanan</h1>
        <p class="text-muted">Pilih layanan yang sesuai untuk sepatu Anda</p>
    </div>
</div>

<!-- ── Search & Filter Bar ───────────────────────────────────── -->
<form method="GET" action="" class="service-filter-bar" id="service-filter-form">
    <div class="service-filter-bar__search">
        <svg class="icon service-filter-bar__icon" aria-hidden="true"><use href="#i-search"/></svg>
        <input
            type="text"
            name="q"
            id="search-service"
            class="form-control service-filter-bar__input"
            placeholder="Cari layanan, mis. &quot;Deep Clean&quot;…"
            value="<?= htmlspecialchars($search_keyword, ENT_QUOTES, 'UTF-8') ?>"
            autocomplete="off"
            maxlength="100"
        >
        <?php if ($search_keyword !== ''): ?>
        <a href="services.php" class="service-filter-bar__clear" aria-label="Hapus pencarian" title="Hapus pencarian">&times;</a>
        <?php endif; ?>
    </div>
    <div class="service-filter-bar__sort">
        <label for="sort-service" class="sr-only">Urutkan</label>
        <select name="sort" id="sort-service" class="form-control" onchange="this.form.submit()">
            <option value="price_asc"  <?= $sort_option === 'price_asc'  ? 'selected' : '' ?>>Harga: Terendah</option>
            <option value="price_desc" <?= $sort_option === 'price_desc' ? 'selected' : '' ?>>Harga: Tertinggi</option>
            <option value="name_asc"   <?= $sort_option === 'name_asc'   ? 'selected' : '' ?>>Nama: A — Z</option>
            <option value="name_desc"  <?= $sort_option === 'name_desc'  ? 'selected' : '' ?>>Nama: Z — A</option>
            <option value="duration"   <?= $sort_option === 'duration'   ? 'selected' : '' ?>>Durasi: Tercepat</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary service-filter-bar__btn">
        <svg class="icon" aria-hidden="true"><use href="#i-search"/></svg>
        Cari
    </button>
</form>

<?php if ($search_keyword !== ''): ?>
<p class="service-result-info">
    Menampilkan <strong><?= $result->num_rows ?></strong> hasil untuk
    "<em><?= htmlspecialchars($search_keyword, ENT_QUOTES, 'UTF-8') ?></em>"
</p>
<?php endif; ?>

<?php if ($search_error !== ''): ?>
<div class="alert alert-danger" role="alert"><?= htmlspecialchars($search_error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($result->num_rows === 0): ?>
<div class="card">
    <div class="empty-state">
        <svg class="icon" aria-hidden="true" style="width:40px;height:40px;stroke:#c4c4c4;fill:none;margin:0 auto 16px;display:block"><use href="#i-search"/></svg>
        <h3>Layanan tidak ditemukan</h3>
        <p>Maaf, tidak ada layanan yang cocok dengan pencarian Anda.<?php if ($search_keyword !== ''): ?><br><a href="services.php">Lihat semua layanan</a><?php endif; ?></p>
    </div>
</div>
<?php else: ?>
<div class="service-grid">
    <?php while ($s = $result->fetch_assoc()): ?>
    <div class="service-card">
        <h3><?= htmlspecialchars($s['name']) ?></h3>
        <p><?= htmlspecialchars($s['description']) ?></p>
        <div class="service-price">
            Rp <?= number_format($s['price'], 0, ',', '.') ?>
            <span class="service-unit">/ pasang</span>
        </div>
        <div class="service-duration">
            <svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>
            Selesai dalam <?= (int)$s['duration_days'] ?> hari
        </div>
        <a href="order.php?service_id=<?= (int)$s['id'] ?>" class="btn btn-primary btn-block">Pesan Sekarang</a>
    </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<?php
$stmt->close();
include '../includes/footer.php';
?>