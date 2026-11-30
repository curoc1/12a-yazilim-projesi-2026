<?php
declare(strict_types=1);

namespace STS\Reporting;

use STS\Infrastructure\Database;

final class ReportRepository
{
    public function __construct(private Database $db) {}

    public function metrics(int $id, string $from, string $to, string $status): array
    {
        $r = [
            'days_present' => 0,
            'days_absent' => 0,
            'days_excused' => 0,
            'days_late' => 0,
            'weekly_submitted' => 0,
            'weekly_approved' => 0,
            'visit_count' => 0,
            'workplace_score' => null,
            'student_score' => null,
            'teacher_score' => null,
        ];

        foreach ($this->db->all(
            "SELECT status, COUNT(*) AS n FROM attendance WHERE internship_id = ? AND archived_at IS NULL AND date >= ? AND date <= ? AND (? = '' OR status = ?) GROUP BY status",
            [$id, $from, $to, $status, $status]
        ) as $row) {
            $r['days_' . $row['status']] = (int) $row['n'];
        }

        foreach ($this->db->all(
            'SELECT state, COUNT(*) AS n FROM weekly_reports WHERE internship_id = ? AND archived_at IS NULL AND week_start >= ? AND week_start <= ? GROUP BY state',
            [$id, $from, $to]
        ) as $row) {
            if (isset($r['weekly_' . $row['state']])) {
                $r['weekly_' . $row['state']] = (int) $row['n'];
            }
        }

        $visit = $this->db->one(
            'SELECT COUNT(*) AS n FROM teacher_visits WHERE internship_id = ? AND date >= ? AND date <= ?',
            [$id, $from, $to]
        );
        $r['visit_count'] = (int) ($visit['n'] ?? 0);

        foreach ($this->db->all(
            'SELECT kind, score FROM evaluations WHERE internship_id = ? AND date >= ? AND date <= ?',
            [$id, $from, $to]
        ) as $row) {
            $r[$row['kind'] . '_score'] = (float) $row['score'];
        }

        return $r;
    }
}
