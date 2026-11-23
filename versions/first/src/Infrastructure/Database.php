<?php
declare(strict_types=1);
namespace STS\Infrastructure;
use PDO;

final class Database
{
    public readonly PDO $pdo;
    private bool $inTransaction = false;
    public function __construct(string $path)
    {
        if (is_link($path)) { throw new \RuntimeException('Database symlinks are forbidden'); }
        $this->pdo = new PDO('sqlite:'.$path, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA busy_timeout = 5000');
        $this->pdo->exec('PRAGMA journal_mode = WAL');
    }
    public function one(string $sql, array $args = []): ?array
    {
        $row = $this->statement($sql, $args)->fetch();
        return $row === false ? null : $row;
    }
    public function all(string $sql, array $args = []): array { return $this->statement($sql, $args)->fetchAll(); }
    public function execute(string $sql, array $args = []): int { return $this->statement($sql, $args)->rowCount(); }
    public function insert(string $sql, array $args = []): int
    {
        $this->statement($sql, $args);
        return (int)$this->pdo->lastInsertId();
    }
    private function statement(string $sql, array $args): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }
    public function transaction(callable $fn): mixed
    {
        if ($this->inTransaction) { return $fn(); }
        $this->pdo->exec('BEGIN IMMEDIATE');
        $this->inTransaction = true;
        try {
            $result = $fn();
            $this->pdo->exec('COMMIT');
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        } finally { $this->inTransaction = false; }
    }
    public function migrate(string $directory, ?int $now = null): void
    {
        $files = glob($directory.'/*.sql') ?: [];
        if ($files === []) { return; }
        $hasTable = $this->one("SELECT name FROM sqlite_master WHERE type='table' AND name='schema_migrations'") !== null;
        $applied = [];
        if ($hasTable) {
            foreach ($this->all('SELECT name FROM schema_migrations') as $row) {
                $applied[(string)$row['name']] = true;
            }
            $pending = false;
            foreach ($files as $file) {
                if (!isset($applied[basename($file)])) { $pending = true; break; }
            }
            if (!$pending) { return; }
        }
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (name TEXT PRIMARY KEY, applied_at INTEGER NOT NULL)');
        foreach ($files as $file) {
            if (isset($applied[basename($file)])) { continue; }
            $this->transaction(function () use ($file, $now): void {
                if ($this->one('SELECT name FROM schema_migrations WHERE name=?',[basename($file)])) { return; }
                $this->pdo->exec(file_get_contents($file));
                $this->execute('INSERT INTO schema_migrations(name,applied_at) VALUES(?,?)',[basename($file),$now??time()]);
            });
        }
    }
}
