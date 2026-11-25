<?php
declare(strict_types=1);

namespace SmartClean\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartClean\HelpService;
use SmartClean\Tests\Support\DbDoubles;

/**
 * Unit test fitur Bantuan (HelpService::submit).
 * Sumber: user/bantuan.php dan proses/bantuan_proses.php
 */
final class HelpCenterTest extends TestCase
{
    use DbDoubles;

    private function service(\mysqli $db, ?callable $logger = null): HelpService
    {
        return new HelpService($db, $logger ?? static function (string $m): void {
        });
    }

    private function dbInsertBerhasil(): \mysqli
    {
        return $this->dbStub(['INSERT INTO help_messages' => $this->stmtStub(null, true)]);
    }

    // ---------------------------------------------------------------- skenario positif

    public function testPesanValidBerhasilDikirim(): void
    {
        // Arrange (Mock statement: INSERT harus dieksekusi tepat sekali)
        $stmt = $this->createMock(\mysqli_stmt::class);
        $stmt->expects($this->once())->method('bind_param')->willReturn(true);
        $stmt->expects($this->once())->method('execute')->willReturn(true);
        $service = $this->service($this->dbStub(['INSERT INTO help_messages' => $stmt]));

        // Act
        $result = $service->submit(7, 'Pesanan saya belum diproses sejak kemarin.');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Pesan bantuan berhasil dikirim.', $result->message);
        $this->assertArrayNotHasKey('old', $result->data);
    }

    /** @return array<string, array{string, bool}> */
    public static function panjangPesanProvider(): array
    {
        return [
            '9 karakter (min-)'       => [str_repeat('a', 9), false],
            '10 karakter (min)'       => [str_repeat('a', 10), true],
            '11 karakter (min+)'      => [str_repeat('a', 11), true],
            '255 karakter (nominal)'  => [str_repeat('a', 255), true],
            '499 karakter (max-)'     => [str_repeat('a', 499), true],
            '500 karakter (max)'      => [str_repeat('a', 500), true],
            '501 karakter (max+)'     => [str_repeat('a', 501), false],
            '500 karakter multibyte'  => [str_repeat('é', 500), true],
            '501 karakter multibyte'  => [str_repeat('é', 501), false],
            'kosong'                  => ['', false],
            'hanya spasi'             => ['            ', false],
            'spasi + 9 huruf'         => ['   ' . str_repeat('a', 9) . '   ', false],
        ];
    }

    #[DataProvider('panjangPesanProvider')]
    public function testBatasPanjangPesanBantuan10Sampai500Karakter(string $pesan, bool $diterima): void
    {
        // Arrange
        $service = $this->service($diterima ? $this->dbInsertBerhasil() : $this->dbNeverPrepared());

        // Act
        $result = $service->submit(7, $pesan);

        // Assert
        $this->assertSame($diterima, $result->success);
        if (!$diterima) {
            $this->assertSame('Pesan bantuan harus diisi 10 sampai 500 karakter.', $result->message);
        }
    }

    // ---------------------------------------------------------------- skenario negatif

    public function testPesanTidakValidDitolakDanIsianDipertahankanUntukForm(): void
    {
        // Arrange
        $service = $this->service($this->dbNeverPrepared());

        // Act
        $result = $service->submit(7, '   pendek   ');

        // Assert: isian (sudah di-trim) dikembalikan agar form tidak kosong kembali
        $this->assertFalse($result->success);
        $this->assertSame('pendek', $result->data['old']);
    }

    public function testNilaiNullDiperlakukanSebagaiKosong(): void
    {
        // Arrange
        $service = $this->service($this->dbNeverPrepared());

        // Act
        $result = $service->submit(7, null);

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Pesan bantuan harus diisi 10 sampai 500 karakter.', $result->message);
    }

    public function testTabelBantuanBelumAdaMenampilkanPetunjukMigrasi(): void
    {
        // Arrange: MySQL error 1146 = Table doesn't exist (migrate_help_messages.sql belum dijalankan)
        $db = $this->dbStub(['INSERT INTO help_messages' => $this->failingStmtStub("Table 'help_messages' doesn't exist", 1146)]);
        $service = $this->service($db);

        // Act
        $result = $service->submit(7, 'Pesanan saya belum diproses sejak kemarin.');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame(
            'Fitur pesan bantuan belum siap: jalankan migrate_help_messages.sql pada database smartclean.',
            $result->message
        );
        $this->assertSame('Pesanan saya belum diproses sejak kemarin.', $result->data['old']);
    }

    public function testKegagalanDatabaseLainMenampilkanPesanUmumDanDicatatDiLog(): void
    {
        // Arrange (Spy sederhana untuk logger)
        $log = [];
        $logger = function (string $pesan) use (&$log): void {
            $log[] = $pesan;
        };
        $db = $this->dbStub(['INSERT INTO help_messages' => $this->failingStmtStub('MySQL server has gone away', 2006)]);
        $service = $this->service($db, $logger);

        // Act
        $result = $service->submit(7, 'Pesanan saya belum diproses sejak kemarin.');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal mengirim pesan. Silakan coba lagi.', $result->message);
        $this->assertSame(['[bantuan] MySQL server has gone away'], $log);
    }

    public function testGagalBilaExecuteMengembalikanFalse(): void
    {
        // Arrange
        $db = $this->dbStub(['INSERT INTO help_messages' => $this->stmtStub(null, false)]);
        $service = $this->service($db);

        // Act
        $result = $service->submit(7, 'Pesanan saya belum diproses sejak kemarin.');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal mengirim pesan. Silakan coba lagi.', $result->message);
    }
}
