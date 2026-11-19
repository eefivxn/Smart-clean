<?php
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }
/**
 * Mengisi database dengan DATA CONTOH agar grafik dashboard admin terlihat.
 *
 *   php seed_sample_data.php            -> hanya menampilkan rencana (tidak mengubah apa pun)
 *   php seed_sample_data.php --yes      -> benar-benar menambahkan data
 *   php seed_sample_data.php --yes --days=60
 *
 * Aturan keamanan:
 *  - Hanya bisa dijalankan dari terminal (CLI), tidak dari browser.
 *  - Hanya INSERT. Tidak ada DELETE / UPDATE / TRUNCATE.
 *  - Setiap baris diberi tanda: pelanggan memakai email @seed.local,
 *    pesanan memakai catatan yang diawali "[SEED]". Hapus semuanya dengan:
 *        php seed_cleanup.php --yes
 *  - Disarankan membuat backup database (ekspor phpMyAdmin) sebelum menjalankan.
 */
require __DIR__ . '/config/database.php';   // membuat $conn (database aplikasi)

$args = array_slice($argv, 1);
$confirmed = in_array('--yes', $args, true);
$days = 90;
foreach ($args as $a) {
    if (preg_match('/^--days=(\d+)$/', $a, $m)) { $days = max(7, min(365, (int)$m[1])); }
}

$dbName = $conn->query('SELECT DATABASE() AS d')->fetch_assoc()['d'];
$existing = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE email LIKE '%@seed.local'")->fetch_assoc()['c'];
if ($existing > 0) {
    fwrite(STDERR, "Data seed sudah ada di database \"$dbName\" ($existing pelanggan @seed.local).\n"
        . "Hapus dulu dengan: php seed_cleanup.php --yes\n");
    exit(1);
}

$services = [];
$res = $conn->query('SELECT id, price FROM services WHERE is_active = 1');
while ($r = $res->fetch_assoc()) { $services[] = ['id' => (int)$r['id'], 'price' => (float)$r['price']]; }
if (!$services) {
    fwrite(STDERR, "Tidak ada layanan aktif di tabel services. Tambahkan layanan lebih dulu.\n");
    exit(1);
}

$names = ['Rina Sari', 'Budi Santoso', 'Dewi Lestari', 'Agus Pratama', 'Siti Aminah', 'Hendra Wijaya',
          'Maya Putri', 'Fajar Nugroho', 'Lina Marlina', 'Doni Kurniawan', 'Ayu Lestari', 'Rizky Ramadhan'];
$payments = ['qris', 'qris', 'cod', 'cod', 'cod', 'transfer_bank', 'ewallet'];
$notesPool = ['Sepatu putih, ada noda kopi', 'Tolong dibersihkan bagian sol', 'Sepatu suede, hati-hati',
              'Ada noda tinta di sisi kiri', 'Bau apek, mohon deodorize', 'Tali sepatu ikut dicuci'];

echo "Database tujuan : $dbName\n";
echo "Pelanggan contoh: " . count($names) . " (email @seed.local)\n";
echo "Rentang pesanan : $days hari terakhir (kira-kira " . ($days * 2) . " pesanan)\n";
if (!$confirmed) {
    echo "\nTidak ada yang diubah. Tambahkan --yes untuk menjalankan.\n";
    exit(0);
}

mt_srand(20261008);
$conn->begin_transaction();
try {
    // --- pelanggan contoh ---
    $hash = password_hash('seed123', PASSWORD_DEFAULT);
    $insUser = $conn->prepare("INSERT INTO users (name, email, password, phone, role, created_at)
                               VALUES (?, ?, ?, ?, 'user', DATE_SUB(NOW(), INTERVAL ? DAY))");
    $userIds = [];
    foreach ($names as $i => $name) {
        $email = 'seed.user' . ($i + 1) . '@seed.local';
        $phone = '0812000' . str_pad((string)($i + 1), 4, '0', STR_PAD_LEFT);
        $age = $days + 5 + $i;
        $insUser->bind_param('ssssi', $name, $email, $hash, $phone, $age);
        $insUser->execute();
        $userIds[] = (int)$conn->insert_id;
    }
    $insUser->close();

    // --- pesanan contoh ---
    // Waktu dihitung oleh database (NOW()) agar sama dengan jam yang dipakai dashboard.
    $insOrder = $conn->prepare("INSERT INTO orders
        (user_id, service_id, quantity, order_date, pickup_date, total_price, notes, status, payment_method, created_at)
        VALUES (?, ?, ?,
                DATE(DATE_SUB(NOW(), INTERVAL ? MINUTE)),
                DATE_ADD(DATE(DATE_SUB(NOW(), INTERVAL ? MINUTE)), INTERVAL 3 DAY),
                ?, ?, ?, ?,
                DATE_SUB(NOW(), INTERVAL ? MINUTE))");
    $orderCount = 0;
    $cap = max(1, (int)floor(count($userIds) / 4));          // beberapa pelanggan lebih sering memesan
    for ($d = 0; $d < $days; $d++) {
        $perDay = [0, 0, 1, 1, 2, 2, 3, 4][mt_rand(0, 7)];
        for ($k = 0; $k < $perDay; $k++) {
            $uid = (mt_rand(1, 100) <= 35) ? $userIds[mt_rand(0, $cap - 1)] : $userIds[mt_rand(0, count($userIds) - 1)];
            $svc = $services[mt_rand(0, count($services) - 1)];
            $qty = mt_rand(1, 3);
            $total = $svc['price'] * $qty;
            if ($d < 2) {
                $status = ['menunggu', 'diproses', 'selesai', 'dibatalkan'][mt_rand(0, 3)];
            } else {
                $r = mt_rand(1, 100);
                $status = $r <= 70 ? 'selesai' : ($r <= 82 ? 'dibatalkan' : ($r <= 92 ? 'diproses' : 'menunggu'));
            }
            $pay  = $payments[mt_rand(0, count($payments) - 1)];
            $note = '[SEED] ' . $notesPool[mt_rand(0, count($notesPool) - 1)];
            $hour = ($d === 0) ? 0 : mt_rand(0, 20);
            $ago  = $d * 1440 + $hour * 60 + mt_rand(1, 50);      // menit yang lalu
            $svcId = $svc['id'];
            $insOrder->bind_param('iiiiidsssi', $uid, $svcId, $qty, $ago, $ago, $total, $note, $status, $pay, $ago);
            $insOrder->execute();
            $orderCount++;
        }
    }
    $insOrder->close();
    $conn->commit();
    echo "\nSelesai: " . count($userIds) . " pelanggan dan $orderCount pesanan contoh ditambahkan.\n";
    echo "Hapus kapan saja dengan: php seed_cleanup.php --yes\n";
} catch (Throwable $e) {
    $conn->rollback();
    fwrite(STDERR, "Gagal, semua perubahan dibatalkan: " . $e->getMessage() . "\n");
    exit(1);
}
