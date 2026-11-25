<?php
declare(strict_types=1);

namespace SmartClean\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartClean\ServiceCatalog;
use SmartClean\Tests\Support\DbDoubles;

/**
 * Unit test fitur Pencarian Daftar Layanan (ServiceCatalog).
 * Sumber: blok PHP pada user/services.php
 */
final class ServiceSearchTest extends TestCase
{
    use DbDoubles;

    /** @return array<int, array<string,mixed>> */
    private function layanan(): array
    {
        return [
            ['id' => 2, 'name' => 'Deep Clean',    'price' => '45000.00'],
            ['id' => 1, 'name' => 'Regular Clean', 'price' => '25000.00'],
        ];
    }

    // ================================================================ buildQuery (fungsi murni)

    public function testBuildQueryTanpaKeywordTidakMemakaiLike(): void
    {
        // Arrange
        $keyword = '';

        // Act
        [$sql, $like] = ServiceCatalog::buildQuery($keyword, 'price_asc');

        // Assert
        $this->assertNull($like);
        $this->assertStringNotContainsString('LIKE', $sql);
        $this->assertStringContainsString('ORDER BY price ASC', $sql);
    }

    public function testBuildQueryDenganKeywordMemakaiLikeTerparameter(): void
    {
        // Arrange
        $keyword = 'Deep';

        // Act
        [$sql, $like] = ServiceCatalog::buildQuery($keyword, 'price_asc');

        // Assert
        $this->assertSame('%Deep%', $like);
        $this->assertStringContainsString("name LIKE ? ESCAPE '!'", $sql);
        $this->assertStringNotContainsString('Deep', $sql, 'Keyword tidak boleh disisipkan langsung ke SQL');
    }

    public function testBuildQueryMeloloskanWildcardLikeAgarCocokSecaraLiteral(): void
    {
        // Arrange
        $keyword = 'a%b_c!';

        // Act
        [, $like] = ServiceCatalog::buildQuery($keyword, 'price_asc');

        // Assert
        $this->assertSame('%a!%b!_c!!%', $like);
    }

    /** @return array<string, array{string, string}> */
    public static function urutanProvider(): array
    {
        return [
            'harga naik'       => ['price_asc', 'ORDER BY price ASC'],
            'harga turun'      => ['price_desc', 'ORDER BY price DESC'],
            'nama A-Z'         => ['name_asc', 'ORDER BY name ASC'],
            'nama Z-A'         => ['name_desc', 'ORDER BY name DESC'],
            'durasi'           => ['duration', 'ORDER BY duration_days ASC'],
            'tidak dikenal'    => ['drop table', 'ORDER BY price ASC'],
            'injeksi SQL'      => ['price; DROP TABLE services', 'ORDER BY price ASC'],
            'kosong'           => ['', 'ORDER BY price ASC'],
        ];
    }

    #[DataProvider('urutanProvider')]
    public function testUrutanHanyaMemakaiDaftarPutih(string $sort, string $clauseDiharapkan): void
    {
        // Arrange
        $keyword = '';

        // Act
        [$sql] = ServiceCatalog::buildQuery($keyword, $sort);

        // Assert
        $this->assertStringContainsString($clauseDiharapkan, $sql);
    }

    // ================================================================ search() - skenario positif

    public function testPencarianDenganKeywordMengembalikanLayananCocok(): void
    {
        // Arrange (Mock statement: bind_param dan execute harus dipanggil sekali)
        $stmt = $this->createMock(\mysqli_stmt::class);
        $stmt->expects($this->once())->method('bind_param')->willReturn(true);
        $stmt->expects($this->once())->method('execute')->willReturn(true);
        $stmt->method('get_result')->willReturn($this->resultStub(null, [$this->layanan()[0]]));
        $service = new ServiceCatalog($this->dbStub(['name LIKE ?' => $stmt]));

        // Act
        $result = $service->search('Deep', 'price_asc');

        // Assert
        $this->assertTrue($result->success);
        $this->assertCount(1, $result->data['services']);
        $this->assertSame('Deep Clean', $result->data['services'][0]['name']);
        $this->assertSame('Deep', $result->data['keyword']);
    }

