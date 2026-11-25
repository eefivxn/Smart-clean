<?php
declare(strict_types=1);

namespace SmartClean\Tests;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartClean\OrderService;
use SmartClean\Tests\Support\DbDoubles;

/**
 * Unit test fitur Buat Pesanan (OrderService::createOrder).
 * Sumber: proses/order_proses.php
 *
 * "Hari ini" dibekukan pada 2026-11-25 agar validasi tanggal deterministik.
 */
final class CreateOrderTest extends TestCase
{
    use DbDoubles;

    private function hariIni(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-11-25');
    }

    private function inputValid(array $override = []): array
    {
        return array_merge([
            'service_id'     => '1',
            'order_date'     => '2026-11-26',
            'quantity'       => '2',
            'payment_method' => 'qris',
            'notes'          => '',
        ], $override);
    }

    private function layananRow(): array
    {
        return ['price' => '45000.00', 'duration_days' => '3'];
    }

    /** DB yang menemukan layanan dan sukses menyimpan pesanan. */
    private function dbSukses(): \mysqli
    {
        return $this->dbStub([
            'FROM services WHERE id' => $this->stmtStub($this->resultStub($this->layananRow())),
            'INSERT INTO orders'     => $this->stmtStub(null, true),
        ]);
    }

    // ---------------------------------------------------------------- skenario positif

    public function testPesananValidBerhasilDibuatDenganTotalDanTanggalAmbilBenar(): void
    {
        // Arrange (Mock INSERT: harus dieksekusi tepat sekali)
        $insert = $this->createMock(\mysqli_stmt::class);
        $insert->expects($this->once())->method('bind_param')->willReturn(true);
        $insert->expects($this->once())->method('execute')->willReturn(true);
        $db = $this->dbStub([
            'FROM services WHERE id' => $this->stmtStub($this->resultStub($this->layananRow())),
            'INSERT INTO orders'     => $insert,
        ]);
        $service = new OrderService($db, $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid());

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Pesanan berhasil dibuat! Kami akan segera memproses sepatu Anda.', $result->message);
        $this->assertEqualsWithDelta(90000.0, $result->data['total_price'], 0.001);
        $this->assertSame('2026-11-29', $result->data['pickup_date']);
    }

    /** @return array<string, array{string}> */
    public static function quantityValidProvider(): array
    {
        return [
            'min (1)'                 => ['1'],
            'min+ (2)'                => ['2'],
            'nominal (10)'            => ['10'],
            'max- (19)'               => ['19'],
            'max (20)'                => ['20'],
            'dengan spasi di tepi'    => [' 5 '],
        ];
    }

    #[DataProvider('quantityValidProvider')]
    public function testJumlahSepatuDiTitikBatasValidDiterima(string $quantity): void
    {
        // Arrange
        $service = new OrderService($this->dbSukses(), $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid(['quantity' => $quantity]));

        // Assert
        $this->assertTrue($result->success);
    }

    /** @return array<string, array{string}> */
    public static function metodeBayarValidProvider(): array
    {
        return ['transfer_bank' => ['transfer_bank'], 'ewallet' => ['ewallet'], 'qris' => ['qris'], 'cod' => ['cod']];
    }

    #[DataProvider('metodeBayarValidProvider')]
    public function testSemuaMetodePembayaranDiDaftarPutihDiterima(string $metode): void
    {
        // Arrange
        $service = new OrderService($this->dbSukses(), $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid(['payment_method' => $metode]));

        // Assert
        $this->assertTrue($result->success);
    }

    /** @return array<string, array{string}> */
    public static function tanggalValidProvider(): array
    {
        return [
            'hari ini (batas bawah)'        => ['2026-11-25'],
            'besok'                         => ['2026-11-26'],
            '1 tahun ke depan (batas atas)' => ['2027-11-25'],
        ];
    }

    #[DataProvider('tanggalValidProvider')]
    public function testTanggalAntarDiTitikBatasValidDiterima(string $tanggal): void
    {
        // Arrange
        $service = new OrderService($this->dbSukses(), $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid(['order_date' => $tanggal]));

        // Assert
        $this->assertTrue($result->success);
    }

    public function testCatatanTepat500KarakterDiterima(): void
    {
        // Arrange
        $service = new OrderService($this->dbSukses(), $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid(['notes' => str_repeat('a', 500)]));

        // Assert
        $this->assertTrue($result->success);
    }

    // ---------------------------------------------------------------- skenario negatif: validasi

