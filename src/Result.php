<?php
declare(strict_types=1);

namespace SmartClean;

/**
 * Hasil sebuah operasi service.
 *
 * File proses di proses/ menyimpan pesan ke $_SESSION lalu melakukan redirect.
 * Service tidak menyentuh $_SESSION, header(), atau exit; ia hanya mengembalikan
 * objek ini, sehingga logikanya dapat diuji tanpa web server.
 */
final class Result
{
    /** @param array<string, mixed> $data */
    private function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly array $data = []
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function ok(string $message, array $data = []): self
    {
        return new self(true, $message, $data);
    }

    /** @param array<string, mixed> $data */
    public static function fail(string $message, array $data = []): self
    {
        return new self(false, $message, $data);
    }
}
