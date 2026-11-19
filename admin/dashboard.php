<?php
require_once '../includes/auth.php';
requireAdmin();
require_once '../config/database.php';

$total_orders   = $conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'];
$total_users    = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='user'")->fetch_assoc()['c'];
$total_services = $conn->query("SELECT COUNT(*) AS c FROM services WHERE is_active=1")->fetch_assoc()['c'];
$total_revenue  = $conn->query("SELECT COALESCE(SUM(total_price),0) AS c FROM orders WHERE status='selesai'")->fetch_assoc()['c'];

$new_help_messages = 0;
try {
    $r = $conn->query("SELECT COUNT(*) AS c FROM help_messages WHERE status = 'baru'");
    if ($r) { $new_help_messages = (int)$r->fetch_assoc()['c']; }
} catch (Throwable $e) { /* tabel belum ada */ }

$stats_status = [];
foreach (['menunggu','diproses','selesai','dibatalkan'] as $s) {
    $r = $conn->prepare("SELECT COUNT(*) AS c FROM orders WHERE status = ?");
    $r->bind_param("s", $s);
    $r->execute();
    $stats_status[$s] = $r->get_result()->fetch_assoc()['c'];
    $r->close();
}

$recent = $conn->query("
    SELECT o.*, u.name AS user_name, s.name AS service_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN services s ON o.service_id = s.id
    ORDER BY o.created_at DESC LIMIT 8
");

$success = '';
if (isset($_SESSION['ord_success'])) { $success = $_SESSION['ord_success']; unset($_SESSION['ord_success']); }



// Rentang waktu: whitelist, nilai lain jatuh ke default '7d'.
$allowed_ranges = ['today', '7d', '30d', '90d'];
$range = $_GET['range'] ?? '7d';
if (!is_string($range) || !in_array($range, $allowed_ranges, true)) {
    $range = '7d';
}
$range_days  = ['today' => 1, '7d' => 7, '30d' => 30, '90d' => 90][$range];
$granularity = ($range === 'today') ? 'hour' : 'day';

// "Hari ini" mengikuti jam server database agar konsisten dengan kolom created_at.
$anchor    = $conn->query("SELECT CURDATE() AS d")->fetch_assoc()['d'];
$utc       = new DateTimeZone('UTC'); // hanya untuk aritmetika tanggal
$cur_end   = (new DateTimeImmutable($anchor . ' 00:00:00', $utc))->modify('+1 day');
$cur_start = $cur_end->modify('-' . $range_days . ' days');
$prev_end  = $cur_start;
$prev_start = $prev_end->modify('-' . $range_days . ' days');

$bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

function dash_fmt(DateTimeImmutable $d): string { return $d->format('Y-m-d H:i:s'); }
function dash_short(DateTimeImmutable $d, array $bulan): string {
    return (int)$d->format('j') . ' ' . $bulan[(int)$d->format('n') - 1];
}

/** Pesanan / selesai / pendapatan per jam atau per hari. */
function dash_series(mysqli $conn, DateTimeImmutable $start, DateTimeImmutable $end, string $by): array {
    $bucket = ($by === 'hour') ? 'HOUR(created_at)' : 'DATE(created_at)';
    $stmt = $conn->prepare("
        SELECT $bucket AS b,
               COUNT(*) AS orders,
               SUM(status = 'selesai') AS done,
               COALESCE(SUM(CASE WHEN status = 'selesai' THEN total_price ELSE 0 END), 0) AS revenue
        FROM orders
        WHERE created_at >= ? AND created_at < ?
        GROUP BY b
    ");
    $a = dash_fmt($start); $z = dash_fmt($end);
    $stmt->bind_param('ss', $a, $z);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[(string)$r['b']] = ['orders' => (int)$r['orders'], 'done' => (int)$r['done'], 'revenue' => (float)$r['revenue']];
    }
    $stmt->close();
    return $rows;
}

/** Isi bucket kosong dengan 0 dan hitung AOV + tingkat penyelesaian. */
function dash_fill(array $rows, DateTimeImmutable $start, int $days, string $by): array {
    $out = ['orders' => [], 'done' => [], 'revenue' => [], 'aov' => [], 'completion' => []];
    $n = ($by === 'hour') ? 24 : $days;
    for ($i = 0; $i < $n; $i++) {
        $key = ($by === 'hour') ? (string)$i : $start->modify('+' . $i . ' days')->format('Y-m-d');
        $row = $rows[$key] ?? ['orders' => 0, 'done' => 0, 'revenue' => 0.0];
        $out['orders'][]     = $row['orders'];
        $out['done'][]       = $row['done'];
        $out['revenue'][]    = $row['revenue'];
        $out['aov'][]        = $row['done'] > 0 ? round($row['revenue'] / $row['done']) : 0;
        $out['completion'][] = $row['orders'] > 0 ? round($row['done'] / $row['orders'] * 100, 1) : 0;
    }
    return $out;
}

function dash_labels(DateTimeImmutable $start, int $days, string $by, array $bulan): array {
    $labels = [];
    if ($by === 'hour') {
        for ($i = 0; $i < 24; $i++) { $labels[] = sprintf('%02d:00', $i); }
    } else {
        for ($i = 0; $i < $days; $i++) { $labels[] = dash_short($start->modify('+' . $i . ' days'), $bulan); }
    }
    return $labels;
}

/** Jumlah & nilai pesanan per status dalam satu periode. */
function dash_status(mysqli $conn, DateTimeImmutable $start, DateTimeImmutable $end): array {
    $out = [];
    foreach (['menunggu', 'diproses', 'selesai', 'dibatalkan'] as $s) { $out[$s] = ['count' => 0, 'sum' => 0.0]; }
    $stmt = $conn->prepare("
        SELECT status, COUNT(*) AS c, COALESCE(SUM(total_price), 0) AS s
        FROM orders WHERE created_at >= ? AND created_at < ? GROUP BY status
    ");
    $a = dash_fmt($start); $z = dash_fmt($end);
    $stmt->bind_param('ss', $a, $z);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        if (isset($out[$r['status']])) { $out[$r['status']] = ['count' => (int)$r['c'], 'sum' => (float)$r['s']]; }
    }
    $stmt->close();
    return $out;
}

/** Pelanggan yang memesan pada periode, dan berapa yang sudah pernah memesan sebelum periode. */
function dash_returning(mysqli $conn, DateTimeImmutable $start, DateTimeImmutable $end): array {
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total, COALESCE(SUM(t.had_prev), 0) AS ret FROM (
            SELECT o.user_id,
                   MAX(EXISTS(SELECT 1 FROM orders p WHERE p.user_id = o.user_id AND p.created_at < ?)) AS had_prev
            FROM orders o
            WHERE o.created_at >= ? AND o.created_at < ?
            GROUP BY o.user_id
        ) t
    ");
    $a = dash_fmt($start); $z = dash_fmt($end);
    $stmt->bind_param('sss', $a, $a, $z);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $total = (int)$r['total'];
    return ['total' => $total, 'returning' => (int)$r['ret'], 'rate' => $total > 0 ? round($r['ret'] / $total * 100, 1) : 0.0];
}

function dash_change_pct($cur, $prev): array {
    if ($prev == 0 && $cur == 0) return ['neutral', '—'];
    if ($prev == 0)              return ['up', '▲ Baru'];
    $pct = (int)round(($cur - $prev) / $prev * 100);
    if ($pct === 0)  return ['neutral', '—'];
    return $pct > 0 ? ['up', '▲ ' . $pct . '%'] : ['down', '▼ ' . abs($pct) . '%'];
}
function dash_change_pp($cur, $prev): array {
    $diff = round($cur - $prev, 1);
    if ($diff == 0) return ['neutral', '—'];
    $txt = rtrim(rtrim(number_format(abs($diff), 1, ',', '.'), '0'), ',') . ' poin';
    return $diff > 0 ? ['up', '▲ ' . $txt] : ['down', '▼ ' . $txt];
}
function dash_rp($v): string { return 'Rp ' . number_format((float)$v, 0, ',', '.'); }

// Deret waktu periode ini vs periode sebelumnya
$cur  = dash_fill(dash_series($conn, $cur_start,  $cur_end,  $granularity), $cur_start,  $range_days, $granularity);
$prev = dash_fill(dash_series($conn, $prev_start, $prev_end, $granularity), $prev_start, $range_days, $granularity);
$labels      = dash_labels($cur_start,  $range_days, $granularity, $bulan);
$prev_labels = dash_labels($prev_start, $range_days, $granularity, $bulan);

// Total per periode
$sum = function (array $a) { return array_sum($a); };
$k_orders      = $sum($cur['orders']);   $p_orders  = $sum($prev['orders']);
$k_done        = $sum($cur['done']);     $p_done    = $sum($prev['done']);
$k_revenue     = $sum($cur['revenue']);  $p_revenue = $sum($prev['revenue']);
$k_aov         = $k_done > 0 ? $k_revenue / $k_done : 0;
$p_aov         = $p_done > 0 ? $p_revenue / $p_done : 0;
$k_completion  = $k_orders > 0 ? $k_done / $k_orders * 100 : 0;
$p_completion  = $p_orders > 0 ? $p_done / $p_orders * 100 : 0;

$ret_cur  = dash_returning($conn, $cur_start,  $cur_end);
$ret_prev = dash_returning($conn, $prev_start, $prev_end);

$st = dash_status($conn, $cur_start, $cur_end);
$st_total      = $st['menunggu']['count'] + $st['diproses']['count'] + $st['selesai']['count'] + $st['dibatalkan']['count'];
$st_processed  = $st['diproses']['count'] + $st['selesai']['count'];
$funnel = [
    ['Semua pesanan', $st_total],
    ['Diproses',      $st_processed],
    ['Selesai',       $st['selesai']['count']],
];
$rev_total_value = $st['menunggu']['sum'] + $st['diproses']['sum'] + $st['selesai']['sum'] + $st['dibatalkan']['sum'];
$rev_in_progress = $st['menunggu']['sum'] + $st['diproses']['sum'];

// Metode pembayaran (periode ini)
$pay_labels = ['qris' => 'QRIS', 'cod' => 'COD'];
$pay_counts = array_fill_keys(array_keys($pay_labels), 0);
try {
    $stmt = $conn->prepare("
        SELECT payment_method, COUNT(*) AS c FROM orders
        WHERE created_at >= ? AND created_at < ? GROUP BY payment_method
    ");
    $a = dash_fmt($cur_start); $z = dash_fmt($cur_end);
    $stmt->bind_param('ss', $a, $z);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        if (isset($pay_counts[$r['payment_method']])) { $pay_counts[$r['payment_method']] = (int)$r['c']; }
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    // Kolom payment_method belum ada di database ini: donut tampil kosong, halaman tetap jalan.
}

// Layanan terlaris (tanpa pesanan dibatalkan) + pembanding periode sebelumnya
$top_services = [];
$stmt = $conn->prepare("
    SELECT s.id, s.name, COUNT(*) AS c
    FROM orders o JOIN services s ON o.service_id = s.id
    WHERE o.created_at >= ? AND o.created_at < ? AND o.status <> 'dibatalkan'
    GROUP BY s.id, s.name
    ORDER BY c DESC, s.name ASC
    LIMIT 5
");
$a = dash_fmt($cur_start); $z = dash_fmt($cur_end);
$stmt->bind_param('ss', $a, $z);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $top_services[] = ['id' => (int)$r['id'], 'name' => $r['name'], 'cur' => (int)$r['c'], 'prev' => 0]; }
$stmt->close();

$prev_service_counts = [];
$stmt = $conn->prepare("
    SELECT service_id, COUNT(*) AS c FROM orders
    WHERE created_at >= ? AND created_at < ? AND status <> 'dibatalkan'
    GROUP BY service_id
");
$a = dash_fmt($prev_start); $z = dash_fmt($prev_end);
$stmt->bind_param('ss', $a, $z);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $prev_service_counts[(int)$r['service_id']] = (int)$r['c']; }
$stmt->close();
foreach ($top_services as $i => $row) { $top_services[$i]['prev'] = $prev_service_counts[$row['id']] ?? 0; }
$svc_max = 1;
foreach ($top_services as $row) { $svc_max = max($svc_max, $row['cur'], $row['prev']); }

// Pelanggan teratas (jumlah pesanan, tanpa yang dibatalkan)
$top_customers = [];
$stmt = $conn->prepare("
    SELECT u.name, COUNT(*) AS c
    FROM orders o JOIN users u ON o.user_id = u.id
    WHERE o.created_at >= ? AND o.created_at < ? AND o.status <> 'dibatalkan'
    GROUP BY u.id, u.name
    ORDER BY c DESC, u.name ASC
    LIMIT 5
");
$a = dash_fmt($cur_start); $z = dash_fmt($cur_end);
$stmt->bind_param('ss', $a, $z);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) { $top_customers[] = ['name' => $r['name'], 'c' => (int)$r['c']]; }
$stmt->close();
$cus_max = 1;
foreach ($top_customers as $row) { $cus_max = max($cus_max, $row['c']); }

// Teks periode
$cur_last  = $cur_end->modify('-1 day');
$prev_last = $prev_end->modify('-1 day');
if ($range === 'today') {
    $period_text  = dash_short($cur_last, $bulan) . ' ' . $cur_last->format('Y');
    $compare_text = 'kemarin (' . dash_short($prev_last, $bulan) . ')';
} else {
    $period_text  = dash_short($cur_start, $bulan) . ' – ' . dash_short($cur_last, $bulan) . ' ' . $cur_last->format('Y');
    $compare_text = dash_short($prev_start, $bulan) . ' – ' . dash_short($prev_last, $bulan);
}

// Data untuk Chart.js (hanya angka & label ASCII; dibaca assets/js/dashboard.js)
$dash_data = [
    'range'      => $range,
    'by'         => $granularity,
    'labels'     => $labels,
    'prevLabels' => $prev_labels,
    'cur'        => $cur,
    'prev'       => $prev,
    'payment'    => ['labels' => array_values($pay_labels), 'values' => array_values($pay_counts)],
];
$dash_json = json_encode($dash_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';

$ch_orders = dash_change_pct($k_orders, $p_orders);
$ch_done   = dash_change_pct($k_done, $p_done);
$ch_rev    = dash_change_pct($k_revenue, $p_revenue);
$ch_ret    = dash_change_pp($ret_cur['rate'], $ret_prev['rate']);
$ch_aov    = dash_change_pct($k_aov, $p_aov);
$ch_comp   = dash_change_pp($k_completion, $p_completion);
$range_chips = ['today' => 'Hari ini', '7d' => '7 hari', '30d' => '30 hari', '90d' => '90 hari'];
$cal_icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Smart Clean</title>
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
            <h1>Dashboard</h1>
            <p class="text-muted">Periode: <?= htmlspecialchars($period_text) ?></p>
            <p class="dash-sub-totals">
                Semua waktu: <?= (int)$total_orders ?> pesanan ·
                <?= htmlspecialchars(dash_rp($total_revenue)) ?> pendapatan ·
                <?= (int)$total_users ?> pelanggan ·
                <?= (int)$total_services ?> layanan aktif
            </p>
        </div>
        <div class="dash-header__right">
            <label class="auto-refresh-label"><input type="checkbox" id="autoRefreshChk"> Refresh otomatis</label>
        </div>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;gap:var(--sp-4);padding:14px var(--sp-5);">
            <div style="display:flex;align-items:center;gap:var(--sp-3);">
                <svg class="icon" aria-hidden="true" style="width:22px;height:22px;color:var(--color-primary);flex-shrink:0;"><use href="#i-help"/></svg>
                <div>
                    <a href="bantuan.php" style="text-decoration:none;color:inherit;font-weight:600;font-size:15px;">Pesan bantuan baru: <?= (int)$new_help_messages ?></a>
                    <div class="text-muted" style="font-size:12px;margin-top:2px;"><?= $new_help_messages > 0 ? 'Ada pesan dari pelanggan yang belum dibaca.' : 'Tidak ada pesan baru.' ?></div>
                </div>
            </div>
            <a href="bantuan.php" class="btn btn-outline btn-sm">Lihat Pesan Bantuan</a>
        </div>
    </div>

    <div class="filter-chips">
        <?php foreach ($range_chips as $key => $text): ?>
        <a href="dashboard.php?range=<?= htmlspecialchars($key) ?>" class="chip<?= $range === $key ? ' active' : '' ?>"<?= $range === $key ? ' aria-current="true"' : '' ?>><?= $cal_icon ?><?= htmlspecialchars($text) ?></a>
        <?php endforeach; ?>
        <span class="chip chip--static"><?= $cal_icon ?>Bandingkan dengan: <?= htmlspecialchars($compare_text) ?></span>
    </div>

    <!-- Baris 1 -->
    <div class="card-grid card-grid-3 mb-3">
        <div class="card">
            <div class="card-header"><span>Pesanan dari waktu ke waktu</span></div>
            <div class="card-body">
                <div class="kpi-card__value"><?= (int)$k_orders ?></div>
                <div class="kpi-card__change <?= $ch_orders[0] ?>" title="Dibanding periode sebelumnya"><?= htmlspecialchars($ch_orders[1]) ?></div>
                <div class="chart-wrap chart-wrap--line"><canvas id="chart-orders" aria-label="Grafik pesanan dari waktu ke waktu" role="img"></canvas></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span>Funnel status pesanan</span></div>
            <div class="card-body">
                <div class="kpi-card__value"><?= $st_total > 0 ? (int)round($st['selesai']['count'] / $st_total * 100) : 0 ?>%</div>
                <div class="kpi-card__change neutral">pesanan selesai</div>
                <div class="funnel-grid">
                    <?php foreach ($funnel as $i => $step):
                        $pct = $st_total > 0 ? (int)round($step[1] / $st_total * 100) : 0; ?>
                    <div class="funnel-step">
                        <div class="funnel-step__pct"><?= $pct ?>%</div>
                        <div class="funnel-step__bar"><div class="funnel-step__bar-fill" style="width:<?= $pct ?>%"></div></div>
                        <div class="funnel-step__label"><?= htmlspecialchars($step[0]) ?></div>
                        <div class="funnel-step__count"><?= (int)$step[1] ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="funnel-cancel-note"><?= (int)$st['dibatalkan']['count'] ?> pesanan dibatalkan pada periode ini</div>
        </div>

        <div class="card">
            <div class="card-header"><span>Metode pembayaran</span></div>
            <div class="card-body">
                <div class="chart-wrap chart-wrap--donut"><canvas id="chart-payment" aria-label="Metode pembayaran" role="img"></canvas></div>
            </div>
        </div>
    </div>

    <!-- Baris 2: KPI -->
    <div class="card-grid card-grid-4 mb-3">
        <div class="kpi-card">
            <span class="kpi-card__label">Total pesanan</span>
            <span class="kpi-card__value"><?= (int)$k_orders ?></span>
            <span class="kpi-card__change <?= $ch_orders[0] ?>" title="Dibanding periode sebelumnya"><?= htmlspecialchars($ch_orders[1]) ?></span>
            <div class="kpi-card__sparkline"><canvas id="spark-orders" aria-hidden="true"></canvas></div>
        </div>
        <div class="kpi-card">
            <span class="kpi-card__label">Pesanan selesai</span>
            <span class="kpi-card__value"><?= (int)$k_done ?></span>
            <span class="kpi-card__change <?= $ch_done[0] ?>" title="Dibanding periode sebelumnya"><?= htmlspecialchars($ch_done[1]) ?></span>
            <div class="kpi-card__sparkline"><canvas id="spark-done" aria-hidden="true"></canvas></div>
        </div>
        <div class="kpi-card">
            <span class="kpi-card__label">Pendapatan</span>
            <span class="kpi-card__value"><?= htmlspecialchars(dash_rp($k_revenue)) ?></span>
            <span class="kpi-card__change <?= $ch_rev[0] ?>" title="Dibanding periode sebelumnya"><?= htmlspecialchars($ch_rev[1]) ?></span>
            <div class="kpi-card__sparkline"><canvas id="spark-revenue" aria-hidden="true"></canvas></div>
        </div>
        <div class="kpi-card">
            <span class="kpi-card__label">Pelanggan berulang</span>
            <span class="kpi-card__value"><?= htmlspecialchars(rtrim(rtrim(number_format($ret_cur['rate'], 1, ',', '.'), '0'), ',')) ?>%</span>
            <span class="kpi-card__change <?= $ch_ret[0] ?>" title="Dibanding periode sebelumnya"><?= htmlspecialchars($ch_ret[1]) ?></span>
            <span class="kpi-card__note"><?= (int)$ret_cur['returning'] ?> dari <?= (int)$ret_cur['total'] ?> pelanggan</span>
        </div>
    </div>

    <!-- Baris 3 -->
    <div class="card-grid card-grid-2-1 mb-3">
        <div class="card">
            <div class="card-header"><span>Pendapatan dari waktu ke waktu</span></div>
            <div class="card-body">
                <div class="kpi-card__value"><?= htmlspecialchars(dash_rp($k_revenue)) ?></div>
                <div class="kpi-card__change <?= $ch_rev[0] ?>" title="Dibanding periode sebelumnya"><?= htmlspecialchars($ch_rev[1]) ?></div>
                <div class="chart-wrap chart-wrap--line"><canvas id="chart-revenue" aria-label="Grafik pendapatan dari waktu ke waktu" role="img"></canvas></div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span>Rincian pendapatan</span></div>
            <div class="card-body">
                <div class="rev-list">
                    <div class="rev-list__item"><span class="rev-list__label">Total nilai pesanan</span><span class="rev-list__value"><?= htmlspecialchars(dash_rp($rev_total_value)) ?></span></div>
                    <div class="rev-list__item"><span class="rev-list__label">Pendapatan (selesai)</span><span class="rev-list__value"><?= htmlspecialchars(dash_rp($st['selesai']['sum'])) ?></span></div>
                    <div class="rev-list__item"><span class="rev-list__label">Dalam proses (estimasi)</span><span class="rev-list__value"><?= htmlspecialchars(dash_rp($rev_in_progress)) ?></span></div>
                    <div class="rev-list__item"><span class="rev-list__label">Dibatalkan</span><span class="rev-list__value"><?= htmlspecialchars(dash_rp($st['dibatalkan']['sum'])) ?></span></div>
                    <div class="rev-list__item"><span class="rev-list__label">Rata-rata nilai pesanan</span><span class="rev-list__value"><?= htmlspecialchars(dash_rp($k_aov)) ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 4 -->
    <div class="card-grid card-grid-3 mb-3">
        <div class="card">
            <div class="card-header"><span>Layanan terlaris</span></div>
            <div class="card-body">
                <?php if ($top_services): ?>
                <div class="bar-list">
                    <?php foreach ($top_services as $row): ?>
                    <div class="bar-list__item">
                        <div class="bar-list__meta">
                            <span class="bar-list__name"><?= htmlspecialchars($row['name']) ?></span>
                            <span class="bar-list__count"><?= (int)$row['cur'] ?> <span class="text-muted">vs <?= (int)$row['prev'] ?></span></span>
                        </div>
                        <div class="bar-list__track"><div class="bar-list__fill" style="width:<?= (int)round($row['cur'] / $svc_max * 100) ?>%"></div></div>
                        <div class="bar-list__track"><div class="bar-list__fill bar-list__fill--comp" style="width:<?= (int)round($row['prev'] / $svc_max * 100) ?>%"></div></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted bar-list-empty">Belum ada pesanan pada periode ini.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span>Pesanan aktif sekarang</span></div>
            <div class="card-body">
                <div class="active-orders-display">
                    <div class="active-orders-display__num"><?= (int)($stats_status['menunggu'] + $stats_status['diproses']) ?></div>
                    <div class="active-orders-display__label">menunggu atau sedang diproses</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span>Pelanggan teratas</span></div>
            <div class="card-body">
                <?php if ($top_customers): ?>
                <div class="bar-list">
                    <?php foreach ($top_customers as $row): ?>
                    <div class="bar-list__item">
                        <div class="bar-list__meta">
                            <span class="bar-list__name"><?= htmlspecialchars($row['name']) ?></span>
                            <span class="bar-list__count"><?= (int)$row['c'] ?> pesanan</span>
                        </div>
                        <div class="bar-list__track"><div class="bar-list__fill" style="width:<?= (int)round($row['c'] / $cus_max * 100) ?>%"></div></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted bar-list-empty">Belum ada pesanan pada periode ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Baris 5 -->
    <div class="card-grid card-grid-2 mb-3">
        <div class="card">
            <div class="card-header"><span>Rata-rata nilai pesanan dari waktu ke waktu</span></div>
            <div class="card-body">
                <div class="kpi-card__value"><?= htmlspecialchars(dash_rp($k_aov)) ?></div>
                <div class="kpi-card__change <?= $ch_aov[0] ?>" title="Dibanding periode sebelumnya"><?= htmlspecialchars($ch_aov[1]) ?></div>
                <div class="chart-wrap chart-wrap--aov"><canvas id="chart-aov" aria-label="Rata-rata nilai pesanan" role="img"></canvas></div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span>Tingkat penyelesaian dari waktu ke waktu</span></div>
            <div class="card-body">
                <div class="kpi-card__value"><?= htmlspecialchars(rtrim(rtrim(number_format($k_completion, 1, ',', '.'), '0'), ',')) ?>%</div>
                <div class="kpi-card__change <?= $ch_comp[0] ?>" title="Dibanding periode sebelumnya"><?= htmlspecialchars($ch_comp[1]) ?></div>
                <div class="chart-wrap chart-wrap--aov"><canvas id="chart-completion" aria-label="Tingkat penyelesaian" role="img"></canvas></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span>Pesanan Terbaru</span>
            <div class="card-header__actions"><a href="orders.php" class="btn btn-outline btn-sm">Lihat Semua</a></div>
        </div>
        <div class="table-wrapper">
            <?php if ($recent->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Pelanggan</th><th>Layanan</th><th>Sepatu</th>
                        <th>Total</th><th>Tgl Order</th><th>Catatan</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($o = $recent->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= (int)$o['id'] ?></td>
                        <td><strong><?= htmlspecialchars($o['user_name']) ?></strong></td>
                        <td><?= htmlspecialchars($o['service_name']) ?></td>
                        <td><?= (int)$o['quantity'] ?> pasang</td>
                        <td>Rp <?= number_format($o['total_price'], 0, ',', '.') ?></td>
                        <td><?= tglIndo($o['created_at']) ?></td>
                        <td>
                            <?php if (!empty($o['notes'])): ?>
                            <span title="<?= htmlspecialchars($o['notes']) ?>" class="cell-help">
                                <?= htmlspecialchars(mb_strimwidth($o['notes'], 0, 40, '...')) ?>
                            </span>
                            <?php else: ?><span class="cell-empty">—</span><?php endif; ?>
                        </td>
                        <td><?= statusBadge($o['status']) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <h3>Belum ada pesanan masuk</h3>
                <p>Pesanan dari pelanggan akan muncul di sini.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <p class="dash-footer-note">Pelajari lebih lanjut tentang <a href="orders.php">analitik pesanan</a></p>

</main>
</div>

<script type="application/json" id="dash-data"><?= $dash_json ?></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js"></script>
<script src="/smartclean/assets/js/main.js"></script>
<script src="/smartclean/assets/js/dashboard.js?v=<?= time() ?>"></script>
</body>
</html>
