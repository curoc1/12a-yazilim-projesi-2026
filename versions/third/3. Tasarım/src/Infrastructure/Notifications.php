<?php
declare(strict_types=1);

namespace STS\Infrastructure;

use STS\Domain\Problem;
use STS\School\AccessPolicy;
use STS\Shared\Clock;

final class Notifications
{
    public function __construct(private Database $db, private AccessPolicy $access, private Clock $clock) {}

    public function forInternship(
        int $internshipId,
        string $kind,
        string $message,
        array $roles = ['admin', 'teacher', 'student'],
    ): void {
        $allowed = array_values(array_intersect(['admin', 'teacher', 'workplace', 'student', 'guardian'], $roles));
        if ($allowed === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($allowed), '?'));
        $recipients = $this->db->all(
            'SELECT DISTINCT u.id FROM internships i '
            . 'JOIN students s ON s.id = i.student_id '
            . 'JOIN guardians g ON g.id = s.guardian_id '
            . 'JOIN teachers t ON t.id = i.teacher_id '
            . 'JOIN users u ON u.active = 1 AND u.archived_at IS NULL AND u.role IN (' . $placeholders . ') AND ('
            . "u.role = 'admin' "
            . "OR (u.role = 'teacher' AND u.id = t.user_id) "
            . "OR (u.role = 'student' AND u.id = s.user_id) "
            . "OR (u.role = 'workplace' AND EXISTS(SELECT 1 FROM workplace_users wu WHERE wu.workplace_id = i.workplace_id AND wu.user_id = u.id)) "
            . "OR (u.role = 'guardian' AND u.id = g.user_id)"
            . ') WHERE i.id = ? ORDER BY u.id',
            [...$allowed, $internshipId]
        );

        $now = $this->clock->now();
        foreach ($recipients as $user) {
            $this->db->execute(
                'INSERT INTO notifications(user_id, internship_id, kind, message, created_at) VALUES(?, ?, ?, ?, ?)',
                [(int) $user['id'], $internshipId, $kind, $message, $now]
            );
        }
    }

    public function unreadCount(array $actor): int
    {
        [$scope, $args] = $this->scopeClause($actor);
        if ($scope === '1=0') {
            return 0;
        }
        $row = $this->db->one(
            'SELECT COUNT(*) AS n FROM notifications n '
            . 'JOIN internships i ON i.id = n.internship_id '
            . 'JOIN students s ON s.id = i.student_id '
            . 'JOIN guardians g ON g.id = s.guardian_id '
            . 'JOIN teachers t ON t.id = i.teacher_id '
            . 'WHERE n.user_id = ? AND n.read_at IS NULL AND (' . $scope . ')',
            [(int) $actor['id'], ...$args]
        );
        return (int) ($row['n'] ?? 0);
    }

    public function list(array $actor, int $limit = 200): array
    {
        [$scope, $args] = $this->scopeClause($actor);
        if ($scope === '1=0') {
            return [];
        }
        $limit = max(1, min(1000, $limit));
        return $this->db->all(
            'SELECT n.*, s.full_name AS student_name, w.name AS workplace_name FROM notifications n '
            . 'JOIN internships i ON i.id = n.internship_id '
            . 'JOIN workplaces w ON w.id = i.workplace_id '
            . 'JOIN students s ON s.id = i.student_id '
            . 'JOIN guardians g ON g.id = s.guardian_id '
            . 'JOIN teachers t ON t.id = i.teacher_id '
            . 'WHERE n.user_id = ? AND (' . $scope . ') ORDER BY n.id DESC LIMIT ' . $limit,
            [(int) $actor['id'], ...$args]
        );
    }

    public function markRead(array $actor, int $id): void
    {
        $this->db->transaction(function () use ($actor, $id): void {
            $row = $this->db->one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, (int) $actor['id']]);
            if (!$row) {
                throw new Problem('Bildirime erişim yetkiniz yok.', 403);
            }
            $this->access->internship($actor, (int) $row['internship_id']);
            $this->db->execute('UPDATE notifications SET read_at = COALESCE(read_at, ?) WHERE id = ?', [$this->clock->now(), $id]);
        });
    }

    private function scopeClause(array $actor): array
    {
        if (empty($actor['active']) || ($actor['archived_at'] ?? null) !== null) {
            return ['1=0', []];
        }
        return match ($actor['role'] ?? '') {
            'admin' => ['1=1', []],
            'teacher' => ['t.user_id = ?', [(int) $actor['id']]],
            'student' => ['s.user_id = ?', [(int) $actor['id']]],
            'workplace' => ['EXISTS(SELECT 1 FROM workplace_users wu WHERE wu.workplace_id = i.workplace_id AND wu.user_id = ?)', [(int) $actor['id']]],
            'guardian' => ['g.user_id = ?', [(int) $actor['id']]],
            default => ['1=0', []],
        };
    }
}
