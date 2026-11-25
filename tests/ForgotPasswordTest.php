<?php
declare(strict_types=1);

namespace SmartClean\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SmartClean\PasswordResetService;
use SmartClean\Tests\Support\DbDoubles;

/**
 * Unit test fitur Lupa Password dan Reset Password (PasswordResetService).
 * Sumber: proses/forgot_proses.php dan proses/reset_proses.php
 */
final class ForgotPasswordTest extends TestCase
{
    use DbDoubles;

    private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'; // 64 hex

    private function tokenTetap(): callable
    {
        return static fn (): string => self::TOKEN;
    }

    /** DB stub untuk permintaan reset dengan akun ada dan jumlah permintaan terakhir $n. */
    private function dbAkunAda(int $n, ?\mysqli_stmt $insert = null): \mysqli
    {
        $db = $this->dbStub([
            'SELECT id, name FROM users'          => $this->stmtStub($this->resultStub(['id' => 7, 'name' => 'Budi'])),
            'SELECT COUNT(*)'                     => $this->stmtStub($this->resultStub(['n' => $n])),
            'INSERT INTO password_resets'         => $insert ?? $this->stmtStub(null, true),
        ]);
        $db->method('query')->willReturn(true);

        return $db;
    }

    // ================================================================ Forgot (requestReset)

    public function testPermintaanResetBerhasilDiModeLokalMenampilkanLink(): void
    {
        // Arrange (Mock INSERT: token harus disimpan tepat sekali)
        $insert = $this->createMock(\mysqli_stmt::class);
        $insert->expects($this->once())->method('bind_param')->willReturn(true);
        $insert->expects($this->once())->method('execute')->willReturn(true);

        $service = new PasswordResetService($this->dbAkunAda(0, $insert), [], null, $this->tokenTetap());

        // Act
        $result = $service->requestReset('budi@mail.com');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('http://localhost/smartclean/reset_password.php?token=' . self::TOKEN, $result->data['dev_link']);
        $this->assertSame('Jika email terdaftar, link reset password sudah dibuat. Berlaku 30 menit.', $result->message);
    }

    public function testPermintaanResetDiModeProduksiMengirimEmailBukanMenampilkanLink(): void
    {
        // Arrange (Spy sederhana untuk pengirim email)
        $terkirim = [];
        $mailer   = function (string $to, string $subject, string $body, string $headers) use (&$terkirim): bool {
            $terkirim[] = compact('to', 'subject', 'body', 'headers');
            return true;
        };
        $service = new PasswordResetService(
            $this->dbAkunAda(0),
            ['dev_mode' => false],
            $mailer,
            $this->tokenTetap()
        );

        // Act
        $result = $service->requestReset('budi@mail.com');

        // Assert
        $this->assertTrue($result->success);
        $this->assertArrayNotHasKey('dev_link', $result->data);
        $this->assertCount(1, $terkirim);
        $this->assertSame('budi@mail.com', $terkirim[0]['to']);
        $this->assertStringContainsString('reset_password.php?token=' . self::TOKEN, $terkirim[0]['body']);
        $this->assertStringContainsString('Halo Budi', $terkirim[0]['body']);
    }

    public function testEmailTidakTerdaftarMendapatPesanSamaTanpaMembuatToken(): void
    {
        // Arrange: hanya SELECT user yang boleh dipanggil. INSERT token tidak terdaftar
        // sehingga akan memicu LogicException bila dipanggil.
        $dbTakAda = $this->dbStub(['SELECT id, name FROM users' => $this->stmtStub($this->resultStub(null))]);
        $dbAda    = $this->dbAkunAda(0);

        // Act
        $takAda = (new PasswordResetService($dbTakAda, [], null, $this->tokenTetap()))->requestReset('hantu@mail.com');
        $ada    = (new PasswordResetService($dbAda, [], null, $this->tokenTetap()))->requestReset('budi@mail.com');

        // Assert: tidak membocorkan apakah email terdaftar
        $this->assertTrue($takAda->success);
        $this->assertSame($ada->message, $takAda->message);
        $this->assertArrayNotHasKey('dev_link', $takAda->data);
    }

    /** @return array<string, array{string}> */
    public static function emailTidakValidProvider(): array
    {
        return [
            'kosong'          => [''],
            'tanpa at'        => ['budimail.com'],
            'tanpa domain'    => ['budi@'],
            'hanya spasi'     => ['   '],
        ];
    }

    #[DataProvider('emailTidakValidProvider')]
    public function testPermintaanResetDitolakBilaFormatEmailTidakValid(string $email): void
    {
        // Arrange
        $service = new PasswordResetService($this->dbNeverPrepared());

        // Act
        $result = $service->requestReset($email);

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Format email tidak valid.', $result->message);
    }

    /** @return array<string, array{int, bool}> [jumlah permintaan 15 menit terakhir, diizinkan?] */
    public static function batasPermintaanProvider(): array
    {
        return [
            '0 permintaan'                => [0, true],
            '2 permintaan (batas bawah)'  => [2, true],
            '3 permintaan (kena batas)'   => [3, false],
            '5 permintaan'                => [5, false],
        ];
    }

    #[DataProvider('batasPermintaanProvider')]
    public function testPembatasanMaksimal3PermintaanPer15Menit(int $jumlah, bool $diizinkan): void
    {
        // Arrange
        $service = new PasswordResetService($this->dbAkunAda($jumlah), [], null, $this->tokenTetap());

        // Act
        $result = $service->requestReset('budi@mail.com');

        // Assert
        $this->assertSame($diizinkan, $result->success);
        if (!$diizinkan) {
            $this->assertSame('Terlalu banyak permintaan. Coba lagi dalam 15 menit.', $result->message);
        }
    }

