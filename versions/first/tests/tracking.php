<?php
declare(strict_types=1);

use STS\Application;
use STS\Domain\ScorePolicy;
use STS\Domain\WeeklyWorkflow;
use STS\Reporting\Csv;

return static function (TestSuite $t, Application $app, array $fx): void {
    $t->test('weekly state machine supports correction and resubmission', static function () use ($t): void {
        $t->same('submitted', WeeklyWorkflow::transition('draft', 'submit'));
        $t->same('correction_requested', WeeklyWorkflow::transition('submitted', 'correction'));
        $t->same('submitted', WeeklyWorkflow::transition('correction_requested', 'submit'));
        $t->same('approved', WeeklyWorkflow::transition('submitted', 'approve'));
        $t->problem(static fn () => WeeklyWorkflow::transition('draft', 'approve'), 409);
        $t->problem(static fn () => WeeklyWorkflow::transition('approved', 'submit'), 409);
        $t->problem(static fn () => WeeklyWorkflow::transition('draft', 'destroy'), 422);
    });
    $t->test('normalized illustrative score preserves maximum and validates policy', static function () use ($t): void {
        $t->same(100.0, ScorePolicy::illustrative(100, 100, 0.6, 0.4));
        $t->same(68.0, ScorePolicy::illustrative(80, 50, 0.6, 0.4));
        $t->problem(static fn () => ScorePolicy::illustrative(101, 100, 0.6, 0.4), 422);
        $t->problem(static fn () => ScorePolicy::illustrative(50, 50, 0.7, 0.4), 422);
    });
    $t->test('attendance validates role ownership dates duplicates and stale updates', static function () use ($t, $app, $fx): void {
        $i = $fx['internship1_id'];
        $official = $fx['workplace_user1'];
        $data = ['date' => '2026-10-05', 'status' => 'present', 'note' => 'Sentetik günlük kayıt'];
        $id = $app->tracking->saveAttendance($official, $i, $data);
        $t->true($id > 0);
        $t->problem(static fn () => $app->tracking->saveAttendance($official, $i, $data), 409);
        $t->problem(static fn () => $app->tracking->saveAttendance($fx['student1'], $i, $data), 403);
        $t->problem(static fn () => $app->tracking->saveAttendance($fx['teacher1'], $i, $data), 403);
        $t->problem(static fn () => $app->tracking->saveAttendance($fx['guardian1'], $i, $data), 403);
        $t->problem(static fn () => $app->tracking->saveAttendance($fx['workplace_user2'], $i, $data), 403);
        foreach (['2026-02-30', '2026-08-31', '2026-11-07'] as $date) {
            $t->problem(static fn () => $app->tracking->saveAttendance($official, $i, array_replace($data, ['date' => $date])), 422);
        }
        $t->problem(static fn () => $app->tracking->saveAttendance($official, $i, array_replace($data, ['status' => 'other'])), 422);
        $app->tracking->saveAttendance($official, $i, array_replace($data, ['id' => $id, 'version' => 1, 'status' => 'late']));
        $t->problem(static fn () => $app->tracking->saveAttendance($official, $i, array_replace($data, ['id' => $id, 'version' => 1])), 409);
        $t->problem(static fn () => $app->tracking->saveAttendance($fx['admin'], $fx['internship2_id'], array_replace($data, ['id' => $id, 'version' => 2])), 404);
        $app->tracking->archiveAttendance($official, $i, $id, 2, true);
        $t->same(0, $app->tracking->detail($official, $i)['indicators']['days_late']);
        $t->problem(static fn () => $app->tracking->saveAttendance($official, $i, array_replace($data, ['id' => $id, 'version' => 3])), 409);
        $app->tracking->archiveAttendance($official, $i, $id, 3, false);
        $t->same(1, $app->tracking->detail($official, $i)['indicators']['days_late']);
    });
    $t->test('weekly workflow persists feedback and enforces student teacher ownership', static function () use ($t, $app, $fx): void {
        $i = $fx['internship1_id'];
        $draft = ['week_start' => '2026-10-05', 'body' => 'Sentetik haftalık çalışma özeti'];
        $id = $app->tracking->saveWeekly($fx['student1'], $i, $draft);
        $t->problem(static fn () => $app->tracking->saveWeekly($fx['student2'], $i, $draft), 403);
        $t->problem(static fn () => $app->tracking->saveWeekly($fx['admin'], $i, $draft), 403);
        $t->problem(static fn () => $app->tracking->saveWeekly($fx['student1'], $i, $draft), 409);
        $t->problem(static fn () => $app->tracking->saveWeekly($fx['student1'], $i, array_replace($draft, ['week_start' => '2026-10-06'])), 422);
        $t->problem(static fn () => $app->tracking->transitionWeekly($fx['teacher1'], $i, $id, 1, 'approve'), 409);
        $app->tracking->transitionWeekly($fx['student1'], $i, $id, 1, 'submit');
        $t->problem(static fn () => $app->tracking->saveWeekly($fx['student1'], $i, array_replace($draft, ['id' => $id, 'version' => 2])), 409);
        $t->problem(static fn () => $app->tracking->transitionWeekly($fx['teacher2'], $i, $id, 2, 'approve'), 403);
        $t->problem(static fn () => $app->tracking->transitionWeekly($fx['teacher1'], $i, $id, 2, 'correction', ''), 422);
        $app->tracking->transitionWeekly($fx['teacher1'], $i, $id, 2, 'correction', 'Örnekleri ayrıntılandırın.');
        $app->tracking->saveWeekly($fx['student1'], $i, array_replace($draft, ['id' => $id, 'version' => 3, 'body' => 'Düzeltilmiş sentetik çalışma özeti']));
        $app->tracking->transitionWeekly($fx['student1'], $i, $id, 4, 'submit');
        $app->tracking->transitionWeekly($fx['teacher1'], $i, $id, 5, 'approve');
        $rows = $app->tracking->detail($fx['teacher1'], $i)['weekly_reports'];
        $report = array_values(array_filter($rows, static fn (array $r): bool => (int) $r['id'] === $id))[0];
        $t->same('approved', $report['state']);
        $t->same(6, (int) $report['version']);
        $t->problem(static fn () => $app->tracking->transitionWeekly($fx['student1'], $i, $id, 6, 'submit'), 409);
        $t->problem(static fn () => $app->tracking->archiveWeekly($fx['student1'], $i, $id, 6, true), 403);
        $app->tracking->archiveWeekly($fx['admin'], $i, $id, 6, true);
        $app->tracking->archiveWeekly($fx['admin'], $i, $id, 7, false);
    });
    $t->test('visits evaluations and human review are scoped normalized and audited', static function () use ($t, $app, $fx): void {
        $i = $fx['internship1_id'];
        $visit = ['date' => '2026-10-05', 'note' => 'Sentetik yerinde gözlem'];
        $t->problem(static fn () => $app->tracking->saveVisit($fx['teacher2'], $i, $visit), 403);
        $t->problem(static fn () => $app->tracking->saveVisit($fx['student1'], $i, $visit), 403);
        $t->true($app->tracking->saveVisit($fx['teacher1'], $i, $visit) > 0);
        $evaluation = ['kind' => 'workplace', 'score' => 80, 'note' => 'Sentetik değerlendirme'];
        $t->problem(static fn () => $app->tracking->saveEvaluation($fx['student1'], $i, $evaluation), 403);
        $t->problem(static fn () => $app->tracking->saveEvaluation($fx['admin'], $i, $evaluation), 403);
        $t->problem(static fn () => $app->tracking->saveEvaluation($fx['workplace_user2'], $i, $evaluation), 403);
        $t->problem(static fn () => $app->tracking->saveEvaluation($fx['workplace_user1'], $i, array_replace($evaluation, ['score' => 101])), 422);
        $app->tracking->saveEvaluation($fx['workplace_user1'], $i, $evaluation);
        $app->tracking->saveEvaluation($fx['student1'], $i, array_replace($evaluation, ['kind' => 'student', 'score' => 100]));
        $app->tracking->saveEvaluation($fx['teacher1'], $i, array_replace($evaluation, ['kind' => 'teacher', 'score' => 50]));
        $t->problem(static fn () => $app->tracking->reviewRisk($fx['workplace_user1'], $i, 'Özel inceleme'), 403);
        $t->true($app->tracking->reviewRisk($fx['teacher1'], $i, 'İnsan incelemesi: kayıtlar görüşüldü.') > 0);
        $guardian = $app->tracking->detail($fx['guardian1'], $i);
        $t->same([], $guardian['evaluations']);
        $t->same([], $guardian['visits']);
        $t->same([], $guardian['weekly_reports']);
        $t->same([], $guardian['risk_reviews']);
        $t->problem(static fn () => $app->tracking->detail($fx['student2'], $i), 403);
        $teacherEval = $app->db->one("SELECT id, version FROM evaluations WHERE internship_id = ? AND kind = 'teacher'", [$i]);
        $app->tracking->saveEvaluation($fx['admin'], $i, ['id' => $teacherEval['id'], 'version' => $teacherEval['version'], 'kind' => 'teacher', 'score' => 40, 'note' => 'Koordinasyon güncellemesi']);
        $studentDetail = $app->tracking->detail($fx['student1'], $i);
        $workplaceDetail = $app->tracking->detail($fx['workplace_user1'], $i);
        $teacherDetail = $app->tracking->detail($fx['teacher1'], $i);
        $t->true(str_contains($teacherDetail['indicators']['risk_signal'], 'Öğretmen puanı'));
        $t->true(!str_contains($studentDetail['indicators']['risk_signal'], 'puanı'));
        $t->true(!str_contains($workplaceDetail['indicators']['risk_signal'], 'Öğretmen puanı'));
        $app->tracking->saveEvaluation($fx['teacher1'], $i, ['id' => $teacherEval['id'], 'version' => (int) $teacherEval['version'] + 1, 'kind' => 'teacher', 'score' => 50, 'note' => 'Sentetik değerlendirme']);
        $t->problem(static fn () => $app->access->list($fx['admin'], ['archived' => ['0']]), 422);
        $t->problem(static fn () => $app->admin->createUser($fx['admin'], ['role' => 'guardian', 'username' => 'arr_pw_guard', 'email' => 'arrpw@fixture.invalid', 'password' => ['x'], 'full_name' => 'Array Guard']), 422);
        $t->true($app->notifications->unreadCount($fx['teacher1']) >= 0);
        $newTermId = $app->school->createTerm($fx['admin'], ['name' => '2027-2028 Sentetik', 'start_date' => '2027-09-01', 'end_date' => '2028-06-30']);
        $freshIntId = $app->school->assign($fx['admin'], ['student_id' => $fx['student1_id'], 'teacher_id' => $fx['teacher1_id'], 'workplace_id' => $fx['workplace1_id'], 'term_id' => $newTermId, 'start_date' => '2027-09-01', 'end_date' => '2028-06-30']);
        $t->problem(static fn () => $app->school->updateAssignment($fx['admin'], $freshIntId, ['version' => 999, 'start_date' => '2027-09-02']), 409);
        $app->school->updateAssignment($fx['admin'], $freshIntId, ['version' => 1, 'start_date' => '2027-09-02']);
        $app->school->archive($fx['admin'], 'internship', $freshIntId, true);
        $t->true(count($app->admin->auditLog($fx['admin'])) > 0);
    });
    $t->test('reports apply date ownership and status filters without duplicate aggregation', static function () use ($t, $app, $fx): void {
        $filters = ['from' => '2026-10-05', 'to' => '2026-10-05', 'status' => 'late'];
        $rows = $app->reports->rows($fx['teacher1'], $filters);
        $t->same(1, count($rows));
        $t->same($fx['internship1_id'], (int) $rows[0]['id']);
        $t->same(1, (int) $rows[0]['days_late']);
        $t->same(1, (int) $rows[0]['visit_count']);
        $t->same(80.0, (float) $app->reports->rows($fx['teacher1'])[0]['workplace_score']);
        $t->same(null, $app->reports->rows($fx['teacher1'])[0]['illustrative_grade']);
        $t->same([], $app->reports->rows($fx['teacher1'], ['student_id' => $fx['student2_id']]));
        foreach (['guardian1', 'student1', 'workplace_user1'] as $role) {
            $t->problem(static fn () => $app->reports->rows($fx[$role]), 403);
            $t->problem(static fn () => $app->reports->csv($fx[$role]), 403);
        }
        $t->problem(static fn () => $app->reports->rows($fx['teacher1'], ['from' => '2026-10-06', 'to' => '2026-10-05']), 422);
        $t->problem(static fn () => $app->reports->rows($fx['teacher1'], ['status' => 'invalid']), 422);
    });
    $t->test('CSV blocks formulas including whitespace-prefixed values and preserves quoting', static function () use ($t): void {
        $csv = Csv::encode(['Name', 'Score'], [['=1+1', 100], [" \t@SUM(1)", 20], ["\tformula", 1], ['Comma, quote " and newline' . "\n", 4]]);
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, $csv);
        rewind($stream);
        fgetcsv($stream, 0, ',', '"', '');
        $t->same(["'=1+1", '100'], fgetcsv($stream, 0, ',', '"', ''));
        $t->same(["' \t@SUM(1)", '20'], fgetcsv($stream, 0, ',', '"', ''));
        $t->same(["'\tformula", '1'], fgetcsv($stream, 0, ',', '"', ''));
        $t->same(['Comma, quote " and newline' . "\n", '4'], fgetcsv($stream, 0, ',', '"', ''));
        fclose($stream);
    });
};
