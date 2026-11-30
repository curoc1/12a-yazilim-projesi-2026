<?php
declare(strict_types=1);

namespace STS\Infrastructure;

final class MailLogRepository
{
    private const COOLDOWN_SECONDS = 120;
    private const HOURLY_SECONDS = 3600;
    private const HOURLY_MAX = 30;

    public function __construct(private Database $db) {}

    public function record(array $entry): int
    {
        return $this->db->insert(
            'INSERT INTO mail_logs(actor_id, target_user_id, target_role, recipient_email, kind, subject, included_password, status, error_summary, created_at) '
            . 'VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $entry['actor_id'] ?? null,
                (int) $entry['target_user_id'],
                (string) $entry['target_role'],
                (string) $entry['recipient_email'],
                (string) $entry['kind'],
                (string) $entry['subject'],
                !empty($entry['included_password']) ? 1 : 0,
                (string) $entry['status'],
                substr((string) ($entry['error_summary'] ?? ''), 0, 300),
                (int) $entry['created_at'],
            ]
        );
    }

    public function statsForUser(int $userId): array
    {
        $map = $this->statsForUsers([$userId]);
        return $map[$userId] ?? $this->emptyStats();
    }

    /**
     * @param int[] $userIds
     * @return array<int, array<string, mixed>>
     */
    public function statsForUsers(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $result = [];
        foreach ($ids as $id) {
            $result[$id] = $this->emptyStats();
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $rows = $this->db->all(
            "SELECT target_user_id,
                COUNT(*) AS total_attempts,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_count,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_count,
                SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) AS blocked_count,
                MAX(CASE WHEN status = 'sent' THEN created_at ELSE NULL END) AS last_sent_at,
                MAX(created_at) AS last_attempt_at
             FROM mail_logs
             WHERE target_user_id IN ({$placeholders})
             GROUP BY target_user_id",
            $ids
        );
        foreach ($rows as $row) {
            $uid = (int) $row['target_user_id'];
            $result[$uid]['total_attempts'] = (int) $row['total_attempts'];
            $result[$uid]['sent_count'] = (int) $row['sent_count'];
            $result[$uid]['failed_count'] = (int) $row['failed_count'];
            $result[$uid]['blocked_count'] = (int) $row['blocked_count'];
            $result[$uid]['last_sent_at'] = $row['last_sent_at'] !== null ? (int) $row['last_sent_at'] : null;
            $result[$uid]['last_attempt_at'] = $row['last_attempt_at'] !== null ? (int) $row['last_attempt_at'] : null;
        }

        $latestRows = $this->db->all(
            "SELECT m1.target_user_id, m1.status, m1.kind
             FROM mail_logs m1
             JOIN (
                 SELECT target_user_id, MAX(id) AS max_id
                 FROM mail_logs
                 WHERE target_user_id IN ({$placeholders})
                 GROUP BY target_user_id
             ) m2 ON m2.max_id = m1.id",
            $ids
        );
        foreach ($latestRows as $lr) {
            $uid = (int) $lr['target_user_id'];
            $result[$uid]['last_status'] = (string) $lr['status'];
            $result[$uid]['last_kind'] = (string) $lr['kind'];
        }

        return $result;
    }

    public function recentForUser(int $userId, int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));
        return $this->db->all(
            'SELECT m.*, u.username AS actor_name FROM mail_logs m LEFT JOIN users u ON u.id = m.actor_id WHERE m.target_user_id = ? ORDER BY m.id DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    /**
     * @param non-empty-list<string> $sameOperationKinds
     * @return int|array{retry_at: ?int}
     */
    public function reserveAttempt(int $userId, string $kind, array $sameOperationKinds, int $now): int|array
    {
        return $this->db->transaction(function () use ($userId, $kind, $sameOperationKinds, $now): int|array {
            $sinceGlobal = $now - self::HOURLY_SECONDS;
            $this->db->execute('DELETE FROM account_mail_reservations WHERE created_at <= ?', [$sinceGlobal]);

            $placeholders = implode(', ', array_fill(0, count($sameOperationKinds), '?'));
            $recentArgs = [$userId, $now - self::COOLDOWN_SECONDS, ...$sameOperationKinds];
            $recent = $this->db->one(
                "SELECT MAX(attempted_at) AS last_at FROM (
                    SELECT MAX(created_at) AS attempted_at FROM mail_logs
                    WHERE target_user_id = ? AND created_at > ? AND kind IN ({$placeholders})
                      AND status IN ('sent', 'failed')
                    UNION ALL
                    SELECT MAX(created_at) AS attempted_at FROM account_mail_reservations
                    WHERE target_user_id = ? AND created_at > ? AND kind IN ({$placeholders})
                )",
                [...$recentArgs, ...$recentArgs]
            );
            if ($recent['last_at'] !== null) {
                return ['retry_at' => (int) $recent['last_at'] + self::COOLDOWN_SECONDS];
            }

            $total = $this->db->one(
                "SELECT (SELECT COUNT(*) FROM mail_logs WHERE status IN ('sent', 'failed') AND created_at > ?)
                      + (SELECT COUNT(*) FROM account_mail_reservations) AS n",
                [$sinceGlobal]
            );
            if ((int) $total['n'] >= self::HOURLY_MAX) {
                return ['retry_at' => null];
            }

            // Reserve under the write lock, then release it before connecting to SMTP.
            return $this->db->insert(
                'INSERT INTO account_mail_reservations (target_user_id, kind, created_at) VALUES (?, ?, ?)',
                [$userId, $kind, $now]
            );
        });
    }

    public function releaseAttempt(int $reservation): void
    {
        $this->db->execute('DELETE FROM account_mail_reservations WHERE id = ?', [$reservation]);
    }

    private function emptyStats(): array
    {
        return [
            'total_attempts' => 0,
            'sent_count' => 0,
            'failed_count' => 0,
            'blocked_count' => 0,
            'last_sent_at' => null,
            'last_attempt_at' => null,
            'last_status' => null,
            'last_kind' => null,
        ];
    }
}