    public function testKegagalanDatabasePadaPermintaanResetMerambatSebagaiException(): void
    {
        // Arrange
        $service = new PasswordResetService($this->dbFailingOnPrepare());

        // Act + Assert
        $this->expectException(\mysqli_sql_exception::class);
        $service->requestReset('budi@mail.com');
    }

    // ================================================================ Reset (resetPassword)

    /** @return array<string, array{string}> */
    public static function tokenTidakValidProvider(): array
    {
        return [
            'kosong'              => [''],
            'terlalu pendek'      => ['abc123'],
            '63 karakter'         => [str_repeat('a', 63)],
            '65 karakter'         => [str_repeat('a', 65)],
            'huruf besar'         => [str_repeat('A', 64)],
            'karakter non-hex'    => [str_repeat('g', 64)],
        ];
    }

    #[DataProvider('tokenTidakValidProvider')]
    public function testResetDitolakBilaFormatTokenTidakValid(string $token): void
    {
        // Arrange
        $service = new PasswordResetService($this->dbNeverPrepared());

        // Act
        $result = $service->resetPassword($token, 'passwordBaru1', 'passwordBaru1');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Link reset tidak valid.', $result->message);
    }

    public function testResetDitolakBilaPasswordKurangDari6Karakter(): void
    {
        // Arrange
        $service = new PasswordResetService($this->dbNeverPrepared());

        // Act
        $result = $service->resetPassword(self::TOKEN, 'abc12', 'abc12');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Password minimal 6 karakter.', $result->message);
    }

    public function testResetDitolakBilaKonfirmasiPasswordTidakCocok(): void
    {
        // Arrange
        $service = new PasswordResetService($this->dbNeverPrepared());

        // Act
        $result = $service->resetPassword(self::TOKEN, 'passwordBaru1', 'passwordBaru2');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Konfirmasi password tidak cocok.', $result->message);
    }

    public function testResetDitolakBilaTokenKedaluwarsaAtauSudahDipakai(): void
    {
        // Arrange: SELECT token tidak menemukan baris
        $db      = $this->dbStub(['SELECT user_id FROM password_resets' => $this->stmtStub($this->resultStub(null))]);
        $service = new PasswordResetService($db);

        // Act
        $result = $service->resetPassword(self::TOKEN, 'passwordBaru1', 'passwordBaru1');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Link reset sudah kedaluwarsa atau pernah dipakai. Minta link baru.', $result->message);
    }

    public function testResetBerhasilMengubahPasswordDanMenghapusSemuaToken(): void
    {
        // Arrange (Mock database: transaksi harus commit sekali dan tidak rollback)
        $db = $this->createMock(\mysqli::class);
        $db->expects($this->once())->method('begin_transaction')->willReturn(true);
        $db->expects($this->once())->method('commit')->willReturn(true);
        $db->expects($this->never())->method('rollback');
        $this->routePrepare($db, [
            'SELECT user_id FROM password_resets' => $this->stmtStub($this->resultStub(['user_id' => 7])),
            'UPDATE users SET password'           => $this->stmtStub(null, true),
            'DELETE FROM password_resets'         => $this->stmtStub(null, true),
        ]);
        $service = new PasswordResetService($db);

        // Act
        $result = $service->resetPassword(self::TOKEN, 'passwordBaru1', 'passwordBaru1');

        // Assert
        $this->assertTrue($result->success);
        $this->assertSame('Password berhasil diubah. Silakan masuk dengan password baru.', $result->message);
    }

    public function testResetBerhasilDenganPasswordTepat6Karakter(): void
    {
        // Arrange (batas bawah panjang password)
        $db = $this->createStub(\mysqli::class);
        $db->method('begin_transaction')->willReturn(true);
        $db->method('commit')->willReturn(true);
        $this->routePrepare($db, [
            'SELECT user_id FROM password_resets' => $this->stmtStub($this->resultStub(['user_id' => 7])),
            'UPDATE users SET password'           => $this->stmtStub(null, true),
            'DELETE FROM password_resets'         => $this->stmtStub(null, true),
        ]);
        $service = new PasswordResetService($db);

        // Act
        $result = $service->resetPassword(self::TOKEN, 'abc123', 'abc123');

        // Assert
        $this->assertTrue($result->success);
    }

    public function testResetGagalMelakukanRollbackBilaUpdateMelemparException(): void
    {
        // Arrange (Mock database: rollback harus dipanggil, commit tidak boleh)
        $db = $this->createMock(\mysqli::class);
        $db->expects($this->once())->method('begin_transaction')->willReturn(true);
        $db->expects($this->once())->method('rollback')->willReturn(true);
        $db->expects($this->never())->method('commit');
        $this->routePrepare($db, [
            'SELECT user_id FROM password_resets' => $this->stmtStub($this->resultStub(['user_id' => 7])),
            'UPDATE users SET password'           => $this->failingStmtStub('Deadlock', 1213),
        ]);
        $service = new PasswordResetService($db);

        // Act
        $result = $service->resetPassword(self::TOKEN, 'passwordBaru1', 'passwordBaru1');

        // Assert
        $this->assertFalse($result->success);
        $this->assertSame('Gagal menyimpan password. Coba lagi.', $result->message);
    }
}
