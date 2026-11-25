<?php
declare(strict_types=1);

namespace SmartClean\Tests\Support;

use mysqli;
use mysqli_result;
use mysqli_stmt;

/**
 * Pembantu pembuatan Test Double untuk mysqli, mysqli_stmt, dan mysqli_result.
 * Dipakai di dalam kelas turunan PHPUnit\Framework\TestCase.
 *
 * - Stub: createStub()  -> hanya menyiapkan nilai kembalian, tanpa verifikasi pemanggilan.
 * - Mock: createMock()  -> dipakai bersama expects() untuk memverifikasi interaksi.
 */
trait DbDoubles
{
    /** Stub mysqli_result: fetch_assoc() mengembalikan $row, fetch_all() mengembalikan $all. */
    protected function resultStub(?array $row = null, array $all = []): mysqli_result
    {
        $result = $this->createStub(mysqli_result::class);
        $result->method('fetch_assoc')->willReturn($row);
        $result->method('fetch_all')->willReturn($all);

        return $result;
    }

    /** Stub mysqli_stmt yang eksekusinya berhasil/gagal dan mengembalikan $result. */
    protected function stmtStub(?mysqli_result $result = null, bool $executeOk = true): mysqli_stmt
    {
        $stmt = $this->createStub(mysqli_stmt::class);
        $stmt->method('bind_param')->willReturn(true);
        $stmt->method('execute')->willReturn($executeOk);
        $stmt->method('get_result')->willReturn($result ?? false);
        $stmt->method('close')->willReturn(true);

        return $stmt;
    }

    /** Stub mysqli_stmt yang execute()-nya melempar mysqli_sql_exception dengan kode tertentu. */
    protected function failingStmtStub(string $message = 'DB error', int $code = 0): mysqli_stmt
    {
        $stmt = $this->createStub(mysqli_stmt::class);
        $stmt->method('bind_param')->willReturn(true);
        $stmt->method('execute')->willThrowException(new \mysqli_sql_exception($message, $code));
        $stmt->method('close')->willReturn(true);

        return $stmt;
    }

    /**
     * Mengatur prepare() pada $db agar mengembalikan statement sesuai potongan SQL.
     * SQL yang tidak terdaftar menggagalkan test (LogicException), sehingga query tak terduga ketahuan.
     *
     * @param array<string, mysqli_stmt> $routes [potongan SQL => statement]
     */
    protected function routePrepare(mysqli $db, array $routes): void
    {
        $db->method('prepare')->willReturnCallback(
            function (string $sql) use ($routes) {
                foreach ($routes as $needle => $stmt) {
                    if (str_contains($sql, $needle)) {
                        return $stmt;
                    }
                }
                throw new \LogicException('SQL tidak terduga pada test: ' . $sql);
            }
        );
    }

    /** Stub mysqli dengan prepare() terarah. */
    protected function dbStub(array $routes): mysqli
    {
        $db = $this->createStub(mysqli::class);
        $this->routePrepare($db, $routes);

        return $db;
    }

    /** Mock mysqli yang tidak boleh memanggil prepare() sama sekali (validasi harus berhenti sebelum DB). */
    protected function dbNeverPrepared(): mysqli
    {
        $db = $this->createMock(mysqli::class);
        $db->expects($this->never())->method('prepare');

        return $db;
    }

    /** Stub mysqli yang prepare()-nya melempar exception (simulasi kegagalan database). */
    protected function dbFailingOnPrepare(string $message = 'Koneksi database terputus', int $code = 2006): mysqli
    {
        $db = $this->createStub(mysqli::class);
        $db->method('prepare')->willThrowException(new \mysqli_sql_exception($message, $code));

        return $db;
    }
}
