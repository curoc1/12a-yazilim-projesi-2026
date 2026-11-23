<?php
declare(strict_types=1);

namespace STS\Identity;

use STS\Infrastructure\Database;

final class UserRepository
{
    public function __construct(private Database $db) {}

    public function byId(int $id): ?array
    {
        return $this->db->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function byIdentifier(string $identifier): ?array
    {
        $trimmed = trim($identifier);
        if ($trimmed === '') {
            return null;
        }
        $lower = strtolower($trimmed);
        $phone = self::normalizePhoneCandidate($trimmed);
        if ($phone !== null) {
            return $this->db->one(
                'SELECT * FROM users WHERE username = ? COLLATE NOCASE OR email = ? COLLATE NOCASE OR phone_login = ?',
                [$lower, $lower, $phone]
            );
        }
        return $this->db->one(
            'SELECT * FROM users WHERE username = ? COLLATE NOCASE OR email = ? COLLATE NOCASE',
            [$lower, $lower]
        );
    }

    public static function normalizePhoneCandidate(string $raw): ?string
    {
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', trim($raw)) ?? '';
        if ($cleaned === '' || preg_match('/^\+?[0-9]+$/', $cleaned) !== 1) {
            return null;
        }
        if (str_starts_with($cleaned, '+90')) {
            $cleaned = substr($cleaned, 3);
        } elseif (str_starts_with($cleaned, '0090')) {
            $cleaned = substr($cleaned, 4);
        } elseif (strlen($cleaned) === 12 && str_starts_with($cleaned, '90')) {
            $cleaned = substr($cleaned, 2);
        }
        if (str_starts_with($cleaned, '0')) {
            $cleaned = substr($cleaned, 1);
        }
        return preg_match('/^5[0-9]{9}$/', $cleaned) === 1 ? $cleaned : null;
    }

    public static function safe(array $row): array
    {
        unset($row['password_hash']);
        return $row;
    }

    public function list(): array
    {
        $rows = $this->db->all(
            "SELECT u.*,
                COALESCE(s.full_name, t.full_name, g.full_name, o.full_name, u.username) AS full_name,
                COALESCE(s.student_no, '') AS student_no,
                COALESCE(sc.name, '') AS class_name,
                COALESCE(cc.name, '') AS category_name,
                COALESCE(d.name, td.name, '') AS department_name,
                COALESCE(sch.name, tsch.name, '') AS school_name,
                COALESCE(NULLIF(s.phone, ''), NULLIF(t.phone, ''), g.phone, NULLIF(o.phone, ''), '') AS phone
            FROM users u
            LEFT JOIN students s ON s.user_id = u.id
            LEFT JOIN school_classes sc ON sc.id = s.class_id
            LEFT JOIN class_categories cc ON cc.id = sc.category_id
            LEFT JOIN departments d ON d.id = s.department_id
            LEFT JOIN schools sch ON sch.id = s.school_id
            LEFT JOIN teachers t ON t.user_id = u.id
            LEFT JOIN departments td ON td.id = t.department_id
            LEFT JOIN schools tsch ON tsch.id = t.school_id
            LEFT JOIN guardians g ON g.user_id = u.id
            LEFT JOIN officials o ON o.user_id = u.id
            ORDER BY u.id"
        );
        return array_map(self::safe(...), $rows);
    }

    public function insert(array $d, int $now): int
    {
        $email = isset($d['email']) && $d['email'] !== '' ? (string) $d['email'] : null;
        $phoneLogin = isset($d['phone_login']) && $d['phone_login'] !== '' ? (string) $d['phone_login'] : null;
        return $this->db->insert(
            'INSERT INTO users(role, username, email, phone_login, password_hash, created_at, updated_at) VALUES(?, ?, ?, ?, ?, ?, ?)',
            [
                $d['role'],
                $d['username'],
                $email,
                $phoneLogin,
                password_hash((string) $d['password'], PASSWORD_DEFAULT),
                $now,
                $now,
            ]
        );
    }

    public function update(int $id, array $d, int $now): void
    {
        $email = array_key_exists('email', $d)
            ? (($d['email'] !== null && $d['email'] !== '') ? (string) $d['email'] : null)
            : null;
        $phoneLogin = array_key_exists('phone_login', $d)
            ? (($d['phone_login'] !== null && $d['phone_login'] !== '') ? (string) $d['phone_login'] : null)
            : null;

        $this->db->execute(
            'UPDATE users SET username = ?, email = ?, phone_login = ?, updated_at = ? WHERE id = ?',
            [$d['username'], $email, $phoneLogin, $now, $id]
        );
    }

    public function reset(int $id, string $password, int $now): void
    {
        $this->db->execute(
            'UPDATE users SET password_hash = ?, auth_version = auth_version + 1, failed_attempts = 0, locked_until = NULL, updated_at = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $now, $id]
        );
    }

    public function state(int $id, string $state, int $now): void
    {
        $this->db->execute(
            'UPDATE users SET active = ?, archived_at = ?, auth_version = auth_version + 1, updated_at = ? WHERE id = ?',
            [$state === 'active' ? 1 : 0, $state === 'archived' ? $now : null, $now, $id]
        );
    }

    public function unlock(int $id): void
    {
        $this->db->execute('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?', [$id]);
    }

    public function attempts(int $id, int $count, ?int $until): void
    {
        $this->db->execute('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?', [$count, $until, $id]);
    }

    public function loggedIn(int $id, int $now): void
    {
        $this->db->execute(
            'UPDATE users SET failed_attempts = 0, locked_until = NULL, first_login_at = COALESCE(first_login_at, ?), last_login_at = ? WHERE id = ?',
            [$now, $now, $id]
        );
    }

    public function count(): int
    {
        return (int) ($this->db->one('SELECT COUNT(*) AS n FROM users')['n'] ?? 0);
    }

    public function usernameExists(string $username): bool
    {
        return $this->db->one('SELECT id FROM users WHERE username = ? COLLATE NOCASE', [$username]) !== null;
    }

    public function auditLog(int $limit = 500): array
    {
        $limit = max(1, min(1000, $limit));
        return $this->db->all(
            'SELECT a.*, u.username AS actor_name, target.username AS target_name FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id LEFT JOIN users target ON a.entity = \'user\' AND target.id = a.entity_id ORDER BY a.id DESC LIMIT ' . $limit
        );
    }
}
