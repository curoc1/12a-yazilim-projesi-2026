<?php
declare(strict_types=1);

namespace STS\Tracking;

use STS\Domain\{Problem, ScorePolicy, Validate, WeeklyWorkflow};
use STS\Infrastructure\{Audit, Database, Notifications};
use STS\School\AccessPolicy;
use STS\Shared\Clock;

final class TrackingService
{
    public function __construct(
        private TrackingRepository $repository,
        private AccessPolicy $access,
        private Database $db,
        private Audit $audit,
        private Notifications $notifications,
        private Clock $clock,
    ) {}

    public function detail(array $actor, int $internshipId): array
    {
        $this->access->internship($actor, $internshipId);
        if ($actor['role'] === 'guardian') {
            return [
                'attendance_counts' => $this->repository->attendanceCounts($internshipId),
                'attendance' => [],
                'weekly_reports' => [],
                'visits' => [],
                'evaluations' => [],
                'risk_reviews' => [],
                'indicators' => [],
            ];
        }

        $data = $this->repository->detail($internshipId);
        if (!in_array($actor['role'], ['admin', 'teacher'], true)) {
            $data['visits'] = [];
            $data['risk_reviews'] = [];
            $data['evaluations'] = array_values(array_filter(
                $data['evaluations'],
                static fn(array $r): bool => $actor['role'] === 'workplace'
                    ? $r['kind'] === 'workplace'
                    : ($r['kind'] === 'student' && (int) $r['author_id'] === (int) $actor['id'])
            ));
        }

        $indicatorEvals = in_array($actor['role'], ['admin', 'teacher'], true) ? $data['evaluations'] : [];
        $data['indicators'] = ScorePolicy::indicators($data['attendance'], $indicatorEvals);
        $data['indicators']['message'] = $data['indicators']['requires_human_review']
            ? 'Kayıtlı inceleme göstergesi: ' . $data['indicators']['risk_signal'] . '. Öğretmen incelemesi önerilir.'
            : 'Kayıtlı devamsızlık veya düşük puan uyarısı yok. Bu bir risk tahmini değildir.';
        return $data;
    }

    public function saveAttendance(array $actor, int $internshipId, array $data): int
    {
        return $this->mutate($actor, $internshipId, ['admin', 'workplace'], function (array $placement) use ($actor, $internshipId, $data): int {
            $date = $this->date($data['date'] ?? '', $placement);
            $status = Validate::text($data['status'] ?? '', 'Devam durumu');
            if (!in_array($status, ['present', 'absent', 'excused', 'late'], true)) {
                throw new Problem('Geçersiz devam durumu.');
            }
            $note = Validate::text($data['note'] ?? '', 'Açıklama', 5000, false);
            $id = empty($data['id']) ? null : Validate::id($data['id']);
            $old = $id ? $this->record('attendance', $id, $internshipId, $data['version'] ?? null) : [];
            if ($this->repository->hasAttendance($internshipId, $date, $id)) {
                throw new Problem('Bu tarih için devam kaydı zaten var.', 409);
            }
            if ($id) {
                $this->repository->updateAttendance($id, (int) $old['version'], $date, $status, $note, $this->clock->now());
            } else {
                $id = $this->repository->insertAttendance($internshipId, $date, $status, $note, (int) $actor['id'], $this->clock->now());
            }
            $this->audit->record((int) $actor['id'], 'attendance_saved', 'attendance', $id, $old, [
                'date' => $date,
                'status' => $status,
                'note' => $note,
            ]);
            $statusLabel = ['present' => 'Geldi', 'absent' => 'Gelmedi', 'excused' => 'İzinli', 'late' => 'Geç geldi'][$status] ?? $status;
            $this->notifications->forInternship(
                $internshipId,
                'attendance',
                'Devam kaydı güncellendi: ' . $date . ' — ' . $statusLabel,
                ['admin', 'teacher', 'student', 'guardian']
            );
            return $id;
        });
    }

    public function archiveAttendance(array $actor, int $internshipId, int $id, int $version, bool $archived): void
    {
        $this->archive($actor, $internshipId, 'attendance', $id, $version, $archived, ['admin', 'workplace']);
    }

