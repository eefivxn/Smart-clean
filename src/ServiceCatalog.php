<?php
declare(strict_types=1);

namespace SmartClean;

use mysqli;

/**
 * Logika inti pencarian daftar layanan (blok PHP di user/services.php).
 */
final class ServiceCatalog
{
    public const MAX_KEYWORD_LENGTH = 100;

    private const ALLOWED_SORTS = [
        'price_asc'  => 'price ASC',
        'price_desc' => 'price DESC',
        'name_asc'   => 'name ASC',
        'name_desc'  => 'name DESC',
        'duration'   => 'duration_days ASC',
    ];

    public function __construct(private readonly mysqli $db)
    {
    }

    /**
     * Membangun SQL dan parameter LIKE. Fungsi murni, sehingga mudah diuji tanpa database.
     *
     * @return array{0:string, 1:?string} [sql, nilaiLike atau null bila tanpa keyword]
     */
    public static function buildQuery(string $keyword, string $sort): array
    {
        $orderClause = self::ALLOWED_SORTS[$sort] ?? 'price ASC';

        if ($keyword !== '') {
            // Escape wildcard LIKE agar %, _ cocok secara literal
            $esc  = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
            $like = '%' . $esc . '%';
            $sql  = "SELECT * FROM services WHERE is_active = 1 AND name LIKE ? ESCAPE '!' ORDER BY $orderClause";

            return [$sql, $like];
        }

        return ["SELECT * FROM services WHERE is_active = 1 ORDER BY $orderClause", null];
    }

    /**
     * @param mixed $keyword nilai mentah dari $_GET['q']
     * @param mixed $sort    nilai mentah dari $_GET['sort']
     */
    public function search(mixed $keyword = null, mixed $sort = null): Result
    {
        $keyword = is_string($keyword) ? trim($keyword) : '';
        $sort    = is_string($sort) ? $sort : 'price_asc';
        $error   = '';

        if (mb_strlen($keyword, 'UTF-8') > self::MAX_KEYWORD_LENGTH) {
            $error   = 'Kata kunci maksimal 100 karakter.';
            $keyword = '';
        }

        [$sql, $like] = self::buildQuery($keyword, $sort);

        $stmt = $this->db->prepare($sql);
        if ($like !== null) {
            $stmt->bind_param('s', $like);
        }
        $stmt->execute();
        $services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $data = ['services' => $services, 'keyword' => $keyword];

        return $error === '' ? Result::ok('OK', $data) : Result::fail($error, $data);
    }
}
