<?php
declare(strict_types=1);

namespace STS\Identity;

use STS\Infrastructure\Database;

final class UserRepository
{
    private const AUDIT_CATEGORIES = [
        'school' => ['school', 'department', 'class_category', 'school_class', 'term'],
        'student' => ['student'],
        'guardian' => ['guardian'],
        'teacher' => ['teacher'],
        'workplace' => ['workplace', 'official'],
        'internship' => ['internship'],
        'tracking' => ['attendance', 'weekly', 'visit', 'evaluation', 'risk_review'],
        'mail' => ['mail'],
        'automation' => ['automation_rule', 'automation_delivery'],
        'user' => ['user'],
        'report' => ['report'],
    ];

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

    public function findByEmail(string $email, ?int $excludeUserId = null): ?array
    {
        $clean = strtolower(trim($email));
        if ($clean === '') {
            return null;
        }
        if ($excludeUserId !== null && $excludeUserId > 0) {
            return $this->db->one('SELECT id, role, username, email FROM users WHERE email = ? COLLATE NOCASE AND id != ?', [$clean, $excludeUserId]);
        }
        return $this->db->one('SELECT id, role, username, email FROM users WHERE email = ? COLLATE NOCASE', [$clean]);
    }

    public function findByUsername(string $username, ?int $excludeUserId = null): ?array
    {
        $clean = strtolower(trim($username));
        if ($clean === '') {
            return null;
        }
        if ($excludeUserId !== null && $excludeUserId > 0) {
            return $this->db->one('SELECT id, role, username FROM users WHERE username = ? COLLATE NOCASE AND id != ?', [$clean, $excludeUserId]);
        }
        return $this->db->one('SELECT id, role, username FROM users WHERE username = ? COLLATE NOCASE', [$clean]);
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
        $rows = $this->db->all(
            'SELECT a.*, u.username AS actor_name, target.username AS target_name FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id LEFT JOIN users target ON a.entity = \'user\' AND target.id = a.entity_id ORDER BY a.id DESC LIMIT ' . $limit
        );
        return array_map(self::enrichAuditRow(...), $rows);
    }

    /**
     * Parameterized audit log query with category/entity/action/actor/date-range/keyword filters & pagination.
     */
    public function auditLogQuery(array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(200, $perPage));

        $where = [];
        $args = [];

        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '' && $category !== 'all') {
            if (isset(self::AUDIT_CATEGORIES[$category])) {
                $entities = self::AUDIT_CATEGORIES[$category];
                $placeholders = implode(', ', array_fill(0, count($entities), '?'));
                $where[] = "a.entity IN ({$placeholders})";
                array_push($args, ...$entities);
            } else {
                $where[] = 'a.entity = ?';
                $args[] = $category;
            }
        }

        $action = trim((string) ($filters['action'] ?? ''));
        if ($action !== '') {
            $where[] = 'a.action = ?';
            $args[] = $action;
        }

        $actorFilter = trim((string) ($filters['actor'] ?? ''));
        if ($actorFilter !== '') {
            $where[] = 'u.username = ? COLLATE NOCASE';
            $args[] = $actorFilter;
        }

        $tz = new \DateTimeZone('Europe/Istanbul');
        $from = trim((string) ($filters['from'] ?? ''));
        if ($from !== '') {
            $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $from, $tz);
            if ($dt && $dt->format('Y-m-d') === $from) {
                $where[] = 'a.created_at >= ?';
                $args[] = $dt->getTimestamp();
            }
        }

        $to = trim((string) ($filters['to'] ?? ''));
        if ($to !== '') {
            $dt = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $to . ' 23:59:59', $tz);
            if ($dt && $dt->format('Y-m-d') === $to) {
                $where[] = 'a.created_at <= ?';
                $args[] = $dt->getTimestamp();
            }
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $like = '%' . $escaped . '%';
            $where[] = "(COALESCE(u.username, '') LIKE ? ESCAPE '\\' OR COALESCE(target.username, '') LIKE ? ESCAPE '\\' OR a.action LIKE ? ESCAPE '\\' OR a.entity LIKE ? ESCAPE '\\' OR a.after_json LIKE ? ESCAPE '\\' OR a.before_json LIKE ? ESCAPE '\\')";
            array_push($args, $like, $like, $like, $like, $like, $like);
        }

        $joins = 'FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_id LEFT JOIN users target ON a.entity = \'user\' AND target.id = a.entity_id ';
        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) . ' ' : '';

        $countRow = $this->db->one('SELECT COUNT(*) AS n ' . $joins . $whereSql, $args);
        $total = (int) ($countRow['n'] ?? 0);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $rows = $this->db->all(
            'SELECT a.*, u.username AS actor_name, target.username AS target_name ' . $joins . $whereSql . 'ORDER BY a.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $args
        );

        $categoryCounts = ['all' => 0];
        foreach (array_keys(self::AUDIT_CATEGORIES) as $catKey) {
            $categoryCounts[$catKey] = 0;
        }
        $entityToCat = [];
        foreach (self::AUDIT_CATEGORIES as $catKey => $entities) {
            foreach ($entities as $ent) {
                $entityToCat[$ent] = $catKey;
            }
        }
        foreach ($this->db->all('SELECT entity, COUNT(*) AS n FROM audit_logs GROUP BY entity') as $cntRow) {
            $n = (int) $cntRow['n'];
            $categoryCounts['all'] += $n;
            $catKey = $entityToCat[(string) $cntRow['entity']] ?? null;
            if ($catKey !== null) {
                $categoryCounts[$catKey] += $n;
            }
        }

        $actionRows = $this->db->all('SELECT DISTINCT action FROM audit_logs ORDER BY action');

        return [
            'items' => array_map(self::enrichAuditRow(...), $rows),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'category_counts' => $categoryCounts,
            'actions' => array_column($actionRows, 'action'),
        ];
    }

    private static function enrichAuditRow(array $row): array
    {
        $after = json_decode((string) ($row['after_json'] ?? '{}'), true);
        $before = json_decode((string) ($row['before_json'] ?? '{}'), true);
        $after = is_array($after) ? $after : [];
        $before = is_array($before) ? $before : [];

        $parts = [];
        foreach (['full_name', 'name'] as $k) {
            $val = $after[$k] ?? $before[$k] ?? null;
            if (is_string($val) && $val !== '') {
                $parts[] = $val;
                break;
            }
        }
        if (!empty($after['student_no'])) {
            $parts[] = 'No: ' . $after['student_no'];
        }
        if (!empty($after['recipient_email'])) {
            $parts[] = $after['recipient_email'];
        } elseif (!empty($after['email'])) {
            $parts[] = $after['email'];
        }
        $username = $after['username'] ?? $row['target_name'] ?? $after['identifier'] ?? null;
        if (is_string($username) && $username !== '' && !in_array($username, $parts, true)) {
            $parts[] = $username;
        }
        if (isset($after['mail_sent_count'])) {
            $parts[] = 'Gönderim #' . (int) $after['mail_sent_count'];
        }
        if (!empty($after['state'])) {
            $parts[] = 'Durum: ' . $after['state'];
        }
        if (!empty($after['reason'])) {
            $parts[] = 'Neden: ' . $after['reason'];
        }
        if (!empty($after['end_reason'])) {
            $parts[] = $after['end_reason'];
        }

        $row['summary'] = $parts !== [] ? implode(' · ', $parts) : '';
        return $row;
    }
}