    public function saveWeekly(array $actor, int $internshipId, array $data): int
    {
        return $this->mutate($actor, $internshipId, ['student'], function (array $placement) use ($actor, $internshipId, $data): int {
            $week = Validate::date($data['week_start'] ?? '');
            $end = gmdate('Y-m-d', strtotime($week . ' +6 days UTC'));
            if (gmdate('N', strtotime($week . ' UTC')) !== '1'
                || $week > $placement['end_date']
                || $end < $placement['start_date']
                || $week > gmdate('Y-m-d', $this->clock->now())) {
                throw new Problem('Hafta pazartesi başlamalı ve staj dönemiyle örtüşmelidir.');
            }
            $body = Validate::text($data['body'] ?? '', 'Haftalık rapor', 20000);
            $id = empty($data['id']) ? null : Validate::id($data['id']);
            $old = $id ? $this->record('weekly', $id, $internshipId, $data['version'] ?? null) : [];
            if ($old && !WeeklyWorkflow::editable((string) $old['state'])) {
                throw new Problem('Bu rapor düzenlenemez.', 409);
            }
            if ($this->repository->hasWeekly($internshipId, $week, $id)) {
                throw new Problem('Bu hafta için rapor zaten var.', 409);
            }
            if ($id) {
                $this->repository->updateWeekly($id, (int) $old['version'], $week, $body, $this->clock->now());
            } else {
                $id = $this->repository->insertWeekly($internshipId, $week, $body, $this->clock->now());
            }
            $this->audit->record((int) $actor['id'], 'weekly_saved', 'weekly', $id, $old, ['week_start' => $week, 'body' => $body]);
            return $id;
        });
    }

    public function transitionWeekly(array $actor, int $internshipId, int $id, int $version, string $action, string $feedback = ''): void
    {
        $roles = $action === 'submit' ? ['student'] : ['admin', 'teacher'];
        $this->mutate($actor, $internshipId, $roles, function () use ($actor, $internshipId, $id, $version, $action, $feedback): void {
            $old = $this->record('weekly', $id, $internshipId, $version);
            $state = WeeklyWorkflow::transition((string) $old['state'], $action);
            $cleanFeedback = Validate::text($feedback, 'Geri bildirim', 5000, $action === 'correction');
            if ($action === 'submit') {
                $cleanFeedback = (string) $old['feedback'];
            }
            $this->repository->transitionWeekly($id, $version, $state, $cleanFeedback, $action === 'submit' ? null : (int) $actor['id'], $this->clock->now());
            $this->audit->record((int) $actor['id'], 'weekly_' . $action, 'weekly', $id, $old, ['state' => $state, 'feedback' => $cleanFeedback]);
            $stateLabel = [
                'draft' => 'Taslak',
                'submitted' => 'İncelemede',
                'correction_requested' => 'Düzeltme istendi',
                'approved' => 'Onaylandı',
            ][$state] ?? $state;
            $this->notifications->forInternship(
                $internshipId,
                'weekly',
                'Hafta başlangıcı: ' . $old['week_start'] . ' · Rapor durumu: ' . $stateLabel,
                ['teacher', 'student', 'admin']
            );
        });
    }

    public function archiveWeekly(array $actor, int $internshipId, int $id, int $version, bool $archived): void
    {
        $this->archive($actor, $internshipId, 'weekly', $id, $version, $archived, ['admin']);
    }

    public function saveVisit(array $actor, int $internshipId, array $data): int
    {
        return $this->mutate($actor, $internshipId, ['admin', 'teacher'], function (array $placement) use ($actor, $internshipId, $data): int {
            $date = $this->date($data['date'] ?? '', $placement);
            $note = Validate::text($data['note'] ?? '', 'Gözlem', 5000);
            $id = $this->repository->insertVisit($internshipId, (int) $actor['id'], $date, $note, $this->clock->now());
            $this->audit->record((int) $actor['id'], 'visit_created', 'visit', $id, [], ['date' => $date, 'note' => $note]);
            return $id;
        });
    }

