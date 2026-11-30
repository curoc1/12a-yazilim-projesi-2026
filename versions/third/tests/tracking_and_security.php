<?php
declare(strict_types=1);

namespace STS\Tests;

require_once __DIR__ . '/fixtures.php';

use PDO;
use PDOException;
use STS\Infrastructure\Database;
use STS\Reporting\Csv;

/**
 * Helper: seeds a complete single-school tracking fixture with admin, teacher, workplace official,
 * student, guardian, and active internship inside term 2026-09-14..2027-06-18.
 */
function buildTrackingFixture(TestEnv $env): array
{
    $app = $env->app;
    $admin = $env->admin;

    $schoolId = $app->school->createSchool($admin, ['name' => 'Güvenlik Test MTAL']);
    $deptId = $app->school->createDepartment($admin, $schoolId, ['name' => 'Bilişim']);
    $catId = $app->school->createCategory($admin, $schoolId, ['name' => 'ATP']);
    $classId = $app->school->createClass($admin, $deptId, ['category_id' => $catId, 'name' => '12/A']);
    $termId = $app->school->createTerm($admin, $schoolId, [
        'name' => '2026-2027',
        'start_date' => '2026-09-14',
        'end_date' => '2027-06-18',
        'is_current' => true,
    ]);
    $teacherRes = $app->school->createTeacher($admin, $schoolId, [
        'department_id' => $deptId,
        'full_name' => 'Ayşe Öğretmen',
        'email' => 'ayse@example.test',
        'username' => 'ogrt.ayse',
        'password' => 'TeacherPass12',
    ]);
    $wpId = $app->school->createWorkplace($admin, $schoolId, [
        'department_id' => $deptId,
        'name' => 'Kuzey Yazılım',
        'quota' => 5,
    ]);
    $officialRes = $app->school->createOfficialAndLink($admin, $wpId, [
        'full_name' => 'Kemal Yetkili',
        'email' => 'kemal@kuzey.example.test',
        'username' => 'yetkili.kemal',
        'password' => 'OfficialPass12',
    ]);
    $studentRes = $app->school->createStudentWithGuardian($admin, [
        'class_id' => $classId,
        'full_name' => 'Efe Yılmaz',
        'student_no' => '101',
        'email' => 'efe@example.test',
        'username' => 'ogr.efe',
        'password' => 'StudentPass12',
        'guardian_phone' => '05061234567',
        'guardian_full_name' => 'Ahmet Yılmaz',
        'guardian_password' => 'GuardianPass12',
    ]);
    $internshipId = $app->school->assignInternship($admin, [
        'student_id' => $studentRes['student_id'],
        'teacher_id' => $teacherRes['teacher_id'],
        'workplace_id' => $wpId,
        'term_id' => $termId,
        'start_date' => '2026-09-14',
        'end_date' => '2027-06-18',
    ]);

    $guardianRow = $app->schoolRepository->guardianById($studentRes['guardian_id']);
    Assert::true($guardianRow !== null, 'Guardian row loaded');

    return [
        'school_id' => $schoolId,
        'department_id' => $deptId,
        'class_id' => $classId,
        'term_id' => $termId,
        'workplace_id' => $wpId,
        'internship_id' => $internshipId,
        'admin' => $admin,
        'teacher' => $app->auth->user($teacherRes['user_id']),
        'official' => $app->auth->user($officialRes['user_id']),
        'student' => $app->auth->user($studentRes['student_user_id']),
        'guardian' => $app->auth->user((int) $guardianRow['user_id']),
        'student_res' => $studentRes,
    ];
}

