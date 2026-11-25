<?php
declare(strict_types=1);

namespace SmartClean\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartClean\ProfileService;
use SmartClean\Tests\Support\DbDoubles;

/**
 * Unit test fitur Edit Profil (ProfileService::updateProfile dan changePassword).
 * Sumber: proses/profil_proses.php dan proses/password_proses.php
 */
final class EditProfileTest extends TestCase
{
    use DbDoubles;

    private function service(\mysqli $db, ?callable $logger = null): ProfileService
    {
        return new ProfileService($db, $logger ?? static function (string $m): void {
        });
    }

    private function dbUpdateBerhasil(): \mysqli
    {
        return $this->dbStub(['UPDATE users SET name' => $this->stmtStub(null, true)]);
    }

    // ================================================================ updateProfile: positif

    public function testProfilBerhasilDiperbaruiDanNamaBaruDikembalikanUntukSession(): void
    {
        // Arrange (Mock statement: UPDATE harus dieksekusi tepat sekali)
        $stmt = $this->createMock(\mysqli_stmt::class);
        $stmt->expects($this->once())->method('bind_param')->willReturn(true);
        $stmt->expects($this->once())->method('execute')->willReturn(true);
        $service = $this->service($this->dbStub(['UPDATE users SET name' => $stmt]));

        // Act
        $result = $service->updateProfile(7, 'Muhammad Arifin', '081234567890');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Informasi pribadi berhasil diperbarui.', $result->message);
        $this->assertSame('Muhammad Arifin', $result->data['user_name']);
    }

    /** @return array<string, array{string, bool}> */
    public static function panjangNamaProvider(): array
    {
        return [
            '1 karakter (min-)'       => ['A', false],
            '2 karakter (min)'        => ['Ab', true],
            '3 karakter (min+)'       => ['Abc', true],
            '50 karakter (nominal)'   => [str_repeat('A', 50), true],
            '99 karakter (max-)'      => [str_repeat('A', 99), true],
            '100 karakter (max)'      => [str_repeat('A', 100), true],
            '101 karakter (max+)'     => [str_repeat('A', 101), false],
            '100 karakter multibyte'  => [str_repeat('é', 100), true],
            '101 karakter multibyte'  => [str_repeat('é', 101), false],
            'kosong'                  => ['', false],
            'hanya spasi'             => ['      ', false],
        ];
    }

    #[DataProvider('panjangNamaProvider')]
    public function testBatasPanjangNama2Sampai100Karakter(string $nama, bool $diterima): void
    {
        // Arrange
        $service = $this->service($diterima ? $this->dbUpdateBerhasil() : $this->dbNeverPrepared());

        // Act
        $result = $service->updateProfile(7, $nama, '');

        // Assert
        $this->assertSame($diterima, $result->success);
        if (!$diterima) {
            $this->assertSame('Nama lengkap wajib diisi, 2 sampai 100 karakter.', $result->message);
        }
    }

    public function testSpasiGandaPadaNamaDirapikan(): void
    {
        // Arrange
        $service = $this->service($this->dbUpdateBerhasil());

        // Act
        $result = $service->updateProfile(7, "  Budi \t  Santoso \n", '');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Budi Santoso', $result->data['user_name']);
    }

    // ================================================================ updateProfile: nomor HP

    /** @return array<string, array{string, bool, string}> [input, valid?, hasil normalisasi] */
    public static function nomorHpProvider(): array
    {
        return [
            'kosong (opsional)'              => ['', true, ''],
            'format 08 normal'               => ['081234567890', true, '081234567890'],
            'spasi dan tanda hubung dibuang' => ['0812-3456 7890', true, '081234567890'],
            'format 628'                     => ['6281234567890', true, '6281234567890'],
            'format +628'                    => ['+62 812-3456-7890', true, '+6281234567890'],
            '9 digit (batas bawah)'          => ['081234567', true, '081234567'],
            '15 digit (batas atas)'          => ['08' . '1234567890123', true, '081234567890123'],
            '8 digit (di bawah batas)'       => ['08123456', false, ''],
            '16 digit (di atas batas)'       => ['08' . '12345678901234', false, ''],
            'bukan angka'                    => ['abcdefghijk', false, ''],
            'awalan bukan Indonesia'         => ['0712345678901', false, ''],
            'campur huruf'                   => ['0812345abc90', false, ''],
        ];
    }

