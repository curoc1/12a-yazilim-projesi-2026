<?php
declare(strict_types=1);

namespace STS\School;

use STS\Domain\{Problem, Validate};

final class AccessPolicy
{
    public function __construct(private SchoolRepository $repository) {}

    public function requireRole(array $actor, array $roles): void
    {
        if (empty($actor['active']) || ($actor['archived_at'] ?? null) !== null || !in_array($actor['role'] ?? '', $roles, true)) {
            throw new Problem('Bu işlem için yetkiniz yok.', 403);
        }
    }

    public function internship(array $actor, int $id, bool $write = false): array
    {
        $this->requireRole($actor, ['admin', 'teacher', 'workplace', 'student', 'guardian']);
        $row = $this->repository->internship($id) ?? throw new Problem('Staj kaydı bulunamadı.', 404);
        if (!$this->repository->owns($actor, $row)) {
            throw new Problem('Bu staj kaydına erişim yetkiniz yok.', 403);
        }
        if ($write && (
            $row['status'] !== 'active'
            || $row['archived_at'] !== null
            || $row['term_archived_at'] !== null
            || $row['workplace_archived_at'] !== null
            || $row['student_archived_at'] !== null
            || $row['teacher_archived_at'] !== null
            || $row['school_archived_at'] !== null
            || $row['department_archived_at'] !== null
            || $row['class_archived_at'] !== null
            || empty($row['student_active'])
            || empty($row['teacher_active'])
        )) {
            throw new Problem('Arşivlenmiş, kapanmış veya pasif bağlantısı olan staj değiştirilemez.', 409);
        }
        return $actor['role'] === 'guardian' ? $this->guardianView($row) : $row;
    }

    public function list(array $actor, array $filters = []): array
    {
        $this->requireRole($actor, ['admin', 'teacher', 'workplace', 'student', 'guardian']);
        $rows = $this->repository->scoped($actor);

        $ids = [];
        foreach (['school_id', 'department_id', 'class_id', 'student_id', 'teacher_id', 'workplace_id', 'term_id'] as $key) {
            if (($filters[$key] ?? '') !== '') {
                $ids[$key] = Validate::id($filters[$key]);
            }
        }

        $query = Validate::text($filters['q'] ?? '', 'Arama', 100, false);

        if (isset($filters['archived']) && !is_string($filters['archived'])) {
            throw new Problem('Geçersiz arşiv filtresi.');
        }
        $archived = (string) ($filters['archived'] ?? '0');
        if (!in_array($archived, ['0', '1', 'all'], true)) {
            throw new Problem('Geçersiz arşiv filtresi.');
        }

        $internshipStatus = Validate::text($filters['internship_status'] ?? '', 'Staj durumu', 30, false);
        if ($internshipStatus !== '' && !in_array($internshipStatus, ['active', 'completed', 'transferred', 'cancelled'], true)) {
            throw new Problem('Geçersiz staj durumu filtresi.');
        }

        $className = Validate::text($filters['class_name'] ?? '', 'Sınıf', 80, false);

        $rows = array_values(array_filter($rows, static function (array $row) use ($ids, $query, $archived, $internshipStatus, $className): bool {
            foreach ($ids as $key => $value) {
                if ((int) $row[$key] !== $value) {
                    return false;
                }
            }
            if (($archived === '0' && $row['archived_at'] !== null) || ($archived === '1' && $row['archived_at'] === null)) {
                return false;
            }
            if ($internshipStatus !== '' && $row['status'] !== $internshipStatus) {
                return false;
            }
            if ($className !== '' && $row['class_name'] !== $className) {
                return false;
            }
            if ($query !== '') {
                $haystack = ($row['student_name'] ?? '') . ' ' . ($row['student_no'] ?? '') . ' '
                    . ($row['workplace_name'] ?? '') . ' ' . ($row['school_name'] ?? '') . ' '
                    . ($row['department_name'] ?? '') . ' ' . ($row['class_name'] ?? '');
                if (stripos($haystack, $query) === false) {
                    return false;
                }
            }
            return true;
        }));

        return $actor['role'] === 'guardian' ? array_map($this->guardianView(...), $rows) : $rows;
    }

    public function can(array $actor, string $action): bool
    {
        if (empty($actor['active']) || ($actor['archived_at'] ?? null) !== null) {
            return false;
        }
        $roles = match ($action) {
            'admin' => ['admin'],
            'attendance' => ['admin', 'workplace'],
            'weekly_write' => ['student'],
            'weekly_review', 'visit', 'evaluate_teacher', 'risk_review', 'report' => ['admin', 'teacher'],
            'evaluate_student' => ['student'],
            'evaluate_workplace' => ['workplace'],
            default => [],
        };
        return in_array($actor['role'] ?? '', $roles, true);
    }

    /** Strict guardian privacy: placement summary and attendance counts ONLY. */
    public function guardianView(array $row): array
    {
        $safe = array_intersect_key($row, array_flip([
            'id', 'student_id', 'student_name', 'student_no',
            'school_name', 'department_name', 'class_name', 'category_name',
            'workplace_name', 'teacher_name', 'term_name',
            'start_date', 'end_date', 'status', 'ended_at', 'archived_at',
        ]));
        $safe['attendance_counts'] = $this->repository->counts((int) $row['id']);
        return $safe;
    }
}