function runTrackingAndSecuritySuite(): array
{
    $suite = new SuiteRunner('tracking_and_security');
    $baseTime = strtotime('2026-11-10 12:00:00 UTC');

    // 1. Daily attendance CRUD + Turkish notifications + future date rejection
    $suite->add('Daily attendance CRUD + Turkish notifications (Geldi/Gelmedi/İzinli/Geç geldi) + future date rejected', static function () use ($baseTime): void {
        $env = new TestEnv($baseTime);
        try {
            $f = buildTrackingFixture($env);
            $app = $env->app;
            $iid = $f['internship_id'];

            $id1 = $app->tracking->saveAttendance($f['official'], $iid, ['date' => '2026-10-26', 'status' => 'present', 'note' => 'Zamanında geldi']);
            $id2 = $app->tracking->saveAttendance($f['official'], $iid, ['date' => '2026-10-27', 'status' => 'absent', 'note' => 'Mazeretsiz']);
            $id3 = $app->tracking->saveAttendance($f['official'], $iid, ['date' => '2026-10-28', 'status' => 'excused', 'note' => 'Sağlık raporu']);
            $id4 = $app->tracking->saveAttendance($f['official'], $iid, ['date' => '2026-10-29', 'status' => 'late', 'note' => '15 dk geç']);

            // Update existing attendance (optimistic locking version = 1 -> 2)
            $app->tracking->saveAttendance($f['admin'], $iid, [
                'id' => $id4,
                'version' => 1,
                'date' => '2026-10-29',
                'status' => 'late',
                'note' => '10 dk geç kaldı',
            ]);
            // Stale version fails with 409
            Assert::problem(
                static fn() => $app->tracking->saveAttendance($f['admin'], $iid, [
                    'id' => $id4,
                    'version' => 1,
                    'date' => '2026-10-29',
                    'status' => 'present',
                ]),
                409,
                null,
                'Stale attendance version rejected'
            );

            // Future date rejected
            Assert::problem(
                static fn() => $app->tracking->saveAttendance($f['official'], $iid, [
                    'date' => '2026-11-15',
                    'status' => 'present',
                ]),
                422,
                'gelecekte olmamalıdır',
                'Future attendance date rejected'
            );

            // Duplicate date rejected
            Assert::problem(
                static fn() => $app->tracking->saveAttendance($f['official'], $iid, [
                    'date' => '2026-10-26',
                    'status' => 'absent',
                ]),
                409,
                'zaten var',
                'Duplicate attendance date rejected'
            );

            // Student & Guardian & Teacher cannot record attendance
            foreach (['student', 'guardian', 'teacher'] as $role) {
                Assert::problem(
                    static fn() => $app->tracking->saveAttendance($f[$role], $iid, [
                        'date' => '2026-10-30',
                        'status' => 'present',
                    ]),
                    403,
                    null,
                    "{$role} cannot write attendance"
                );
            }

            // Archive and verify counts
            $app->tracking->archiveAttendance($f['admin'], $iid, $id3, 1, true);
            $detail = $app->tracking->detail($f['admin'], $iid);
            Assert::same(1, $detail['indicators']['days_present']);
            Assert::same(1, $detail['indicators']['days_absent']);
            Assert::same(0, $detail['indicators']['days_excused'], 'Archived excused excluded from counts');
            Assert::same(1, $detail['indicators']['days_late']);
            Assert::true($detail['indicators']['requires_human_review'], 'Absence triggers human review signal');

            // Verify Turkish notifications received by guardian & student
            $gNotifs = array_column($app->notifications->list($f['guardian']), 'message');
            $joined = implode("\n", $gNotifs);
            Assert::contains('Geldi', $joined, 'Turkish Geldi notification');
            Assert::contains('Gelmedi', $joined, 'Turkish Gelmedi notification');
            Assert::contains('İzinli', $joined, 'Turkish İzinli notification');
            Assert::contains('Geç geldi', $joined, 'Turkish Geç geldi notification');
            Assert::true($id1 > 0 && $id2 > 0, 'Attendance IDs created');
        } finally {
            $env->cleanup();
        }
    });

    // 2. Weekly report workflow (draft -> submitted -> correction_requested -> submitted -> approved)
    $suite->add('Weekly report workflow + mandatory correction feedback + Turkish notifications', static function () use ($baseTime): void {
        $env = new TestEnv($baseTime);
        try {
            $f = buildTrackingFixture($env);
            $app = $env->app;
            $iid = $f['internship_id'];

            // Non-Monday rejected
            Assert::problem(
                static fn() => $app->tracking->saveWeekly($f['student'], $iid, [
                    'week_start' => '2026-10-27', // Tuesday
                    'body' => 'Salı günü hafta başı olamaz',
                ]),
                422,
                'pazartesi',
                'Non-Monday week_start rejected'
            );

            // Draft created by student (version=1)
            $reportId = $app->tracking->saveWeekly($f['student'], $iid, [
                'week_start' => '2026-10-26',
                'body' => 'İlk taslak metni.',
            ]);

            // Teacher cannot approve a draft directly (409)
            Assert::problem(
                static fn() => $app->tracking->transitionWeekly($f['teacher'], $iid, $reportId, 1, 'approve'),
                409,
                null,
                'Cannot approve draft directly'
            );

            // Student submits: draft -> submitted (version 1 -> 2)
            $app->tracking->transitionWeekly($f['student'], $iid, $reportId, 1, 'submit');

            // Student cannot edit submitted report (409)
            Assert::problem(
                static fn() => $app->tracking->saveWeekly($f['student'], $iid, [
                    'id' => $reportId,
                    'version' => 2,
                    'week_start' => '2026-10-26',
                    'body' => 'İncelemedeyken düzenleme denemesi',
                ]),
                409,
                'düzenlenemez',
                'Submitted report is locked for student edits'
            );

            // Teacher requests correction WITHOUT feedback -> 422
            Assert::problem(
                static fn() => $app->tracking->transitionWeekly($f['teacher'], $iid, $reportId, 2, 'correction', '   '),
                422,
                'Geri bildirim',
                'Correction without feedback rejected'
            );

            // Teacher requests correction WITH feedback -> correction_requested (version 2 -> 3)
            $app->tracking->transitionWeekly($f['teacher'], $iid, $reportId, 2, 'correction', 'Yapılan teknik görevleri detaylandırınız.');

            // Student edits while correction_requested (version 3 -> 4)
            $app->tracking->saveWeekly($f['student'], $iid, [
                'id' => $reportId,
                'version' => 3,
                'week_start' => '2026-10-26',
                'body' => 'PHP 8.4 ile migrasyon, hazırlanan SQL sorguları ve test senaryoları detaylandırıldı.',
            ]);

            // Student re-submits: correction_requested -> submitted (version 4 -> 5)
            $app->tracking->transitionWeekly($f['student'], $iid, $reportId, 4, 'submit');

            // Teacher approves: submitted -> approved (version 5 -> 6)
            $app->tracking->transitionWeekly($f['teacher'], $iid, $reportId, 5, 'approve', 'Onaylandı, gayet kapsamlı.');

            // Verify final state & Turkish notifications
            $detail = $app->tracking->detail($f['teacher'], $iid);
            Assert::same(1, count($detail['weekly_reports']));
            Assert::same('approved', $detail['weekly_reports'][0]['state']);
            Assert::same(6, (int) $detail['weekly_reports'][0]['version']);

            $studentNotifs = implode("\n", array_column($app->notifications->list($f['student']), 'message'));
            Assert::contains('İncelemede', $studentNotifs, 'Turkish İncelemede notification');
            Assert::contains('Düzeltme istendi', $studentNotifs, 'Turkish Düzeltme istendi notification');
            Assert::contains('Onaylandı', $studentNotifs, 'Turkish Onaylandı notification');
        } finally {
            $env->cleanup();
        }
    });

    // 3. Teacher visits & 3-way evaluations anti-impersonation & score isolation
    $suite->add('Teacher visits & 3-way evaluations anti-impersonation + mutual score blindness', static function () use ($baseTime): void {
        $env = new TestEnv($baseTime);
        try {
            $f = buildTrackingFixture($env);
            $app = $env->app;
            $iid = $f['internship_id'];

            // Teacher creates visit
            $visitId = $app->tracking->saveVisit($f['teacher'], $iid, [
                'date' => '2026-11-02',
                'note' => 'İşletme ortamı güvenli ve düzenli.',
            ]);
            Assert::true($visitId > 0, 'Teacher visit created');

            // Student / Workplace / Guardian cannot create visits (403)
            foreach (['student', 'official', 'guardian'] as $role) {
                Assert::problem(
                    static fn() => $app->tracking->saveVisit($f[$role], $iid, [
                        'date' => '2026-11-03',
                        'note' => 'Yetkisiz ziyaret',
                    ]),
                    403,
                    null,
                    "{$role} blocked from saving visit"
                );
            }

            // Anti-impersonation on 3-way evaluations:
            // Admin/Teacher/Guardian CANNOT submit 'workplace' or 'student' evaluation (403)
            foreach (['admin', 'teacher', 'guardian'] as $role) {
                Assert::problem(
                    static fn() => $app->tracking->saveEvaluation($f[$role], $iid, ['kind' => 'workplace', 'score' => 95, 'note' => 'Sahte işletme']),
                    403,
                    null,
                    "{$role} cannot impersonate workplace evaluation"
                );
                Assert::problem(
                    static fn() => $app->tracking->saveEvaluation($f[$role], $iid, ['kind' => 'student', 'score' => 95, 'note' => 'Sahte öğrenci']),
                    403,
                    null,
                    "{$role} cannot impersonate student evaluation"
                );
            }
            // Student cannot submit workplace or teacher evaluation; Workplace cannot submit student or teacher
            Assert::problem(
                static fn() => $app->tracking->saveEvaluation($f['student'], $iid, ['kind' => 'workplace', 'score' => 100]),
                403,
                null,
                'Student cannot submit workplace evaluation'
            );
            Assert::problem(
                static fn() => $app->tracking->saveEvaluation($f['official'], $iid, ['kind' => 'student', 'score' => 100]),
                403,
                null,
                'Workplace cannot submit student evaluation'
            );
            Assert::problem(
                static fn() => $app->tracking->saveEvaluation($f['official'], $iid, ['kind' => 'teacher', 'score' => 100]),
                403,
                null,
                'Workplace cannot submit teacher evaluation'
            );

            // Legitimate 3-way evaluations
            $app->tracking->saveEvaluation($f['student'], $iid, ['kind' => 'student', 'score' => 91, 'note' => 'Öğrenci değerlendirmesi']);
            $app->tracking->saveEvaluation($f['official'], $iid, ['kind' => 'workplace', 'score' => 84, 'note' => 'İşletme değerlendirmesi']);
            $app->tracking->saveEvaluation($f['teacher'], $iid, ['kind' => 'teacher', 'score' => 89, 'note' => 'Öğretmen değerlendirmesi']);

            // Mutual score blindness:
            // Student sees ONLY student evaluation, NO visits, NO workplace/teacher score
            $studentView = $app->tracking->detail($f['student'], $iid);
            Assert::same(1, count($studentView['evaluations']), 'Student sees only 1 evaluation');
            Assert::same('student', $studentView['evaluations'][0]['kind'], 'Student sees only own evaluation');
            Assert::same([], $studentView['visits'], 'Student cannot see teacher visits');
            Assert::same([], $studentView['risk_reviews'], 'Student cannot see risk reviews');

            // Workplace sees ONLY workplace evaluation, NO visits, NO student/teacher score
            $wpView = $app->tracking->detail($f['official'], $iid);
            Assert::same(1, count($wpView['evaluations']), 'Workplace sees only 1 evaluation');
            Assert::same('workplace', $wpView['evaluations'][0]['kind'], 'Workplace sees only own evaluation');
            Assert::same([], $wpView['visits'], 'Workplace cannot see teacher visits');

            // Teacher & Admin see all 3 evaluations + visits
            $teacherView = $app->tracking->detail($f['teacher'], $iid);
            Assert::same(3, count($teacherView['evaluations']), 'Teacher sees all 3 evaluations');
            Assert::same(1, count($teacherView['visits']), 'Teacher sees visit');
        } finally {
            $env->cleanup();
        }
    });

    // 4. Guardian login via 5XXXXXXXXX & 05XXXXXXXXX + strict guardian privacy
    $suite->add('Guardian login via 5XXXXXXXXX / 05XXXXXXXXX + strict guardian privacy', static function () use ($baseTime): void {
        $env = new TestEnv($baseTime);
        try {
            $f = buildTrackingFixture($env);
            $app = $env->app;
            $iid = $f['internship_id'];

            // Populate attendance, weekly, visit, evaluations, risk review
            $app->tracking->saveAttendance($f['official'], $iid, ['date' => '2026-10-26', 'status' => 'present']);
            $app->tracking->saveAttendance($f['official'], $iid, ['date' => '2026-10-27', 'status' => 'absent']);
            $app->tracking->saveWeekly($f['student'], $iid, ['week_start' => '2026-10-26', 'body' => 'Gizli haftalık rapor']);
            $app->tracking->saveVisit($f['teacher'], $iid, ['date' => '2026-11-02', 'note' => 'Gizli ziyaret notu']);
            $app->tracking->saveEvaluation($f['official'], $iid, ['kind' => 'workplace', 'score' => 45, 'note' => 'Gizli işletme puanı']);
            $app->tracking->saveEvaluation($f['student'], $iid, ['kind' => 'student', 'score' => 88, 'note' => 'Gizli öğrenci puanı']);
            $app->tracking->reviewRisk($f['teacher'], $iid, 'Gizli risk incelemesi');

            // Login with 5061234567, 05061234567, and +90 506 123 45 67
            $u1 = $app->auth->login('5061234567', 'GuardianPass12');
            $u2 = $app->auth->login('05061234567', 'GuardianPass12');
            $u3 = $app->auth->login('+90 506 123 45 67', 'GuardianPass12');
            Assert::same('guardian', $u1['role']);
            Assert::same($u1['id'], $u2['id'], '05XXXXXXXXX logs in same guardian');
            Assert::same($u1['id'], $u3['id'], '+90 5XXXXXXXXX logs in same guardian');

            // Strict guardian privacy in TrackingService::detail
            $gDetail = $app->tracking->detail($u1, $iid);
            Assert::same([], $gDetail['attendance'], 'Guardian attendance rows hidden');
            Assert::same([], $gDetail['weekly_reports'], 'Guardian weekly_reports empty');
            Assert::same([], $gDetail['visits'], 'Guardian visits empty');
            Assert::same([], $gDetail['evaluations'], 'Guardian evaluations empty');
            Assert::same([], $gDetail['risk_reviews'], 'Guardian risk_reviews empty');
            Assert::same([], $gDetail['indicators'], 'Guardian indicators empty');
            Assert::same(1, $gDetail['attendance_counts']['days_present'], 'Guardian sees present count');
            Assert::same(1, $gDetail['attendance_counts']['days_absent'], 'Guardian sees absent count');

            // Guardian cannot access admin/teacher reports
            Assert::problem(static fn() => $app->reports->rows($u1), 403, null, 'Guardian blocked from reports');
        } finally {
            $env->cleanup();
        }
    });

    // 5. 10 bad passwords -> 423 lockout for 600s + unlock + auth_version invalidation on reset
    $suite->add('10 bad passwords -> 423 lockout for 600s + unlock + auth_version invalidation on password reset', static function () use ($baseTime): void {
        $env = new TestEnv($baseTime);
        try {
            $f = buildTrackingFixture($env);
            $app = $env->app;
            $studentId = (int) $f['student']['id'];
            $initialVersion = (int) $f['student']['auth_version'];

            // Attempts 1..9 -> 401
            for ($i = 1; $i <= 9; ++$i) {
                Assert::problem(
                    static fn() => $app->auth->login('ogr.efe', 'WrongPass' . $i),
                    401,
                    null,
                    "Attempt {$i} returns 401"
                );
            }

            // Attempt 10 -> 423 locked for 600s
            Assert::problem(
                static fn() => $app->auth->login('ogr.efe', 'WrongPass10'),
                423,
                'kilidi etkin',
                '10th bad attempt triggers 423 lockout'
            );

            // Even correct password fails with 423 during lockout window
            $env->clock->advance(300);
            Assert::problem(
                static fn() => $app->auth->login('ogr.efe', 'StudentPass12'),
                423,
                'kilidi etkin',
                'Correct password still blocked at +300s'
            );

            // Admin unlock immediately allows login
            $app->admin->unlock($f['admin'], $studentId);
            $loggedIn = $app->auth->login('ogr.efe', 'StudentPass12');
            Assert::same($studentId, (int) $loggedIn['id'], 'Login succeeds after admin unlock');

            // Trigger lockout again & verify natural expiry after 601s
            for ($i = 1; $i <= 10; ++$i) {
                Assert::problem(
                    static fn() => $app->auth->login('ogr.efe', 'BadAgain' . $i),
                    $i === 10 ? 423 : 401
                );
            }
            $env->clock->advance(601);
            $afterExpiry = $app->auth->login('ogr.efe', 'StudentPass12');
            Assert::same($studentId, (int) $afterExpiry['id'], 'Login succeeds after 600s lock expires');

            // Password reset increments auth_version (invalidating existing sessions) & old password stops working
            $newPass = $app->admin->resetPassword($f['admin'], $studentId, 'NewStudentPass9');
            Assert::same('NewStudentPass9', $newPass);
            $reloaded = $app->auth->user($studentId);
            Assert::same($initialVersion + 1, (int) $reloaded['auth_version'], 'auth_version incremented on reset');

            Assert::problem(
                static fn() => $app->auth->login('ogr.efe', 'StudentPass12'),
                401,
                null,
                'Old password rejected after reset'
            );
            $okNew = $app->auth->login('ogr.efe', 'NewStudentPass9');
            Assert::same($studentId, (int) $okNew['id'], 'New password works after reset');
        } finally {
            $env->cleanup();
        }
    });

    // 6. Append-only audit_logs triggers + zero secrets in audit log
    $suite->add('Append-only audit_logs triggers reject UPDATE/DELETE + zero secrets in audit log', static function () use ($baseTime): void {
        $env = new TestEnv($baseTime);
        try {
            $f = buildTrackingFixture($env);
            $app = $env->app;

            $resetSecret = 'SuperSecretReset99';
            $app->admin->resetPassword($f['admin'], (int) $f['student']['id'], $resetSecret);

            // Force-pass secret keys into Audit::record to verify allowlist & secret-key stripping
            $app->audit->record((int) $f['admin']['id'], 'custom_test', 'user', 1, [
                'password' => 'LeakMeNot123',
                'password_hash' => '$2y$10$secret',
                'csrf_token' => 'tok123',
                'secret_key' => 'sec456',
                'username' => 'admin',
            ], [
                'password' => 'LeakAfter123',
                'session_id' => 'sess789',
                'email' => 'admin@example.test',
            ]);

            $logs = $app->admin->auditLog($f['admin']);
            Assert::true(count($logs) >= 5, 'Audit log populated');

            $secretStrings = [
                'AdminPass123',
                'TeacherPass12',
                'OfficialPass12',
                'StudentPass12',
                'GuardianPass12',
                $resetSecret,
                'LeakMeNot123',
                'LeakAfter123',
                '$2y$',
                'tok123',
                'sec456',
                'sess789',
            ];
            foreach ($logs as $row) {
                $blob = $row['before_json'] . ' ' . $row['after_json'];
                foreach ($secretStrings as $secret) {
                    Assert::notContains($secret, $blob, "Audit log must NEVER contain secret '{$secret}'");
                }
                Assert::notContains('password_hash', $blob, 'No password_hash key in audit');
            }

            // Trigger MUST block UPDATE and DELETE on audit_logs
            $firstId = (int) $logs[0]['id'];
            Assert::throws(
                PDOException::class,
                static fn() => $app->db->execute("UPDATE audit_logs SET action = 'tampered' WHERE id = ?", [$firstId]),
                'UPDATE on audit_logs rejected by trigger'
            );
            Assert::throws(
                PDOException::class,
                static fn() => $app->db->execute('DELETE FROM audit_logs WHERE id = ?', [$firstId]),
                'DELETE on audit_logs rejected by trigger'
            );
        } finally {
            $env->cleanup();
        }
    });

    // 7. ReportService filters + CSV formula injection escaping
    $suite->add('ReportService filters + CSV formula injection escaping (=, +, -, @, tab)', static function () use ($baseTime): void {
        $env = new TestEnv($baseTime, true, true);
        try {
            $f = buildTrackingFixture($env);
            $app = $env->app;
            $iid = $f['internship_id'];

            // Add a second student with formula-like name to test end-to-end CSV neutralization
            $evilRes = $app->school->createStudentWithGuardian($f['admin'], [
                'class_id' => $f['class_id'],
                'full_name' => '=CMD|\' /C calc\'!A0',
                'student_no' => '+901',
                'email' => 'evil@example.test',
                'guardian_phone' => '5071112233',
                'guardian_full_name' => '@HYPERLINK("http://x")',
            ]);
            $wpEvil = $app->school->createWorkplace($f['admin'], $f['school_id'], [
                'department_id' => $f['department_id'],
                'name' => '-2+3+cmd',
                'quota' => 2,
            ]);
            $app->school->assignInternship($f['admin'], [
                'student_id' => $evilRes['student_id'],
                'teacher_id' => $app->schoolRepository->teacherByUserId((int) $f['teacher']['id'])['id'],
                'workplace_id' => $wpEvil,
                'term_id' => $f['term_id'],
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
            ]);

            $app->tracking->saveAttendance($f['official'], $iid, ['date' => '2026-10-26', 'status' => 'present']);
            $app->tracking->saveAttendance($f['official'], $iid, ['date' => '2026-10-27', 'status' => 'absent']);
            $app->tracking->saveEvaluation($f['official'], $iid, ['kind' => 'workplace', 'score' => 80]);
            $app->tracking->saveEvaluation($f['teacher'], $iid, ['kind' => 'teacher', 'score' => 90]);

            // Filter by school / workplace / query
            $allRows = $app->reports->rows($f['admin'], ['school_id' => (string) $f['school_id']]);
            Assert::same(2, count($allRows), 'ReportService returns both internships');

            $filtered = $app->reports->rows($f['admin'], [
                'workplace_id' => (string) $f['workplace_id'],
                'from' => '2026-10-26',
                'to' => '2026-10-26',
                'status' => 'present',
            ]);
            Assert::same(1, count($filtered));
            Assert::same(1, $filtered[0]['days_present']);
            Assert::same(0, $filtered[0]['days_absent']);
            Assert::same(null, $filtered[0]['illustrative_grade'], 'Evaluation dated 2026-11-10 excluded from 2026-10-26 window');

            $fullWindow = $app->reports->rows($f['admin'], [
                'workplace_id' => (string) $f['workplace_id'],
                'from' => '2026-10-26',
                'to' => '2026-11-10',
            ]);
            Assert::same(1, count($fullWindow));
            Assert::same(84.0, $fullWindow[0]['illustrative_grade'], 'Illustrative grade 80*0.6 + 90*0.4 = 84.0');

            // Invalid date range rejected
            Assert::problem(
                static fn() => $app->reports->rows($f['admin'], ['from' => '2026-11-10', 'to' => '2026-10-01']),
                422,
                null,
                'Inverted date filter rejected'
            );

            // End-to-end ReportService CSV escaping
            $csv = $app->reports->csv($f['admin']);
            Assert::contains("'=CMD|", $csv, 'Leading = escaped in report CSV');
            Assert::contains("'+901", $csv, 'Leading + escaped in report CSV');
            Assert::contains("'-2+3+cmd", $csv, 'Leading - escaped in report CSV');

            // Direct Csv::encode test for =, +, -, @, leading space + =, leading tab
            $unitCsv = Csv::encode(
                ['A', 'B', 'C', 'D', 'E', 'F'],
                [['=SUM(1,2)', '+1+1', '-1-1', '@SUM(A1)', '  =1+1', "\t=1+1"]]
            );
            Assert::contains("'=SUM(1,2)", $unitCsv);
            Assert::contains("'+1+1", $unitCsv);
            Assert::contains("'-1-1", $unitCsv);
            Assert::contains("'@SUM(A1)", $unitCsv);
            Assert::contains("'  =1+1", $unitCsv);
            Assert::contains("'\t=1+1", $unitCsv);
        } finally {
            $env->cleanup();
        }
    });

    // 8. VACUUM INTO backup & restore with PRAGMA integrity_check = ok & foreign_key_check = 0
    $suite->add('VACUUM INTO backup & restore passes PRAGMA integrity_check = ok & foreign_key_check = 0', static function () use ($baseTime): void {
        $env = new TestEnv($baseTime);
        try {
            $f = buildTrackingFixture($env);
            $app = $env->app;
            $app->tracking->saveAttendance($f['official'], $f['internship_id'], ['date' => '2026-10-26', 'status' => 'present']);

            $backupFile = $env->runtime . '/backups/snapshot.sqlite';
            $restoredFile = $env->runtime . '/backups/restored.sqlite';

            $app->db->backup($backupFile);
            Assert::true(is_file($backupFile), 'Backup file created');
            Assert::same(0600, fileperms($backupFile) & 0777, 'Backup file mode 0600');

            Database::restore($backupFile, $restoredFile);
            Assert::true(is_file($restoredFile), 'Restored file created');
            Assert::same(0600, fileperms($restoredFile) & 0777, 'Restored file mode 0600');

            $pdo = Database::verifySqlite($restoredFile);
            Assert::same('ok', $pdo->query('PRAGMA integrity_check')->fetchColumn(), 'PRAGMA integrity_check = ok');
            Assert::same([], $pdo->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC), 'PRAGMA foreign_key_check empty');
            Assert::same(1, (int) $pdo->query('SELECT COUNT(*) FROM internships')->fetchColumn(), 'Restored DB has internship row');
            Assert::same(1, (int) $pdo->query('SELECT COUNT(*) FROM attendance')->fetchColumn(), 'Restored DB has attendance row');
            Assert::same(1, (int) $pdo->query('SELECT COUNT(*) FROM guardians')->fetchColumn(), 'Restored DB has guardian row');
        } finally {
            $env->cleanup();
        }
    });

    return $suite->run();
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $res = runTrackingAndSecuritySuite();
    exit($res['failed'] > 0 ? 1 : 0);
}