    public function saveEvaluation(array $actor, int $internshipId, array $data): int
    {
        $kind = Validate::text($data['kind'] ?? '', 'Değerlendirme türü');
        $roles = match ($kind) {
            'student' => ['student'],
            'workplace' => ['workplace'],
            'teacher' => ['admin', 'teacher'],
            default => throw new Problem('Geçersiz değerlendirme türü.'),
        };
        return $this->mutate($actor, $internshipId, $roles, function () use ($actor, $internshipId, $data, $kind): int {
            $score = Validate::score($data['score'] ?? null);
            $note = Validate::text($data['note'] ?? '', 'Değerlendirme', 5000, false);
            $id = empty($data['id']) ? null : Validate::id($data['id']);
            $old = $id ? $this->record('evaluation', $id, $internshipId, $data['version'] ?? null) : [];
            if ($old && ($old['kind'] !== $kind || ($kind === 'student' && (int) $old['author_id'] !== (int) $actor['id']))) {
                throw new Problem('Yalnız kendi değerlendirmenizi düzenleyebilirsiniz.', 403);
            }
            if ($this->repository->hasEvaluation($internshipId, $kind, $id)) {
                throw new Problem('Değerlendirme mevcut; düzenleme formunu kullanınız.', 409);
            }
            $now = $this->clock->now();
            $date = gmdate('Y-m-d', $now);
            if ($id) {
                $this->repository->updateEvaluation($id, (int) $old['version'], $score, $note, $date, (int) $actor['id'], $now);
            } else {
                $id = $this->repository->insertEvaluation($internshipId, $kind, (int) $actor['id'], $score, $note, $date, $now);
            }
            $this->audit->record((int) $actor['id'], 'evaluation_saved', 'evaluation', $id, $old, [
                'kind' => $kind,
                'score' => $score,
                'note' => $note,
            ]);
            $evaluationLabel = [
                'student' => 'Öğrenci değerlendirmesi',
                'workplace' => 'İşletme değerlendirmesi',
                'teacher' => 'Okul değerlendirmesi',
            ][$kind];
            $message = $evaluationLabel . ($id ? ' güncellendi.' : ' kaydedildi.');
            $this->notifications->forInternship($internshipId, 'evaluation', $message, ['teacher', 'admin']);
            return $id;
        });
    }

    public function reviewRisk(array $actor, int $internshipId, string $note): int
    {
        return $this->mutate($actor, $internshipId, ['admin', 'teacher'], function () use ($actor, $internshipId, $note): int {
            $cleanNote = Validate::text($note, 'İnsan incelemesi', 5000);
            $id = $this->repository->insertRiskReview($internshipId, (int) $actor['id'], $cleanNote, $this->clock->now());
            $this->audit->record((int) $actor['id'], 'risk_reviewed', 'risk_review', $id, [], ['note' => $cleanNote]);
            return $id;
        });
    }

    private function archive(array $actor, int $internshipId, string $entity, int $id, int $version, bool $archived, array $roles): void
    {
        $this->mutate($actor, $internshipId, $roles, function () use ($actor, $internshipId, $entity, $id, $version, $archived): void {
            $old = $this->record($entity, $id, $internshipId, $version, true);
            $this->repository->archive($entity, $id, $version, $archived ? $this->clock->now() : null, $this->clock->now());
            $this->audit->record((int) $actor['id'], $archived ? 'archived' : 'restored', $entity, $id, $old, ['archived' => $archived]);
        });
    }

    private function record(string $entity, int $id, int $internshipId, mixed $version, bool $allowArchived = false): array
    {
        $row = $this->repository->record($entity, $id, $internshipId) ?? throw new Problem('Kayıt bulunamadı.', 404);
        if (Validate::id($version) !== (int) $row['version'] || (!$allowArchived && ($row['archived_at'] ?? null) !== null)) {
            throw new Problem('Kayıt değişmiş veya arşivlenmiş. Sayfayı yenileyiniz.', 409);
        }
        return $row;
    }

    private function date(mixed $value, array $placement): string
    {
        $date = Validate::date($value);
        if ($date < $placement['start_date'] || $date > $placement['end_date'] || $date > gmdate('Y-m-d', $this->clock->now())) {
            throw new Problem('Tarih staj dönemi içinde olmalı ve gelecekte olmamalıdır.');
        }
        return $date;
    }

    private function mutate(array $actor, int $internshipId, array $roles, callable $fn): mixed
    {
        $this->access->requireRole($actor, $roles);
        try {
            return $this->db->transaction(fn() => $fn($this->access->internship($actor, $internshipId, true)));
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new Problem('Mükerrer veya geçersiz ilişkili kayıt.', 409);
            }
            throw $e;
        }
    }
}
