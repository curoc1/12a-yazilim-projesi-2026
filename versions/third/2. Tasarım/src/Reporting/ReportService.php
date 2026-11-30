<?php
declare(strict_types=1);

namespace STS\Reporting;

use STS\Domain\{Problem, ScorePolicy, Validate};
use STS\Infrastructure\{Config, Database};
use STS\School\{AccessPolicy, SchoolRepository};

final class ReportService
{
    private ReportRepository $repository;
    private SchoolRepository $schools;

    public function __construct(
        Database $db,
        private AccessPolicy $access,
        private Config $config,
    ) {
        $this->repository = new ReportRepository($db);
        $this->schools = new SchoolRepository($db);
    }

    public function rows(array $actor, array $filters = []): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $from = ($filters['from'] ?? '') !== '' ? Validate::date($filters['from']) : '0001-01-01';
        $to = ($filters['to'] ?? '') !== '' ? Validate::date($filters['to']) : '9999-12-31';
        if ($from > $to) {
            throw new Problem('Başlangıç tarihi bitişten sonra olamaz.');
        }
        $status = Validate::text($filters['status'] ?? '', 'Devam durumu', 20, false);
        if (!in_array($status, ['', 'present', 'absent', 'late', 'excused'], true)) {
            throw new Problem('Geçersiz devam filtresi.');
        }

        $result = [];
        foreach ($this->access->list($actor, $filters) as $placement) {
            $row = [];
            foreach ([
                'id', 'school_name', 'department_name', 'class_name', 'category_name',
                'student_no', 'student_name', 'workplace_name', 'teacher_name', 'term_name', 'status',
            ] as $key) {
                $row[$key] = $placement[$key] ?? '';
            }
            $m = $this->repository->metrics((int) $placement['id'], $from, $to, $status);
            $row = array_merge($row, $m);
            $row['risk_signal'] = $m['days_absent'] > 0
                ? 'Kayıtlı devamsızlık: ' . $m['days_absent'] . '; insan incelemesi önerilir.'
                : 'Kayıtlı devamsızlık yok.';
            foreach (['workplace_score' => 'İşletme puanı', 'teacher_score' => 'Okul puanı'] as $key => $label) {
                if ($m[$key] !== null && $m[$key] < 50) {
                    $row['risk_signal'] .= ' 50 altında değerlendirme (öneri eşiği): ' . $label . '.';
                }
            }
            $row['illustrative_grade'] = $this->config->showIllustrativeGrade
                && $m['workplace_score'] !== null
                && $m['teacher_score'] !== null
                ? ScorePolicy::illustrative($m['workplace_score'], $m['teacher_score'], $this->config->workplaceWeight, $this->config->schoolWeight)
                : null;
            $result[] = $row;
        }
        return $result;
    }

    public function filterOptions(array $actor): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $options = [
            'schools' => [],
            'departments' => [],
            'classes' => [],
            'students' => [],
            'teachers' => [],
            'workplaces' => [],
            'terms' => [],
        ];
        foreach ($this->access->list($actor, ['archived' => 'all']) as $p) {
            $options['schools'][(int) $p['school_id']] = $p['school_name'];
            $options['departments'][(int) $p['department_id']] = $p['department_name'];
            $options['classes'][(int) $p['class_id']] = $p['class_name'] . ' (' . $p['category_name'] . ')';
            $options['students'][(int) $p['student_id']] = $p['student_name'] . (($p['student_no'] ?? '') !== '' ? ' · ' . $p['student_no'] : '');
            $options['teachers'][(int) $p['teacher_id']] = $p['teacher_name'];
            $options['workplaces'][(int) $p['workplace_id']] = $p['workplace_name'];
            $options['terms'][(int) $p['term_id']] = $p['term_name'] . (!empty($p['term_archived_at']) ? ' (Arşiv)' : '');
        }
        $teacherSchoolId = null;
        if (($actor['role'] ?? '') === 'teacher') {
            $teacherRow = $this->schools->teacherByUserId((int) $actor['id']);
            $teacherSchoolId = $teacherRow ? (int) $teacherRow['school_id'] : -1;
        }
        if ($teacherSchoolId !== -1) {
            foreach ($this->schools->listAllTerms($teacherSchoolId) as $tm) {
                $tid = (int) $tm['id'];
                if (!isset($options['terms'][$tid])) {
                    $options['terms'][$tid] = $tm['name'] . (!empty($tm['archived_at']) ? ' (Arşiv)' : '');
                }
            }
        }
        return $options;
    }

    public function csv(array $actor, array $filters = []): string
    {
        $rows = $this->rows($actor, $filters);
        $headers = [
            'Staj', 'Okul', 'Alan', 'Sınıf', 'Kategori', 'Öğrenci No', 'Öğrenci',
            'İşletme', 'Öğretmen', 'Dönem', 'Staj Durumu',
            'Geldi', 'Gelmedi', 'İzinli', 'Geç',
            'Sunulan rapor', 'Onaylı rapor', 'Ziyaret',
            'İşletme puanı', 'Öğrenci puanı', 'Okul puanı',
            'İnceleme göstergesi', 'Örnek ağırlıklı puan (resmî değil)',
        ];
        return Csv::encode($headers, array_map('array_values', $rows));
    }
}
