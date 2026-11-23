<?php
declare(strict_types=1);

namespace STS\Http;

use STS\Application;
use STS\Domain\Problem;
use STS\Domain\Validate;

final class TrackingController
{
    public function __construct(private readonly Application $app, private readonly Session $session, private readonly Renderer $view) {}

    public function detail(array $actor, int $id): void
    {
        $internship = $this->app->access->internship($actor, $id);
        $detail = $this->app->tracking->detail($actor, $id);
        $writable = true;
        try { $this->app->access->internship($actor, $id, true); }
        catch (Problem) { $writable = false; }
        $abilities = [];
        foreach (['attendance', 'weekly_write', 'weekly_review', 'visit', 'evaluate_student', 'evaluate_workplace', 'evaluate_teacher', 'risk_review', 'admin'] as $action) {
            $abilities[$action] = $writable && $this->app->access->can($actor, $action);
        }
        foreach ($detail['weekly_reports'] ?? [] as $key => $row) {
            $state = $row['state'];
            $active = ($row['archived_at'] ?? null) === null;
            $detail['weekly_reports'][$key]['can_edit'] = $active && $abilities['weekly_write'] && in_array($state, ['draft', 'correction', 'correction_requested'], true);
            $detail['weekly_reports'][$key]['can_review'] = $active && $abilities['weekly_review'] && $state === 'submitted';
        }
        foreach ($detail['evaluations'] ?? [] as $key => $row) {
            $action = ['student' => 'evaluate_student', 'workplace' => 'evaluate_workplace', 'teacher' => 'evaluate_teacher'][$row['kind']] ?? '';
            $detail['evaluations'][$key]['can_edit'] = ($abilities[$action] ?? false) && ($row['kind'] !== 'student' || (int) ($row['author_id'] ?? 0) === (int) $actor['id']);
        }
        $this->view->page('internship', ['title' => $internship['student_name'] . ' · Staj', 'internship' => $internship, 'detail' => $detail, 'abilities' => $abilities, 'summaryOnly' => $actor['role'] === 'guardian', 'writable' => $writable], $actor);
    }

    public function mutate(array $actor, int $internshipId, string $action, array $data): void
    {
        $id = static fn (): int => Validate::id($data['id'] ?? null);
        $version = static fn (): int => Validate::id($data['version'] ?? null);
        $archived = static function () use ($data): bool {
            if (!in_array($data['archived'] ?? null, ['0', '1'], true)) { throw new Problem('Arşiv durumu geçersiz.'); }
            return $data['archived'] === '1';
        };
        switch ($action) {
            case 'attendance': $this->app->tracking->saveAttendance($actor, $internshipId, $data); break;
            case 'attendance/archive': $this->app->tracking->archiveAttendance($actor, $internshipId, $id(), $version(), $archived()); break;
            case 'weekly': $this->app->tracking->saveWeekly($actor, $internshipId, $data); break;
            case 'weekly/transition': $this->app->tracking->transitionWeekly($actor, $internshipId, $id(), $version(), Validate::text($data['action'] ?? '', 'İşlem', 30), Validate::text($data['feedback'] ?? '', 'Geri bildirim', 5000, false)); break;
            case 'weekly/archive': $this->app->tracking->archiveWeekly($actor, $internshipId, $id(), $version(), $archived()); break;
            case 'visits': $this->app->tracking->saveVisit($actor, $internshipId, $data); break;
            case 'evaluations': $this->app->tracking->saveEvaluation($actor, $internshipId, $data); break;
            case 'risk': $this->app->tracking->reviewRisk($actor, $internshipId, Validate::text($data['note'] ?? '', 'İnceleme notu', 5000)); break;
            default: throw new Problem('Sayfa bulunamadı.', 404);
        }
        $this->session->flash('Kayıt güncellendi.');
        header('Location: /internships/' . $internshipId, true, 303);
    }
}
