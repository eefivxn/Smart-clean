<?php
declare(strict_types=1);

namespace SmartClean;

use DateTime;
use DateTimeImmutable;
use mysqli;
use Throwable;

/**
 * Logika inti Buat Pesanan (proses/order_proses.php), Riwayat Pesanan (user/history.php),
 * dan Batal Pesanan (proses/cancel_order_proses.php).
 */
final class OrderService
{
    private const PAYMENT_METHODS = ['transfer_bank', 'ewallet', 'qris', 'cod'];

    private DateTimeImmutable $now;

    /** @var callable(string):mixed */
    private $logger;

    public function __construct(
        private readonly mysqli $db,
        ?DateTimeImmutable $now = null,
        ?callable $logger = null
    ) {
        $this->now    = $now ?? new DateTimeImmutable('now');
        $this->logger = $logger ?? static fn (string $m) => error_log($m);
    }

    /**
     * @param array<string,mixed> $input isi $_POST: service_id, order_date, notes, payment_method, quantity
     */
    public function createOrder(int $userId, array $input): Result
    {
        $serviceId     = intval($input['service_id'] ?? 0);
        $orderDate     = is_string($input['order_date'] ?? null) ? trim($input['order_date']) : '';
        $notes         = is_string($input['notes'] ?? null) ? trim($input['notes']) : '';
        $paymentMethod = is_string($input['payment_method'] ?? null) ? trim($input['payment_method']) : '';

        // Quantity: harus bilangan bulat murni
        $qtyRaw = is_string($input['quantity'] ?? null) ? trim($input['quantity']) : '';
        if (!preg_match('/^[0-9]+$/D', $qtyRaw)) {
            return Result::fail('Jumlah sepatu harus berupa bilangan bulat.');
        }
        $quantity = (int)$qtyRaw;

        if (!in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            return Result::fail('Silakan pilih metode pembayaran terlebih dahulu.');
        }

        if (!$serviceId) {
            return Result::fail('Silakan pilih layanan terlebih dahulu.');
        }

        if ($quantity < 1 || $quantity > 20) {
            return Result::fail('Jumlah sepatu harus antara 1 sampai 20 pasang.');
        }

        if (empty($orderDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate)) {
            return Result::fail('Format tanggal tidak valid.');
        }

        $d = DateTime::createFromFormat('Y-m-d', $orderDate);
        if (!$d || $d->format('Y-m-d') !== $orderDate) {
            return Result::fail('Format tanggal tidak valid.');
        }

        if ($orderDate < $this->now->format('Y-m-d')) {
            return Result::fail('Tanggal antar tidak boleh sebelum hari ini.');
        }

        if ($orderDate > $this->now->modify('+1 year')->format('Y-m-d')) {
            return Result::fail('Tanggal antar tidak valid.');
        }

        if (mb_strlen($notes, 'UTF-8') > 500) {
            return Result::fail('Catatan maksimal 500 karakter.');
        }

        $s = $this->db->prepare('SELECT price, duration_days FROM services WHERE id = ? AND is_active = 1');
        $s->bind_param('i', $serviceId);
        $s->execute();
        $service = $s->get_result()->fetch_assoc();
        $s->close();

        if (!$service) {
            return Result::fail('Layanan tidak ditemukan atau tidak aktif.');
        }

        $totalPrice = $service['price'] * $quantity;
        $pickupDate = (new DateTimeImmutable($orderDate))
            ->modify('+' . (int)$service['duration_days'] . ' days')
            ->format('Y-m-d');

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO orders (user_id, service_id, quantity, order_date, pickup_date, total_price, notes, payment_method)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'iiissdss',
                $userId, $serviceId, $quantity,
                $orderDate, $pickupDate, $totalPrice,
                $notes, $paymentMethod
            );
            $ok = $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            ($this->logger)('[order] ' . $e->getMessage());
            return Result::fail('Gagal membuat pesanan. Silakan coba lagi.');
        }

        if (!$ok) {
            return Result::fail('Gagal membuat pesanan. Silakan coba lagi.');
        }

        return Result::ok('Pesanan berhasil dibuat! Kami akan segera memproses sepatu Anda.', [
            'total_price' => $totalPrice,
            'pickup_date' => $pickupDate,
        ]);
    }

    /**
     * Riwayat pesanan milik satu user (query dari user/history.php).
     *
     * @return array<int, array<string,mixed>>
     */
    public function listOrders(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, s.name AS service_name
             FROM orders o
             JOIN services s ON o.service_id = s.id
             WHERE o.user_id = ?
             ORDER BY o.created_at DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    /**
     * @param mixed $orderId nilai mentah dari $_POST['order_id']
     * @param mixed $reason  nilai mentah dari $_POST['cancel_reason']
     */
    public function cancelOrder(int $userId, mixed $orderId, mixed $reason): Result
    {
        $orderId = filter_var($orderId ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $reason  = trim((string)($reason ?? ''));

        if ($orderId === false) {
            return Result::fail('Pesanan tidak valid.');
        }

        $len = mb_strlen($reason, 'UTF-8');
        if ($len < 5 || $len > 300) {
            return Result::fail('Alasan pembatalan harus diisi 5 sampai 300 karakter.');
        }

        // Atomik: hanya pesanan milik user ini yang masih 'menunggu'
        $ok       = false;
        $affected = 0;
        $errMsg   = '';
        try {
            $stmt = $this->db->prepare(
                "UPDATE orders
                 SET status = 'dibatalkan', cancel_reason = ?, cancelled_at = NOW(), cancelled_by = 'user'
                 WHERE id = ? AND user_id = ? AND status = 'menunggu'"
            );
            $stmt->bind_param('sii', $reason, $orderId, $userId);
            $ok = $stmt->execute();
            if ($ok) {
                $affected = $this->affectedRows();
            }
            $stmt->close();
        } catch (Throwable $e) {
            $ok = false;
            ($this->logger)('[cancel_order] ' . $e->getMessage());
            // Error 1054 = "Unknown column": migrate_cancel_order.sql belum dijalankan
            if ((int)$e->getCode() === 1054) {
                $errMsg = 'Fitur pembatalan belum siap: jalankan migrate_cancel_order.sql pada database smartclean.';
            }
        }

        if (!$ok) {
            return Result::fail($errMsg !== '' ? $errMsg : 'Gagal membatalkan pesanan. Silakan coba lagi.');
        }
        if ($affected < 1) {
            return Result::fail('Pesanan tidak dapat dibatalkan. Mungkin sudah diproses atau bukan milik Anda.');
        }

        return Result::ok("Pesanan #$orderId berhasil dibatalkan.", ['order_id' => $orderId]);
    }

    /**
     * Jumlah baris yang diubah oleh statement terakhir. Memakai ROW_COUNT() agar tidak membaca
     * properti mysqli_stmt::$affected_rows secara langsung (properti itu tidak bisa dibaca dari test double).
     */
    private function affectedRows(): int
    {
        $res = $this->db->query('SELECT ROW_COUNT() AS n');
        if (!$res instanceof \mysqli_result) {
            return 0;
        }
        $row = $res->fetch_assoc();

        return (int)($row['n'] ?? 0);
    }
}