    #[DataProvider('nomorHpProvider')]
    public function testValidasiNomorHpFormatIndonesia(string $phone, bool $valid, string $dinormalisasi): void
    {
        // Arrange
        $service = $this->service($valid ? $this->dbUpdateBerhasil() : $this->dbNeverPrepared());

        // Act
        $result = $service->updateProfile(7, 'Budi', $phone);

        // Assert
        $this->assertSame($valid, $result->success);
        if ($valid) {
            $this->assertSame($dinormalisasi, $result->data['phone']);
        } else {
            $this->assertSame('Nomor HP tidak valid. Gunakan format Indonesia, contoh: 081234567890.', $result->message);
        }
    }

    // ================================================================ updateProfile: negatif

    public function testIsianDipertahankanBilaValidasiGagal(): void
    {
        // Arrange
        $service = $this->service($this->dbNeverPrepared());

        // Act
        $result = $service->updateProfile(7, 'A', ' 0812-xx ');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame(['name' => 'A', 'phone' => '0812-xx'], $result->data['old']);
    }

    public function testNamaDenganUtf8TidakValidDianggapKosong(): void
    {
        // Arrange: byte 0xC3 0x28 bukan UTF-8 yang sah
        $service = $this->service($this->dbNeverPrepared());

        // Act
        $result = $service->updateProfile(7, "\xC3\x28", '');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Nama lengkap wajib diisi, 2 sampai 100 karakter.', $result->message);
    }

    public function testNilaiNullDiperlakukanSebagaiKosong(): void
    {
        // Arrange
        $service = $this->service($this->dbNeverPrepared());

        // Act
        $result = $service->updateProfile(7, null, null);

        // Assert
        $this->assertFalse($result->success);
    }

    public function testProfilGagalDisimpanBilaExecuteMengembalikanFalse(): void
    {
        // Arrange
        $db = $this->dbStub(['UPDATE users SET name' => $this->stmtStub(null, false)]);
        $service = $this->service($db);

        // Act
        $result = $service->updateProfile(7, 'Budi', '');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal menyimpan perubahan. Silakan coba lagi.', $result->message);
    }

    public function testKegagalanDatabaseSaatUpdateProfilDicatatDiLog(): void
    {
        // Arrange (Spy sederhana untuk logger)
        $log = [];
        $logger = function (string $pesan) use (&$log): void {
            $log[] = $pesan;
        };
        $db = $this->dbStub(['UPDATE users SET name' => $this->failingStmtStub('Lock wait timeout', 1205)]);
        $service = $this->service($db, $logger);

        // Act
        $result = $service->updateProfile(7, 'Budi', '');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal menyimpan perubahan. Silakan coba lagi.', $result->message);
        $this->assertSame(['[profil] Lock wait timeout'], $log);
    }

    // ================================================================ changePassword

