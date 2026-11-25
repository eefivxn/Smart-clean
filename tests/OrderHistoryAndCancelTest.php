<?php
declare(strict_types=1);

namespace SmartClean\Tests;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartClean\OrderService;
use SmartClean\Tests\Support\DbDoubles;

/**
 * Unit test fitur Lihat Riwayat dan Batal Pesanan (OrderService::listOrders dan cancelOrder).
 * Sumber: user/history.php dan proses/cancel_order_proses.php
 */
final class OrderHistoryAndCancelTest extends TestCase
{
    use DbDoubles;

    private function service(\mysqli $db, ?callable $logger = null): OrderService
    {
        return new OrderService($db, new DateTimeImmutable('2026-11-25'), $logger ?? static function (string $m): void {
        });
    }

    /** DB untuk pembatalan dengan jumlah baris terubah $affected. */
    private function dbCancel(int $affected): \mysqli
    {
        $db = $this->dbStub(['UPDATE orders' => $this->stmtStub(null, true)]);
        $db->method('query')->willReturn($this->resultStub(['n' => $affected]));

        return $db;
    }

    // ================================================================ Lihat riwayat

    public function testRiwayatMengembalikanSemuaPesananMilikUser(): void
    {
        // Arrange
        $rows = [
            ['id' => 12, 'service_name' => 'Deep Clean', 'status' => 'menunggu'],
            ['id' => 9,  'service_name' => 'Repaint',    'status' => 'selesai'],
        ];
        $db = $this->dbStub(['WHERE o.user_id = ?' => $this->stmtStub($this->resultStub(null, $rows))]);

        // Act
        $hasil = $this->service($db)->listOrders(7);

        // Assert
        $this->assertCount(2, $hasil);
        $this->assertSame(12, $hasil[0]['id']);
        $this->assertSame('Repaint', $hasil[1]['service_name']);
    }

    public function testRiwayatKosongMengembalikanArrayKosong(): void
    {
        // Arrange
        $db = $this->dbStub(['WHERE o.user_id = ?' => $this->stmtStub($this->resultStub(null, []))]);

        // Act
        $hasil = $this->service($db)->listOrders(7);

        // Assert
        $this->assertSame([], $hasil);
    }

    public function testRiwayatHanyaMengambilPesananMilikUserMelaluiQueryTerparameter(): void
    {
        // Arrange (Mock database: memverifikasi SQL yang dipakai)
        $db = $this->createMock(\mysqli::class);
        $db->expects($this->once())
            ->method('prepare')
            ->with($this->stringContains('WHERE o.user_id = ?'))
            ->willReturn($this->stmtStub($this->resultStub(null, [])));

        // Act
        $this->service($db)->listOrders(7);

        // Assert: verifikasi dilakukan oleh expects() pada Mock
        $this->addToAssertionCount(1);
    }

    public function testKegagalanDatabasePadaRiwayatMerambatSebagaiException(): void
    {
        // Arrange
        $service = $this->service($this->dbFailingOnPrepare());

        // Act + Assert
        $this->expectException(\mysqli_sql_exception::class);
        $service->listOrders(7);
    }

    // ================================================================ Batal pesanan: positif

    public function testPembatalanBerhasilBilaPesananMilikUserDanMasihMenunggu(): void
    {
        // Arrange
        $service = $this->service($this->dbCancel(1));

        // Act
        $result = $service->cancelOrder(7, '5', 'Salah memilih layanan');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Pesanan #5 berhasil dibatalkan.', $result->message);
        $this->assertSame(5, $result->data['order_id']);
    }

    public function testPembatalanMenjalankanSatuUpdateAtomikDenganStatementTerparameter(): void
    {
        // Arrange (Mock statement: UPDATE harus dieksekusi tepat sekali)
        $stmt = $this->createMock(\mysqli_stmt::class);
        $stmt->expects($this->once())->method('bind_param')->willReturn(true);
        $stmt->expects($this->once())->method('execute')->willReturn(true);
        $db = $this->createStub(\mysqli::class);
        $this->routePrepare($db, ["status = 'menunggu'" => $stmt]);
        $db->method('query')->willReturn($this->resultStub(['n' => 1]));

        // Act
        $result = $this->service($db)->cancelOrder(7, 5, 'Salah memilih layanan');

        // Assert
        $this->assertTrue($result->success);
    }

