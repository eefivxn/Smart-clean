<?php
declare(strict_types=1);

namespace SmartClean;

use mysqli;
use Throwable;

/**
 * Logika inti Edit Profil (proses/profil_proses.php) dan Ganti Password (proses/password_proses.php).
 */
final class ProfileService
{
    /** @var callable(string):mixed */
    private $logger;

    public function __construct(private readonly mysqli $db, ?callable $logger = null)
    {
        $this->logger = $logger ?? static fn (string $m) => error_log($m);
    }

    /**
     * @param mixed $name  nilai mentah dari $_POST['name']
     * @param mixed $phone nilai mentah dari $_POST['phone']
     */
    public function updateProfile(int $userId, mixed $name, mixed $phone): Result
    {
        $phoneRaw = trim((string)($phone ?? ''));

        // Nama: trim + rapikan spasi ganda (null jika bukan UTF-8 valid -> dianggap kosong)
        $tidy = preg_replace('/\s+/u', ' ', (string)($name ?? ''));
        $name = $tidy === null ? '' : trim($tidy);

        // 'old' = isian yang dipertahankan di form (profil_old)
        $old = ['name' => $name, 'phone' => $phoneRaw];

        $len = mb_strlen($name, 'UTF-8');
        if ($len < 2 || $len > 100) {
            return Result::fail('Nama lengkap wajib diisi, 2 sampai 100 karakter.', ['old' => $old]);
        }

        // Nomor HP opsional. Jika diisi: buang spasi dan tanda hubung, lalu cek format Indonesia
        $phoneClean = '';
        if ($phoneRaw !== '') {
            $phoneClean = preg_replace('/[\s-]+/u', '', $phoneRaw) ?? $phoneRaw;
            $digits     = strlen(ltrim($phoneClean, '+'));
            if (!preg_match('/^(?:08|628|\+628)[0-9]+$/D', $phoneClean) || $digits < 9 || $digits > 15) {
                return Result::fail('Nomor HP tidak valid. Gunakan format Indonesia, contoh: 081234567890.', ['old' => $old]);
            }
        }

        $ok = false;
        try {
            $stmt = $this->db->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ? AND role = 'user'");
            $stmt->bind_param('ssi', $name, $phoneClean, $userId);
            $ok = $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            $ok = false;
            ($this->logger)('[profil] ' . $e->getMessage());
        }

        if (!$ok) {
            return Result::fail('Gagal menyimpan perubahan. Silakan coba lagi.', ['old' => $old]);
        }

        return Result::ok('Informasi pribadi berhasil diperbarui.', ['user_name' => $name, 'phone' => $phoneClean]);
    }

    public function changePassword(int $userId, string $old, string $new, string $confirm): Result
    {
        if ($old === '' || $new === '' || $confirm === '') {
            return Result::fail('Semua kolom password wajib diisi.');
        }

        // Ambil hash dari DB berdasarkan user di session
        $row = null;
        try {
            $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ? AND role = 'user'");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } catch (Throwable $e) {
            ($this->logger)('[password] ' . $e->getMessage());
        }
        if (!$row) {
            return Result::fail('Gagal memproses permintaan. Silakan coba lagi.');
        }

        if (!password_verify($old, $row['password'])) {
            return Result::fail('Password lama tidak sesuai.');
        }
        if (strlen($new) < 6) {
            return Result::fail('Password baru minimal 6 karakter.');
        }
        if ($new !== $confirm) {
            return Result::fail('Konfirmasi password baru tidak cocok.');
        }
        if ($new === $old) {
            return Result::fail('Password baru tidak boleh sama dengan password lama.');
        }

        $this->db->begin_transaction();
        try {
            $newHash = password_hash($new, PASSWORD_DEFAULT);

            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'user'");
            $stmt->bind_param('si', $newHash, $userId);
            $stmt->execute();
            $stmt->close();

            // Nonaktifkan semua link reset password lama milik user ini
            $stmt = $this->db->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $stmt->close();

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            ($this->logger)('[password] ' . $e->getMessage());
            return Result::fail('Gagal menyimpan password. Coba lagi.');
        }

        return Result::ok('Password berhasil diubah.');
    }
}
