<?php
declare(strict_types=1);

namespace Portal;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use Throwable;

// Datenbankzugriff: nur vorbereitete Statements, Zeiten immer in UTC.
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $pdo = new PDO((string) Config::get('db.dsn'), (string) Config::get('db.user'), (string) Config::get('db.password'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET time_zone = '+00:00'");
            self::migrate($pdo);
            self::$pdo = $pdo;
        }
        return self::$pdo;
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $q = self::pdo()->prepare($sql);
        $q->execute(array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $params));
        return $q;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::run($sql, $params)->fetch() ?: null;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function value(string $sql, array $params = []): mixed
    {
        return self::run($sql, $params)->fetchColumn();
    }

    public static function lastId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    public static function tx(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function isDuplicate(PDOException $e): bool
    {
        return (int) ($e->errorInfo[1] ?? 0) === 1062;
    }

    // UTC-Zeit im Datenbankformat, auf Wunsch verschoben um Sekunden
    public static function time(int $offset = 0): string
    {
        return gmdate('Y-m-d H:i:s', time() + $offset);
    }

    public static function setMeta(string $key, string $value): void
    {
        self::run('REPLACE INTO meta (k, v) VALUES (?, ?)', [$key, $value]);
    }

    public static function meta(string $key): ?string
    {
        $v = self::value('SELECT v FROM meta WHERE k = ?', [$key]);
        return $v === false ? null : (string) $v;
    }

    // Tabellen anlegen und ändern: db/001_*.sql, db/002_*.sql … laufen je einmal, beim ersten Zugriff danach
    private static function migrate(PDO $pdo): void
    {
        $files = glob(PORTAL_ROOT . '/db/[0-9][0-9][0-9]_*.sql') ?: [];
        sort($files);
        $version = function () use ($pdo): int {
            try {
                return (int) $pdo->query("SELECT v FROM meta WHERE k = 'schema'")->fetchColumn();
            } catch (PDOException) {
                return 0;
            }
        };
        if ($version() >= count($files)) {
            return;
        }
        if ((int) $pdo->query("SELECT GET_LOCK(CONCAT(DATABASE(), '.migrate'), 20)")->fetchColumn() !== 1) {
            throw new RuntimeException('Datenbank wird gerade aktualisiert');
        }
        try {
            for ($v = $version(); $v < count($files); $v++) {
                $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents($files[$v]));
                foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                    $pdo->exec($statement);
                }
                $pdo->prepare("REPLACE INTO meta (k, v) VALUES ('schema', ?)")->execute([$v + 1]);
            }
        } finally {
            $pdo->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), '.migrate'))")->fetchColumn();
        }
    }
}
