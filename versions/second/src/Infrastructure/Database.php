<?php
declare(strict_types=1);

namespace STS\Infrastructure;

use PDO;
use STS\Shared\Clock;

final class Database
{
    public readonly PDO $pdo;
    private readonly string $path;
    private readonly bool $dbExistedAtConstruct;
    private bool $inTransaction = false;

    public function __construct(string $path)
    {
        if (is_link($path)) {
            throw new \RuntimeException('Database symlinks are forbidden');
        }
        $this->path = $path;
        $this->dbExistedAtConstruct = ($path !== ':memory:') && is_file($path);
        $this->pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA busy_timeout = 5000');
        $this->pdo->exec('PRAGMA journal_mode = WAL');
    }

    public function one(string $sql, array $args = []): ?array
    {
        $row = $this->statement($sql, $args)->fetch();
        return $row === false ? null : $row;
    }

    public function all(string $sql, array $args = []): array
    {
        return $this->statement($sql, $args)->fetchAll();
    }

    public function execute(string $sql, array $args = []): int
    {
        return $this->statement($sql, $args)->rowCount();
    }

    public function insert(string $sql, array $args = []): int
    {
        $this->statement($sql, $args);
        return (int) $this->pdo->lastInsertId();
    }

    private function statement(string $sql, array $args): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public function transaction(callable $fn): mixed
    {
        if ($this->inTransaction) {
            return $fn();
        }
        $this->pdo->exec('BEGIN IMMEDIATE');
        $this->inTransaction = true;
        try {
            $result = $fn();
            $this->pdo->exec('COMMIT');
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        } finally {
            $this->inTransaction = false;
        }
    }

    public function migrate(string $directory, Clock|int|null $clock = null): void
    {
        $files = glob($directory . '/*.sql') ?: [];
        if ($files === []) {
            return;
        }
        sort($files, SORT_STRING);

        $stampPath = null;
        $sig = null;
        if ($this->path !== ':memory:') {
            $sigParts = [];
            foreach ($files as $file) {
                $sigParts[] = basename($file) . ':' . (string) (@filemtime($file) ?: 0) . ':' . (string) (@filesize($file) ?: 0);
            }
            $sig = hash('sha256', implode('|', $sigParts));
            $stampPath = dirname($this->path) . '/.migrations.' . substr(hash('sha256', $this->path), 0, 12) . '.stamp';
            if ($this->dbExistedAtConstruct && is_file($stampPath) && !is_link($stampPath)) {
                $cached = @file_get_contents($stampPath);
                if (is_string($cached) && hash_equals(trim($cached), $sig)) {
                    return;
                }
            }
        }

        $hasTable = $this->one("SELECT name FROM sqlite_master WHERE type='table' AND name='_migrations'") !== null;
        $applied = [];
        if ($hasTable) {
            foreach ($this->all('SELECT name FROM _migrations') as $row) {
                $applied[(string) $row['name']] = true;
            }
            $pending = false;
            foreach ($files as $file) {
                if (!isset($applied[basename($file)])) {
                    $pending = true;
                    break;
                }
            }
            if (!$pending) {
                if ($stampPath !== null && $sig !== null) {
                    @file_put_contents($stampPath . '.tmp', $sig . "\n");
                    @chmod($stampPath . '.tmp', 0600);
                    @rename($stampPath . '.tmp', $stampPath);
                }
                return;
            }
        }

        $this->pdo->exec('CREATE TABLE IF NOT EXISTS _migrations (name TEXT PRIMARY KEY, applied_at INTEGER NOT NULL)');
        $now = $clock instanceof Clock ? $clock->now() : ($clock ?? time());

        foreach ($files as $file) {
            $name = basename($file);
            if (isset($applied[$name])) {
                continue;
            }
            $this->transaction(function () use ($file, $name, $now): void {
                if ($this->one('SELECT name FROM _migrations WHERE name = ?', [$name]) !== null) {
                    return;
                }
                $sql = file_get_contents($file);
                if ($sql === false) {
                    throw new \RuntimeException('Migration file could not be read: ' . $name);
                }
                $this->pdo->exec($sql);
                $this->execute('INSERT INTO _migrations(name, applied_at) VALUES(?, ?)', [$name, $now]);
            });
        }

        if ($stampPath !== null && $sig !== null) {
            @file_put_contents($stampPath . '.tmp', $sig . "\n");
            @chmod($stampPath . '.tmp', 0600);
            @rename($stampPath . '.tmp', $stampPath);
        }
    }

    public function backup(string $dest): void
    {
        if (str_contains($dest, "\0") || str_contains($dest, '..') || is_link($dest)) {
            throw new \InvalidArgumentException('Invalid backup destination');
        }
        if (file_exists($dest)) {
            throw new \RuntimeException('Backup destination already exists');
        }
        $parent = dirname($dest);
        if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
            throw new \RuntimeException('Cannot create backup parent directory');
        }
        $stmt = $this->pdo->prepare('VACUUM INTO ?');
        $stmt->execute([$dest]);
        chmod($dest, 0600);
        self::verifySqlite($dest);
    }

    public static function restore(string $src, string $dest): void
    {
        if (str_contains($src, "\0") || str_contains($src, '..') || is_link($src)
            || str_contains($dest, "\0") || str_contains($dest, '..') || is_link($dest)) {
            throw new \InvalidArgumentException('Invalid restore path');
        }
        if (!is_file($src)) {
            throw new \RuntimeException('Backup source not found');
        }
        if (file_exists($dest)) {
            throw new \RuntimeException('Restore destination already exists');
        }
        $parent = dirname($dest);
        if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
            throw new \RuntimeException('Cannot create restore parent directory');
        }
        $pdo = self::verifySqlite($src);
        $stmt = $pdo->prepare('VACUUM INTO ?');
        $stmt->execute([$dest]);
        chmod($dest, 0600);
        self::verifySqlite($dest);
    }

    public static function verifySqlite(string $path): PDO
    {
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if ($pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
            throw new \RuntimeException('SQLite integrity check failed');
        }
        if ($pdo->query('PRAGMA foreign_key_check')->fetchAll() !== []) {
            throw new \RuntimeException('SQLite foreign key check failed');
        }
        if (!$pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='_migrations'")->fetchColumn()) {
            throw new \RuntimeException('Not a valid STS v2 database');
        }
        return $pdo;
    }
}
