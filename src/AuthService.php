<?php
declare(strict_types=1);

namespace SmartClean;

use mysqli;

/**
 * Logika inti Login (proses/login_proses.php) dan Register (proses/register_proses.php).
 */
final class AuthService
{
    public function __construct(private readonly mysqli $db)
    {
    }

    public function login(string $email, string $password): Result
    {
        $email = trim($email);

        if (empty($email) || empty($password)) {
            return Result::fail('Email dan password wajib diisi.');
        }

        $stmt = $this->db->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            return Result::fail('Email atau password salah.');
        }

        if (!password_verify($password, $user['password'])) {
            return Result::fail('Email atau password salah.');
        }

        $redirect = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php';

        return Result::ok('Login berhasil.', [
            'user_id'  => $user['id'],
            'name'     => $user['name'],
            'role'     => $user['role'],
            'redirect' => $redirect,
        ]);
    }

    public function register(string $name, string $email, string $phone, string $password, string $confirm): Result
    {
        $name  = trim($name);
        $email = trim($email);
        $phone = trim($phone);

        if (empty($name) || empty($email) || empty($password)) {
            return Result::fail('Semua field wajib diisi.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return Result::fail('Format email tidak valid.');
        }

        if (strlen($password) < 6) {
            return Result::fail('Password minimal 6 karakter.');
        }

        if ($password !== $confirm) {
            return Result::fail('Konfirmasi password tidak cocok.');
        }

        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {
            return Result::fail('Email sudah terdaftar.');
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt   = $this->db->prepare('INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $name, $email, $hashed, $phone);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok
            ? Result::ok('Registrasi berhasil! Silakan masuk.')
            : Result::fail('Registrasi gagal. Coba lagi.');
    }
}