    /** @return array<string, array{array<string,mixed>, string}> */
    public static function inputTidakValidProvider(): array
    {
        $bulat  = 'Jumlah sepatu harus berupa bilangan bulat.';
        $rentang = 'Jumlah sepatu harus antara 1 sampai 20 pasang.';
        $tgl    = 'Format tanggal tidak valid.';

        return [
            'quantity non-numerik'      => [['quantity' => 'abc'], $bulat],
            'quantity kosong'           => [['quantity' => ''], $bulat],
            'quantity desimal'          => [['quantity' => '1.5'], $bulat],
            'quantity negatif'          => [['quantity' => '-1'], $bulat],
            'quantity berupa array'     => [['quantity' => ['1']], $bulat],
            'quantity 0 (min-)'         => [['quantity' => '0'], $rentang],
            'quantity 21 (max+)'        => [['quantity' => '21'], $rentang],
            'quantity sangat besar'     => [['quantity' => '9999'], $rentang],
            'metode bayar kosong'       => [['payment_method' => ''], 'Silakan pilih metode pembayaran terlebih dahulu.'],
            'metode bayar tidak dikenal' => [['payment_method' => 'cash'], 'Silakan pilih metode pembayaran terlebih dahulu.'],
            'metode bayar beda kapital' => [['payment_method' => 'QRIS'], 'Silakan pilih metode pembayaran terlebih dahulu.'],
            'layanan 0'                 => [['service_id' => '0'], 'Silakan pilih layanan terlebih dahulu.'],
            'layanan non-numerik'       => [['service_id' => 'abc'], 'Silakan pilih layanan terlebih dahulu.'],
            'tanggal kosong'            => [['order_date' => ''], $tgl],
            'tanggal format salah'      => [['order_date' => '26-11-2026'], $tgl],
            'tanggal pakai garis miring' => [['order_date' => '2026/11/26'], $tgl],
            'tanggal tidak ada di kalender' => [['order_date' => '2026-02-30'], $tgl],
            'tanggal kemarin'           => [['order_date' => '2026-11-24'], 'Tanggal antar tidak boleh sebelum hari ini.'],
            'tanggal lebih dari 1 tahun' => [['order_date' => '2027-11-26'], 'Tanggal antar tidak valid.'],
            'catatan 501 karakter'      => [['notes' => str_repeat('a', 501)], 'Catatan maksimal 500 karakter.'],
        ];
    }

    #[DataProvider('inputTidakValidProvider')]
    public function testInputTidakValidDitolakSebelumMenyentuhDatabase(array $override, string $pesanDiharapkan): void
    {
        // Arrange
        $service = new OrderService($this->dbNeverPrepared(), $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid($override));

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame($pesanDiharapkan, $result->message);
    }

    public function testCatatan500KarakterMultibyteDiterimaKarenaDihitungPerKarakterBukanByte(): void
    {
        // Arrange: 500 karakter "é" = 1000 byte
        $service = new OrderService($this->dbSukses(), $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid(['notes' => str_repeat('é', 500)]));

        // Assert
        $this->assertTrue($result->success);
    }

    // ---------------------------------------------------------------- skenario negatif: database

    public function testPesananDitolakBilaLayananTidakDitemukanAtauTidakAktif(): void
    {
        // Arrange: INSERT tidak boleh dijalankan (Mock never)
        $insert = $this->createMock(\mysqli_stmt::class);
        $insert->expects($this->never())->method('execute');
        $db = $this->dbStub([
            'FROM services WHERE id' => $this->stmtStub($this->resultStub(null)),
            'INSERT INTO orders'     => $insert,
        ]);
        $service = new OrderService($db, $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid());

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Layanan tidak ditemukan atau tidak aktif.', $result->message);
    }

    public function testPesananGagalBilaInsertDitolakDatabase(): void
    {
        // Arrange: execute() mengembalikan false
        $db = $this->dbStub([
            'FROM services WHERE id' => $this->stmtStub($this->resultStub($this->layananRow())),
            'INSERT INTO orders'     => $this->stmtStub(null, false),
        ]);
        $service = new OrderService($db, $this->hariIni());

        // Act
        $result = $service->createOrder(7, $this->inputValid());

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal membuat pesanan. Silakan coba lagi.', $result->message);
    }

    public function testKegagalanDatabaseSaatInsertDitangkapDanDicatatDiLog(): void
    {
        // Arrange (Spy sederhana untuk logger)
        $log = [];
        $logger = function (string $pesan) use (&$log): void {
            $log[] = $pesan;
        };
        $db = $this->dbStub([
            'FROM services WHERE id' => $this->stmtStub($this->resultStub($this->layananRow())),
            'INSERT INTO orders'     => $this->failingStmtStub('Connection lost', 2006),
        ]);
        $service = new OrderService($db, $this->hariIni(), $logger);

        // Act
        $result = $service->createOrder(7, $this->inputValid());

        // Assert: pengguna hanya melihat pesan umum, detail teknis hanya di log
        $this->assertFalse($result->success);
        $this->assertSame('Gagal membuat pesanan. Silakan coba lagi.', $result->message);
        $this->assertSame(['[order] Connection lost'], $log);
    }
}
