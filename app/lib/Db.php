<?php
declare(strict_types=1);

/**
 * PDO 래퍼. 모든 쿼리는 prepared statement 로 실행합니다.
 * 테이블 이름은 Db::t() / Db::bt() 로만 만들어야 합니다 (식별자 검증 + 백틱).
 */
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect((string) cfg('db.dsn'), (string) cfg('db.user'), (string) cfg('db.pass'));
        }
        return self::$pdo;
    }

    public static function connect(string $dsn, string $user, string $pass, string $charset = 'utf8mb4'): PDO
    {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
        $pdo->exec('SET NAMES ' . $charset);
        if ($charset === 'utf8mb4') {
            $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        }
        return $pdo;
    }

    public static function setPdo(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    /** 공통 테이블 이름 (member_table, group_table, admin_table, get_memo ...) */
    public static function t(string $name): string
    {
        if (!preg_match('/^[a-z_]+$/', $name)) {
            throw new InvalidArgumentException('bad table');
        }
        return '`' . self::prefix() . $name . '`';
    }

    /** 게시판별 테이블 이름: '' = 본문, 'comment', 'category' */
    public static function bt(string $boardId, string $kind = ''): string
    {
        if (!valid_board_id($boardId)) {
            throw new InvalidArgumentException('bad board id');
        }
        $base = match ($kind) {
            ''         => 'board_',
            'comment'  => 'board_comment_',
            'category' => 'board_category_',
            default    => throw new InvalidArgumentException('bad kind'),
        };
        return '`' . self::prefix() . $base . $boardId . '`';
    }

    public static function prefix(): string
    {
        $p = (string) cfg('prefix', 'zetyx_');
        if (!preg_match('/^[A-Za-z0-9_]{0,20}$/', $p)) {
            throw new RuntimeException('bad prefix');
        }
        return $p;
    }

    public static function q(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute(array_values($params));
        return $st;
    }

    public static function row(string $sql, array $params = []): ?array
    {
        $r = self::q($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::q($sql, $params)->fetchAll();
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $v = self::q($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function exec(string $sql, array $params = []): int
    {
        return self::q($sql, $params)->rowCount();
    }

    public static function lastId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    /**
     * 트랜잭션 + 이름 있는 잠금 (게시판 글 순서(headnum) 계산 등 동시성 보호)
     */
    public static function tx(callable $fn, ?string $lock = null): mixed
    {
        $pdo = self::pdo();
        if ($lock !== null) {
            $ok = self::val('SELECT GET_LOCK(?, 10)', [$lock]);
            if ((int) $ok !== 1) {
                throw new RuntimeException('잠금을 얻지 못했습니다');
            }
        }
        $pdo->beginTransaction();
        try {
            $r = $fn();
            $pdo->commit();
            return $r;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            if ($lock !== null) {
                self::val('SELECT RELEASE_LOCK(?)', [$lock]);
            }
        }
    }

    public static function tableExists(string $rawName): bool
    {
        return (bool) self::val('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$rawName]);
    }
}