    private function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT, ['cost' => 4]);
    }

    /** DB dengan hash password lama $lama dan transaksi yang berjalan normal. */
    private function dbGantiPassword(string $lama = 'lama12345'): \mysqli
    {
        $db = $this->createStub(\mysqli::class);
        $db->method('begin_transaction')->willReturn(true);
        $db->method('commit')->willReturn(true);
        $this->routePrepare($db, [
            'SELECT password FROM users'  => $this->stmtStub($this->resultStub(['password' => $this->hash($lama)])),
            'UPDATE users SET password'   => $this->stmtStub(null, true),
            'DELETE FROM password_resets' => $this->stmtStub(null, true),
        ]);

        return $db;
    }

    public function testGantiPasswordBerhasilDenganCommitTransaksi(): void
    {
        // Arrange (Mock database: commit sekali, rollback tidak pernah)
        $db = $this->createMock(\mysqli::class);
        $db->expects($this->once())->method('begin_transaction')->willReturn(true);
        $db->expects($this->once())->method('commit')->willReturn(true);
        $db->expects($this->never())->method('rollback');
        $this->routePrepare($db, [
            'SELECT password FROM users'  => $this->stmtStub($this->resultStub(['password' => $this->hash('lama12345')])),
            'UPDATE users SET password'   => $this->stmtStub(null, true),
            'DELETE FROM password_resets' => $this->stmtStub(null, true),
        ]);
        $service = $this->service($db);

        // Act
        $result = $service->changePassword(7, 'lama12345', 'baru12345', 'baru12345');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Password berhasil diubah.', $result->message);
    }

    public function testGantiPasswordBerhasilDenganPasswordBaruTepat6Karakter(): void
    {
        // Arrange (batas bawah)
        $service = $this->service($this->dbGantiPassword());

        // Act
        $result = $service->changePassword(7, 'lama12345', 'abc123', 'abc123');

        // Assert
        $this->assertTrue($result->success);
    }

    /** @return array<string, array{string, string, string}> */
    public static function kolomKosongProvider(): array
    {
        return [
            'password lama kosong'  => ['', 'baru12345', 'baru12345'],
            'password baru kosong'  => ['lama12345', '', 'baru12345'],
            'konfirmasi kosong'     => ['lama12345', 'baru12345', ''],
            'semua kosong'          => ['', '', ''],
        ];
    }

    #[DataProvider('kolomKosongProvider')]
    public function testGantiPasswordDitolakBilaAdaKolomKosong(string $lama, string $baru, string $konfirmasi): void
    {
        // Arrange
        $service = $this->service($this->dbNeverPrepared());

        // Act
        $result = $service->changePassword(7, $lama, $baru, $konfirmasi);

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Semua kolom password wajib diisi.', $result->message);
    }

    public function testGantiPasswordDitolakBilaPasswordLamaSalah(): void
    {
        // Arrange
        $service = $this->service($this->dbGantiPassword('lama12345'));

        // Act
        $result = $service->changePassword(7, 'salahsalah', 'baru12345', 'baru12345');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Password lama tidak sesuai.', $result->message);
    }

    public function testGantiPasswordDitolakBilaPasswordBaruKurangDari6Karakter(): void
    {
        // Arrange
        $service = $this->service($this->dbGantiPassword());

        // Act
        $result = $service->changePassword(7, 'lama12345', 'abc12', 'abc12');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Password baru minimal 6 karakter.', $result->message);
    }

    public function testGantiPasswordDitolakBilaKonfirmasiTidakCocok(): void
    {
        // Arrange
        $service = $this->service($this->dbGantiPassword());

        // Act
        $result = $service->changePassword(7, 'lama12345', 'baru12345', 'baru12346');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Konfirmasi password baru tidak cocok.', $result->message);
    }

    public function testGantiPasswordDitolakBilaSamaDenganPasswordLama(): void
    {
        // Arrange
        $service = $this->service($this->dbGantiPassword('lama12345'));

        // Act
        $result = $service->changePassword(7, 'lama12345', 'lama12345', 'lama12345');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Password baru tidak boleh sama dengan password lama.', $result->message);
    }

    public function testGantiPasswordGagalBilaAkunTidakDitemukan(): void
    {
        // Arrange: SELECT hash tidak menemukan baris
        $db = $this->dbStub(['SELECT password FROM users' => $this->stmtStub($this->resultStub(null))]);
        $service = $this->service($db);

        // Act
        $result = $service->changePassword(7, 'lama12345', 'baru12345', 'baru12345');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal memproses permintaan. Silakan coba lagi.', $result->message);
    }

    public function testKegagalanDatabaseSaatMembacaHashDitangkapDanDicatatDiLog(): void
    {
        // Arrange (Spy sederhana untuk logger)
        $log = [];
        $logger = function (string $pesan) use (&$log): void {
            $log[] = $pesan;
        };
        $service = $this->service($this->dbFailingOnPrepare('Connection lost', 2006), $logger);

        // Act
        $result = $service->changePassword(7, 'lama12345', 'baru12345', 'baru12345');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal memproses permintaan. Silakan coba lagi.', $result->message);
        $this->assertSame(['[password] Connection lost'], $log);
    }

    public function testGantiPasswordMelakukanRollbackBilaUpdateGagal(): void
    {
        // Arrange (Mock database: rollback sekali, commit tidak pernah)
        $db = $this->createMock(\mysqli::class);
        $db->expects($this->once())->method('begin_transaction')->willReturn(true);
        $db->expects($this->once())->method('rollback')->willReturn(true);
        $db->expects($this->never())->method('commit');
        $this->routePrepare($db, [
            'SELECT password FROM users' => $this->stmtStub($this->resultStub(['password' => $this->hash('lama12345')])),
            'UPDATE users SET password'  => $this->failingStmtStub('Deadlock', 1213),
        ]);
        $service = $this->service($db);

        // Act
        $result = $service->changePassword(7, 'lama12345', 'baru12345', 'baru12345');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal menyimpan password. Coba lagi.', $result->message);
    }
}
