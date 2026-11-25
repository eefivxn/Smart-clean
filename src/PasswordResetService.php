<?php
declare(strict_types=1);

namespace SmartClean;

use mysqli;
use Throwable;

/**
 * Logika inti Lupa Password (proses/forgot_proses.php) dan Reset Password (proses/reset_proses.php).
 *
 * Nilai konfigurasi (APP_URL, RESET_DEV_MODE, dst.) dan pengirim email diinjeksikan
 * agar dapat diganti saat pengujian.
 */
final class PasswordResetService
{
    /** @var array{app_url:string, dev_mode:bool, expire_minutes:int, mail_from:string} */
    private array $config;

    /** @var callable(string,string,string,string):mixed */
    private $mailer;

    /** @var callable():string */
    private $tokenGenerator;

    /**
     * @param array<string,mixed> $config
     */
    public function __construct(
        private readonly mysqli $db,
        array $config = [],
        ?callable $mailer = null,
        ?callable $tokenGenerator = null
    ) {
        $this->config = array_merge([
            'app_url'        => 'http://localhost/smartclean',
            'dev_mode'       => true,
            'expire_minutes' => 30,
            'mail_from'      => 'no-reply@shinningclean.com',
        ], $config);

        $this->mailer = $mailer ?? static fn (string $to, string $subject, string $body, string $headers) => @mail($to, $subject, $body, $headers);
        $this->tokenGenerator = $tokenGenerator ?? static fn (): string => bin2hex(random_bytes(32));
    }

    public function requestReset(string $email): Result
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return Result::fail('Format email tidak valid.');
        }

        $menit = (int)$this->config['expire_minutes'];

        // Pesan yang sama dipakai untuk email terdaftar maupun tidak (anti-enumerasi).
        $pesanUmum = 'Jika email terdaftar, link reset password sudah dibuat. Berlaku ' . $menit . ' menit.';

        $stmt = $this->db->prepare('SELECT id, name FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $data = [];

        if ($user) {
            // Batasi: maksimal 3 permintaan per 15 menit per akun
            $stmt = $this->db->prepare('SELECT COUNT(*) AS n FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)');
            $stmt->bind_param('i', $user['id']);
            $stmt->execute();
            $n = (int)$stmt->get_result()->fetch_assoc()['n'];
            $stmt->close();

            if ($n >= 3) {
                return Result::fail('Terlalu banyak permintaan. Coba lagi dalam 15 menit.');
            }

            $this->db->query('DELETE FROM password_resets WHERE expires_at < (NOW() - INTERVAL 1 DAY)');

            $token = ($this->tokenGenerator)();
            $hash  = hash('sha256', $token);

            $stmt = $this->db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))');
            $stmt->bind_param('isi', $user['id'], $hash, $menit);
            $stmt->execute();
            $stmt->close();

            $link = $this->config['app_url'] . '/reset_password.php?token=' . $token;

            if ($this->config['dev_mode']) {
                $data['dev_link'] = $link;
            } else {
                $subject = 'Reset Password — Smart Clean';
                $body    = "Halo {$user['name']},\n\n"
                         . "Klik link berikut untuk mengatur ulang password Anda (berlaku {$menit} menit):\n"
                         . "$link\n\n"
                         . "Jika Anda tidak meminta ini, abaikan email ini.\n";
                $headers = 'From: ' . $this->config['mail_from'] . "\r\nContent-Type: text/plain; charset=UTF-8";
                ($this->mailer)($email, $subject, $body, $headers);
            }
        }

        return Result::ok($pesanUmum, $data);
    }

    public function resetPassword(string $token, string $password, string $confirm): Result
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return Result::fail('Link reset tidak valid.');
        }
        if (strlen($password) < 6) {
            return Result::fail('Password minimal 6 karakter.');
        }
        if ($password !== $confirm) {
            return Result::fail('Konfirmasi password tidak cocok.');
        }

        $hash = hash('sha256', $token);
        $stmt = $this->db->prepare('SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return Result::fail('Link reset sudah kedaluwarsa atau pernah dipakai. Minta link baru.');
        }

        $this->db->begin_transaction();
        try {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $newHash, $row['user_id']);
            $stmt->execute();
            $stmt->close();

            // Token sekali pakai: hapus semua token akun ini
            $stmt = $this->db->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $stmt->bind_param('i', $row['user_id']);
            $stmt->execute();
            $stmt->close();

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            return Result::fail('Gagal menyimpan password. Coba lagi.');
        }

        return Result::ok('Password berhasil diubah. Silakan masuk dengan password baru.');
    }
}
