<?php
declare(strict_types=1);

namespace SmartClean\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartClean\AuthService;
use SmartClean\Tests\Support\DbDoubles;

/**
 * Unit test fitur Register (AuthService::register).
 * Sumber: proses/register_proses.php
 */
final class RegisterTest extends TestCase
{
    use DbDoubles;

    // ---------------------------------------------------------------- skenario positif

    public function testRegisterBerhasilMenyimpanPenggunaBaru(): void
    {
        // Arrange (Stub untuk SELECT, Mock untuk INSERT yang harus dieksekusi tepat sekali)
        $select = $this->stmtStub($this->resultStub(null));
        $insert = $this->createMock(\mysqli_stmt::class);
        $insert->expects($this->once())->method('bind_param')->willReturn(true);
        $insert->expects($this->once())->method('execute')->willReturn(true);
        $insert->expects($this->once())->method('close')->willReturn(true);

        $db      = $this->dbStub(['SELECT id FROM users' => $select, 'INSERT INTO users' => $insert]);
        $service = new AuthService($db);

        // Act
        $result = $service->register('Budi Santoso', 'budi@mail.com', '081234567890', 'rahasia123', 'rahasia123');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Registrasi berhasil! Silakan masuk.', $result->message);
    }

    public function testRegisterBerhasilDenganPasswordTepat6Karakter(): void
    {
        // Arrange (batas bawah panjang password)
        $db = $this->dbStub([
            'SELECT id FROM users' => $this->stmtStub($this->resultStub(null)),
            'INSERT INTO users'    => $this->stmtStub(null, true),
        ]);
        $service = new AuthService($db);

        // Act
        $result = $service->register('Budi', 'budi@mail.com', '', 'abc123', 'abc123');

        // Assert
        $this->assertTrue($result->success);
    }

    // ---------------------------------------------------------------- skenario negatif

    /** @return array<string, array{string, string, string, string, string, string}> */
    public static function inputTidakValidProvider(): array
    {
        return [
            'nama kosong'               => ['', 'budi@mail.com', '', 'rahasia123', 'rahasia123', 'Semua field wajib diisi.'],
            'email kosong'              => ['Budi', '', '', 'rahasia123', 'rahasia123', 'Semua field wajib diisi.'],
            'password kosong'           => ['Budi', 'budi@mail.com', '', '', '', 'Semua field wajib diisi.'],
            'nama hanya spasi'          => ['    ', 'budi@mail.com', '', 'rahasia123', 'rahasia123', 'Semua field wajib diisi.'],
            'format email salah'        => ['Budi', 'bukan-email', '', 'rahasia123', 'rahasia123', 'Format email tidak valid.'],
            'email tanpa domain'        => ['Budi', 'budi@', '', 'rahasia123', 'rahasia123', 'Format email tidak valid.'],
            'password 5 karakter'       => ['Budi', 'budi@mail.com', '', 'abc12', 'abc12', 'Password minimal 6 karakter.'],
            'konfirmasi tidak cocok'    => ['Budi', 'budi@mail.com', '', 'rahasia123', 'rahasia124', 'Konfirmasi password tidak cocok.'],
        ];
    }

    #[DataProvider('inputTidakValidProvider')]
    public function testRegisterDitolakSebelumMenyentuhDatabase(
        string $name, string $email, string $phone, string $password, string $confirm, string $pesanDiharapkan
    ): void {
        // Arrange
        $service = new AuthService($this->dbNeverPrepared());

        // Act
        $result = $service->register($name, $email, $phone, $password, $confirm);

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame($pesanDiharapkan, $result->message);
    }

    public function testRegisterDitolakBilaEmailSudahTerdaftar(): void
    {
        // Arrange: INSERT tidak boleh dijalankan sama sekali (Mock dengan expects never)
        $insert = $this->createMock(\mysqli_stmt::class);
        $insert->expects($this->never())->method('execute');

        $db = $this->dbStub([
            'SELECT id FROM users' => $this->stmtStub($this->resultStub(['id' => 3])),
            'INSERT INTO users'    => $insert,
        ]);
        $service = new AuthService($db);

        // Act
        $result = $service->register('Budi', 'budi@mail.com', '', 'rahasia123', 'rahasia123');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Email sudah terdaftar.', $result->message);
    }

    public function testRegisterGagalBilaInsertDitolakDatabase(): void
    {
        // Arrange: execute() mengembalikan false
        $db = $this->dbStub([
            'SELECT id FROM users' => $this->stmtStub($this->resultStub(null)),
            'INSERT INTO users'    => $this->stmtStub(null, false),
        ]);
        $service = new AuthService($db);

        // Act
        $result = $service->register('Budi', 'budi@mail.com', '', 'rahasia123', 'rahasia123');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Registrasi gagal. Coba lagi.', $result->message);
    }

    public function testKegagalanDatabaseMerambatSebagaiException(): void
    {
        // Arrange
        $service = new AuthService($this->dbFailingOnPrepare());

        // Act + Assert
        $this->expectException(\mysqli_sql_exception::class);
        $service->register('Budi', 'budi@mail.com', '', 'rahasia123', 'rahasia123');
    }
}
