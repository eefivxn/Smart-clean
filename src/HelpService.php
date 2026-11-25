<?php
declare(strict_types=1);

namespace SmartClean;

use mysqli;
use Throwable;

/**
 * Logika inti Kirim Pesan Bantuan (proses/bantuan_proses.php).
 */
final class HelpService
{
    public const MIN_LENGTH = 10;
    public const MAX_LENGTH = 500;

    /** @var callable(string):mixed */
    private $logger;

    public function __construct(private readonly mysqli $db, ?callable $logger = null)
    {
        $this->logger = $logger ?? static fn (string $m) => error_log($m);
    }

    /**
     * @param mixed $pesan nilai mentah dari $_POST['pesan']
     */
    public function submit(int $userId, mixed $pesan): Result
    {
        $pesan = trim((string)($pesan ?? ''));

        $len = mb_strlen($pesan, 'UTF-8');
        if ($len < self::MIN_LENGTH || $len > self::MAX_LENGTH) {
            // 'old' = isian yang dipertahankan di form (bantuan_old)
            return Result::fail('Pesan bantuan harus diisi 10 sampai 500 karakter.', ['old' => $pesan]);
        }

        $ok = false;
        try {
            $stmt = $this->db->prepare("INSERT INTO help_messages (user_id, pesan, status) VALUES (?, ?, 'baru')");
            $stmt->bind_param('is', $userId, $pesan);
            $ok = $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            $ok = false;
            ($this->logger)('[bantuan] ' . $e->getMessage());
            // Error 1146 = "Table doesn't exist": migrate_help_messages.sql belum dijalankan
            if ((int)$e->getCode() === 1146) {
                return Result::fail(
                    'Fitur pesan bantuan belum siap: jalankan migrate_help_messages.sql pada database smartclean.',
                    ['old' => $pesan]
                );
            }
        }

        if (!$ok) {
            return Result::fail('Gagal mengirim pesan. Silakan coba lagi.', ['old' => $pesan]);
        }

        return Result::ok('Pesan bantuan berhasil dikirim.');
    }
}
