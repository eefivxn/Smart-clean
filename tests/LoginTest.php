<?php
declare(strict_types=1);

namespace SmartClean\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartClean\AuthService;
use SmartClean\Tests\Support\DbDoubles;

/**
 * Unit test fitur Login (AuthService::login).
 * Sumber: proses/login_proses.php
 */
final class LoginTest extends TestCase
{
    use DbDoubles;

    private function userRow(string $role = 'user'): array
    {
        return [
            'id'       => 7,
            'name'     => 'Budi Santoso',
            'email'    => 'budi@mail.com',
            'password' => password_hash('rahasia123', PASSWORD_DEFAULT, ['cost' => 4]),
            'role'     => $role,
        ];
    }

    // ---------------------------------------------------------------- skenario positif

    public function testLoginBerhasilSebagaiUserMengarahkanKeDashboardUser(): void
    {
        // Arrange
        $db      = $this->dbStub(['FROM users WHERE email' => $this->stmtStub($this->resultStub($this->userRow('user')))]);
        $service = new AuthService($db);

        // Act
        $result = $service->login('budi@mail.com', 'rahasia123');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('user/dashboard.php', $result->data['redirect']);
        $this->assertSame('user', $result->data['role']);
        $this->assertSame('Budi Santoso', $result->data['name']);
        $this->assertSame(7, $result->data['user_id']);
    }

    public function testLoginBerhasilSebagaiAdminMengarahkanKeDashboardAdmin(): void
    {
        // Arrange
        $db      = $this->dbStub(['FROM users WHERE email' => $this->stmtStub($this->resultStub($this->userRow('admin')))]);
        $service = new AuthService($db);

        // Act
        $result = $service->login('budi@mail.com', 'rahasia123');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('admin/dashboard.php', $result->data['redirect']);
        $this->assertSame('admin', $result->data['role']);
    }

    public function testQueryDijalankanSekaliDenganStatementTerparameter(): void
    {
        // Arrange (Mock: memverifikasi interaksi dengan database)
        $stmt = $this->createMock(\mysqli_stmt::class);
        $stmt->expects($this->once())->method('bind_param')->willReturn(true);
        $stmt->expects($this->once())->method('execute')->willReturn(true);
        $stmt->expects($this->once())->method('get_result')->willReturn($this->resultStub($this->userRow()));
        $stmt->expects($this->once())->method('close')->willReturn(true);

        $db = $this->createMock(\mysqli::class);
        $db->expects($this->once())
            ->method('prepare')
            ->with($this->stringContains('WHERE email = ?'))
            ->willReturn($stmt);

        $service = new AuthService($db);

        // Act
        $result = $service->login('budi@mail.com', 'rahasia123');

        // Assert
        $this->assertTrue($result->success);
    }

    // ---------------------------------------------------------------- skenario negatif

    /** @return array<string, array{string, string}> */
    public static function inputKosongProvider(): array
    {
        return [
            'email kosong'         => ['', 'rahasia123'],
            'password kosong'      => ['budi@mail.com', ''],
            'email dan password kosong' => ['', ''],
            'email hanya spasi'    => ['     ', 'rahasia123'],
        ];
    }

    #[DataProvider('inputKosongProvider')]
    public function testLoginDitolakBilaEmailAtauPasswordKosong(string $email, string $password): void
    {
        // Arrange
        $service = new AuthService($this->dbNeverPrepared());

        // Act
        $result = $service->login($email, $password);

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Email dan password wajib diisi.', $result->message);
    }

    public function testLoginDitolakBilaEmailTidakTerdaftar(): void
    {
        // Arrange
        $db      = $this->dbStub(['FROM users WHERE email' => $this->stmtStub($this->resultStub(null))]);
        $service = new AuthService($db);

        // Act
        $result = $service->login('tidakada@mail.com', 'rahasia123');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Email atau password salah.', $result->message);
    }

    public function testLoginDitolakBilaPasswordSalah(): void
    {
        // Arrange
        $db      = $this->dbStub(['FROM users WHERE email' => $this->stmtStub($this->resultStub($this->userRow()))]);
        $service = new AuthService($db);

        // Act
        $result = $service->login('budi@mail.com', 'passwordSalah');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Email atau password salah.', $result->message);
        $this->assertArrayNotHasKey('redirect', $result->data);
    }

    public function testPesanErrorSamaUntukEmailTidakTerdaftarDanPasswordSalah(): void
    {
        // Arrange: kedua kegagalan tidak boleh membocorkan email mana yang terdaftar
        $dbTakTerdaftar = $this->dbStub(['FROM users WHERE email' => $this->stmtStub($this->resultStub(null))]);
        $dbPasswordSalah = $this->dbStub(['FROM users WHERE email' => $this->stmtStub($this->resultStub($this->userRow()))]);

        // Act
        $a = (new AuthService($dbTakTerdaftar))->login('x@mail.com', 'rahasia123');
        $b = (new AuthService($dbPasswordSalah))->login('budi@mail.com', 'salah');

        // Assert
        $this->assertSame($a->message, $b->message);
    }

    public function testKegagalanDatabaseMerambatSebagaiException(): void
    {
        // Arrange
        $service = new AuthService($this->dbFailingOnPrepare());

        // Act + Assert
        $this->expectException(\mysqli_sql_exception::class);
        $service->login('budi@mail.com', 'rahasia123');
    }
}