    /** @return array<string, array{string, bool}> */
    public static function panjangAlasanProvider(): array
    {
        return [
            '4 karakter (min-)'        => [str_repeat('a', 4), false],
            '5 karakter (min)'         => [str_repeat('a', 5), true],
            '6 karakter (min+)'        => [str_repeat('a', 6), true],
            '150 karakter (nominal)'   => [str_repeat('a', 150), true],
            '299 karakter (max-)'      => [str_repeat('a', 299), true],
            '300 karakter (max)'       => [str_repeat('a', 300), true],
            '301 karakter (max+)'      => [str_repeat('a', 301), false],
            '300 karakter multibyte'   => [str_repeat('é', 300), true],
            '301 karakter multibyte'   => [str_repeat('é', 301), false],
            'kosong'                   => ['', false],
            'hanya spasi'              => ['          ', false],
            'spasi + 3 huruf (setelah trim 3)' => ['   abc   ', false],
        ];
    }

    #[DataProvider('panjangAlasanProvider')]
    public function testBatasPanjangAlasanPembatalan5Sampai300Karakter(string $alasan, bool $diterima): void
    {
        // Arrange
        $service = $this->service($diterima ? $this->dbCancel(1) : $this->dbNeverPrepared());

        // Act
        $result = $service->cancelOrder(7, 5, $alasan);

        // Assert
        $this->assertSame($diterima, $result->success);
        if (!$diterima) {
            $this->assertSame('Alasan pembatalan harus diisi 5 sampai 300 karakter.', $result->message);
        }
    }

    // ================================================================ Batal pesanan: negatif

    /** @return array<string, array{mixed}> */
    public static function orderIdTidakValidProvider(): array
    {
        return [
            'nol'             => ['0'],
            'negatif'         => ['-3'],
            'huruf'           => ['abc'],
            'kosong'          => [''],
            'null'            => [null],
            'campuran'        => ['5x'],
            'desimal'         => ['5.5'],
        ];
    }

    #[DataProvider('orderIdTidakValidProvider')]
    public function testPembatalanDitolakBilaIdPesananTidakValid(mixed $orderId): void
    {
        // Arrange
        $service = $this->service($this->dbNeverPrepared());

        // Act
        $result = $service->cancelOrder(7, $orderId, 'Salah memilih layanan');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Pesanan tidak valid.', $result->message);
    }

    public function testPembatalanDitolakBilaPesananSudahDiprosesAtauBukanMilikUser(): void
    {
        // Arrange: UPDATE berhasil dieksekusi tetapi tidak ada baris yang terubah
        $service = $this->service($this->dbCancel(0));

        // Act
        $result = $service->cancelOrder(7, 5, 'Salah memilih layanan');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Pesanan tidak dapat dibatalkan. Mungkin sudah diproses atau bukan milik Anda.', $result->message);
    }

    public function testPembatalanGagalBilaExecuteMengembalikanFalse(): void
    {
        // Arrange
        $db = $this->dbStub(['UPDATE orders' => $this->stmtStub(null, false)]);
        $service = $this->service($db);

        // Act
        $result = $service->cancelOrder(7, 5, 'Salah memilih layanan');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal membatalkan pesanan. Silakan coba lagi.', $result->message);
    }

    public function testKolomPembatalanBelumAdaMenampilkanPetunjukMigrasi(): void
    {
        // Arrange: MySQL error 1054 = Unknown column (migrate_cancel_order.sql belum dijalankan)
        $db = $this->dbStub(['UPDATE orders' => $this->failingStmtStub("Unknown column 'cancelled_by'", 1054)]);
        $service = $this->service($db);

        // Act
        $result = $service->cancelOrder(7, 5, 'Salah memilih layanan');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame(
            'Fitur pembatalan belum siap: jalankan migrate_cancel_order.sql pada database smartclean.',
            $result->message
        );
    }

    public function testKegagalanDatabaseLainMenampilkanPesanUmumDanDicatatDiLog(): void
    {
        // Arrange (Spy sederhana untuk logger): error 1146 = tabel tidak ada, bukan 1054
        $log = [];
        $logger = function (string $pesan) use (&$log): void {
            $log[] = $pesan;
        };
        $db = $this->dbStub(['UPDATE orders' => $this->failingStmtStub("Table 'orders' doesn't exist", 1146)]);
        $service = $this->service($db, $logger);

        // Act
        $result = $service->cancelOrder(7, 5, 'Salah memilih layanan');

        // Assert: detail teknis tidak bocor ke pengguna
        $this->assertFalse($result->success);
        $this->assertSame('Gagal membatalkan pesanan. Silakan coba lagi.', $result->message);
        $this->assertCount(1, $log);
        $this->assertStringContainsString("Table 'orders' doesn't exist", $log[0]);
    }
}
