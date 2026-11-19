<?php
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }
/**
 * Menghapus HANYA data contoh yang dibuat oleh seed_sample_data.php:
 *   - pesanan yang catatannya diawali "[SEED]"
 *   - pelanggan berEmail @seed.local yang sudah tidak punya pesanan lagi
 * Data asli tidak disentuh.
 *
 *   php seed_cleanup.php         -> hanya menampilkan jumlah yang akan dihapus
 *   php seed_cleanup.php --yes   -> benar-benar menghapus
 */
require __DIR__ . '/config/database.php';

$confirmed = in_array('--yes', array_slice($argv, 1), true);
$dbName = $conn->query('SELECT DATABASE() AS d')->fetch_assoc()['d'];

$tag = '[SEED]%';
$domain = '%@seed.local';

$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM orders WHERE notes LIKE ?');
$stmt->bind_param('s', $tag); $stmt->execute();
$orders = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM users WHERE email LIKE ? AND role = 'user'");
$stmt->bind_param('s', $domain); $stmt->execute();
$users = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();

echo "Database        : $dbName\n";
echo "Pesanan [SEED]  : $orders\n";
echo "Pelanggan @seed.local: $users\n";
if (!$confirmed) {
    echo "\nTidak ada yang dihapus. Tambahkan --yes untuk menghapus.\n";
    exit(0);
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('DELETE FROM orders WHERE notes LIKE ?');
    $stmt->bind_param('s', $tag); $stmt->execute();
    $deletedOrders = $stmt->affected_rows; $stmt->close();

    // Pelanggan contoh dihapus hanya jika tidak punya pesanan sisa (agar pesanan asli tidak ikut terhapus).
    $stmt = $conn->prepare("DELETE FROM users WHERE email LIKE ? AND role = 'user'
                            AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.user_id = users.id)");
    $stmt->bind_param('s', $domain); $stmt->execute();
    $deletedUsers = $stmt->affected_rows; $stmt->close();

    $conn->commit();
    echo "\nSelesai: $deletedOrders pesanan dan $deletedUsers pelanggan contoh dihapus.\n";
    if ($deletedUsers < $users) {
        echo "Catatan: " . ($users - $deletedUsers) . " pelanggan @seed.local dipertahankan karena masih punya pesanan lain.\n";
    }
} catch (Throwable $e) {
    $conn->rollback();
    fwrite(STDERR, "Gagal, tidak ada yang dihapus: " . $e->getMessage() . "\n");
    exit(1);
}