    public function testPencarianTanpaKeywordMenampilkanSemuaLayananTanpaBindParam(): void
    {
        // Arrange (Mock statement: bind_param TIDAK boleh dipanggil karena tidak ada parameter)
        $stmt = $this->createMock(\mysqli_stmt::class);
        $stmt->expects($this->never())->method('bind_param');
        $stmt->expects($this->once())->method('execute')->willReturn(true);
        $stmt->method('get_result')->willReturn($this->resultStub(null, $this->layanan()));
        $service = new ServiceCatalog($this->dbStub(['FROM services WHERE is_active = 1 ORDER BY' => $stmt]));

        // Act
        $result = $service->search('', null);

        // Assert
        $this->assertTrue($result->success);
        $this->assertCount(2, $result->data['services']);
    }

    public function testKeywordDipangkasSpasiDiAwalDanAkhir(): void
    {
        // Arrange
        $service = new ServiceCatalog($this->dbStub(['name LIKE ?' => $this->stmtStub($this->resultStub(null, []))]));

        // Act
        $result = $service->search('   Deep   ', 'price_asc');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Deep', $result->data['keyword']);
    }

    public function testPencarianTanpaHasilMengembalikanDaftarKosong(): void
    {
        // Arrange
        $service = new ServiceCatalog($this->dbStub(['name LIKE ?' => $this->stmtStub($this->resultStub(null, []))]));

        // Act
        $result = $service->search('zzzzzz', 'price_asc');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame([], $result->data['services']);
    }

    // ================================================================ search() - batas 100 karakter

    /** @return array<string, array{string, bool}> */
    public static function panjangKeywordProvider(): array
    {
        return [
            '1 karakter (min)'          => ['a', true],
            '99 karakter (max-)'        => [str_repeat('a', 99), true],
            '100 karakter (max)'        => [str_repeat('a', 100), true],
            '101 karakter (max+)'       => [str_repeat('a', 101), false],
            '100 karakter multibyte'    => [str_repeat('é', 100), true],
            '101 karakter multibyte'    => [str_repeat('é', 101), false],
        ];
    }

    #[DataProvider('panjangKeywordProvider')]
    public function testBatasPanjangKeywordMaksimal100Karakter(string $keyword, bool $diterima): void
    {
        // Arrange
        $stmt = $this->stmtStub($this->resultStub(null, $this->layanan()));
        $db   = $this->dbStub(['FROM services' => $stmt]);
        $service = new ServiceCatalog($db);

        // Act
        $result = $service->search($keyword, 'price_asc');

        // Assert
        $this->assertSame($diterima, $result->success);
        if (!$diterima) {
            $this->assertSame('Kata kunci maksimal 100 karakter.', $result->message);
        }
    }

    public function testKeywordTerlaluPanjangDiabaikanDanSemuaLayananTetapDitampilkan(): void
    {
        // Arrange (Mock: bind_param tidak boleh dipanggil karena keyword dikosongkan)
        $stmt = $this->createMock(\mysqli_stmt::class);
        $stmt->expects($this->never())->method('bind_param');
        $stmt->expects($this->once())->method('execute')->willReturn(true);
        $stmt->method('get_result')->willReturn($this->resultStub(null, $this->layanan()));
        $service = new ServiceCatalog($this->dbStub(['FROM services' => $stmt]));

        // Act
        $result = $service->search(str_repeat('a', 101), 'price_asc');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('', $result->data['keyword']);
        $this->assertCount(2, $result->data['services']);
    }

    // ================================================================ search() - skenario negatif lain

    /** @return array<string, array{mixed}> */
    public static function inputBukanStringProvider(): array
    {
        return [
            'array'  => [['a', 'b']],
            'null'   => [null],
            'angka'  => [123],
        ];
    }

    #[DataProvider('inputBukanStringProvider')]
    public function testKeywordBukanStringDianggapKosong(mixed $keyword): void
    {
        // Arrange
        $service = new ServiceCatalog($this->dbStub(['FROM services WHERE is_active = 1 ORDER BY' => $this->stmtStub($this->resultStub(null, $this->layanan()))]));

        // Act
        $result = $service->search($keyword, 'price_asc');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('', $result->data['keyword']);
    }

    public function testKegagalanDatabaseMerambatSebagaiException(): void
    {
        // Arrange
        $service = new ServiceCatalog($this->dbFailingOnPrepare());

        // Act + Assert
        $this->expectException(\mysqli_sql_exception::class);
        $service->search('Deep', 'price_asc');
    }
}
