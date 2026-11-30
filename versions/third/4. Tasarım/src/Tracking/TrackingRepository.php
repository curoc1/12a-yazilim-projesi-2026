<?php
declare(strict_types=1);

namespace STS\Tracking;

use STS\Infrastructure\Database;

final class TrackingRepository
{
    public function __construct(private readonly Database $db) {}

    public function detail(int $internshipId): array
    {
        return [
            'attendance' => $this->db->all('SELECT * FROM attendance WHERE internship_id = ? ORDER BY date DESC, id DESC', [$internshipId]),
            'weekly_reports' => $this->db->all('SELECT * FROM weekly_reports WHERE internship_id = ? ORDER BY week_start DESC, id DESC', [$internshipId]),
            'visits' => $this->db->all('SELECT * FROM teacher_visits WHERE internship_id = ? ORDER BY date DESC, id DESC', [$internshipId]),
            'evaluations' => $this->db->all('SELECT * FROM evaluations WHERE internship_id = ? ORDER BY kind', [$internshipId]),
            'risk_reviews' => $this->db->all('SELECT * FROM risk_reviews WHERE internship_id = ? ORDER BY created_at DESC, id DESC', [$internshipId]),
        ];
    }

    public function attendanceCounts(int $internshipId): array
    {
        $result = ['days_present' => 0, 'days_absent' => 0, 'days_excused' => 0, 'days_late' => 0];
        foreach ($this->db->all('SELECT status, COUNT(*) AS total FROM attendance WHERE internship_id = ? AND archived_at IS NULL GROUP BY status', [$internshipId]) as $row) {
            $result['days_' . $row['status']] = (int) $row['total'];
        }
        return $result;
    }

    public function record(string $entity, int $id, int $internshipId): ?array
    {
        $table = $this->table($entity);
        return $this->db->one("SELECT * FROM {$table} WHERE id = ? AND internship_id = ?", [$id, $internshipId]);
    }

    public function hasAttendance(int $internshipId, string $date, ?int $except = null): bool
    {
        return $this->db->one('SELECT id FROM attendance WHERE internship_id = ? AND date = ? AND id != ?', [$internshipId, $date, $except ?? 0]) !== null;
    }

    public function hasWeekly(int $internshipId, string $week, ?int $except = null): bool
    {
        return $this->db->one('SELECT id FROM weekly_reports WHERE internship_id = ? AND week_start = ? AND id != ?', [$internshipId, $week, $except ?? 0]) !== null;
    }

    public function hasEvaluation(int $internshipId, string $kind, ?int $except = null): bool
    {
        return $this->db->one('SELECT id FROM evaluations WHERE internship_id = ? AND kind = ? AND id != ?', [$internshipId, $kind, $except ?? 0]) !== null;
    }

    public function insertAttendance(int $internshipId, string $date, string $status, string $note, int $actorId, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO attendance(internship_id, date, status, note, recorded_by, updated_at) VALUES(?, ?, ?, ?, ?, ?)',
            [$internshipId, $date, $status, $note, $actorId, $now]
        );
    }

    public function updateAttendance(int $id, int $version, string $date, string $status, string $note, int $now): int
    {
        return $this->db->execute(
            'UPDATE attendance SET date = ?, status = ?, note = ?, updated_at = ?, version = version + 1 WHERE id = ? AND version = ? AND archived_at IS NULL',
            [$date, $status, $note, $now, $id, $version]
        );
    }

    public function archive(string $entity, int $id, int $version, ?int $archivedAt, int $now): int
    {
        $table = $this->table($entity);
        if ($entity === 'evaluation') {
            throw new \LogicException('Evaluations cannot be archived.');
        }
        return $this->db->execute(
            "UPDATE {$table} SET archived_at = ?, updated_at = ?, version = version + 1 WHERE id = ? AND version = ?",
            [$archivedAt, $now, $id, $version]
        );
    }

    public function insertWeekly(int $internshipId, string $week, string $body, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO weekly_reports(internship_id, week_start, body, updated_at) VALUES(?, ?, ?, ?)',
            [$internshipId, $week, $body, $now]
        );
    }

    public function updateWeekly(int $id, int $version, string $week, string $body, int $now): int
    {
        return $this->db->execute(
            'UPDATE weekly_reports SET week_start = ?, body = ?, updated_at = ?, version = version + 1 WHERE id = ? AND version = ? AND archived_at IS NULL',
            [$week, $body, $now, $id, $version]
        );
    }

    public function transitionWeekly(int $id, int $version, string $state, string $feedback, ?int $reviewedBy, int $now): int
    {
        return $this->db->execute(
            'UPDATE weekly_reports SET state = ?, feedback = ?, reviewed_by = ?, updated_at = ?, version = version + 1 WHERE id = ? AND version = ? AND archived_at IS NULL',
            [$state, $feedback, $reviewedBy, $now, $id, $version]
        );
    }

    public function insertVisit(int $internshipId, int $actorId, string $date, string $note, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO teacher_visits(internship_id, teacher_user_id, date, note, created_at) VALUES(?, ?, ?, ?, ?)',
            [$internshipId, $actorId, $date, $note, $now]
        );
    }

    public function insertEvaluation(int $internshipId, string $kind, int $actorId, float $score, string $note, string $date, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO evaluations(internship_id, kind, author_id, score, note, date, updated_at) VALUES(?, ?, ?, ?, ?, ?, ?)',
            [$internshipId, $kind, $actorId, $score, $note, $date, $now]
        );
    }

    public function updateEvaluation(int $id, int $version, float $score, string $note, string $date, int $actorId, int $now): int
    {
        return $this->db->execute(
            'UPDATE evaluations SET score = ?, note = ?, date = ?, author_id = ?, updated_at = ?, version = version + 1 WHERE id = ? AND version = ?',
            [$score, $note, $date, $actorId, $now, $id, $version]
        );
    }

    public function insertRiskReview(int $internshipId, int $actorId, string $note, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO risk_reviews(internship_id, reviewer_id, note, created_at) VALUES(?, ?, ?, ?)',
            [$internshipId, $actorId, $note, $now]
        );
    }

    private function table(string $entity): string
    {
        return match ($entity) {
            'attendance' => 'attendance',
            'weekly' => 'weekly_reports',
            'evaluation' => 'evaluations',
            default => throw new \LogicException('Unsupported tracking entity.'),
        };
    }
}
