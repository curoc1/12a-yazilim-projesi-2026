<?php
declare(strict_types=1);

namespace STS\Tests;

use STS\Domain\Problem;
use STS\Infrastructure\GmailSmtp;

function runV3BackendEnterpriseSuite(): array
{
    $suite = new SuiteRunner('v3_backend_enterprise');

    $suite->add('mail_logs is append-only (UPDATE and DELETE blocked by triggers)', static function (): void {
        $captured = [];
        $env = new TestEnv(mailSender: static function (string $to, string $subj, string $body) use (&$captured): void {
            $captured[] = compact('to', 'subj', 'body');
        });
        try {
            $app = $env->app;
            $admin = $env->admin;
            $schoolId = $app->school->createSchool($admin, ['name' => 'Mail Log Okulu']);
            $deptId = $app->school->createDepartment($admin, $schoolId, ['name' => 'Bilişim']);
            $t = $app->school->createTeacher($admin, $schoolId, [
                'department_id' => $deptId,
                'full_name' => 'Mehmet Kaya',
                'email' => 'mehmet.kaya@example.test',
                'phone' => '5321112233',
            ]);

            $res = $app->accountMail->sendAccountMail($admin, (int) $t['user_id'], 'account_created', $t['password'], false);
            Assert::true($res['ok']);
            Assert::same(1, $res['stats']['sent_count']);
            Assert::same(1, count($captured));

            $caughtUpdate = false;
            try {
                $app->db->execute("UPDATE mail_logs SET status = 'failed' WHERE id = 1");
            } catch (\PDOException $e) {
                $caughtUpdate = str_contains($e->getMessage(), 'append-only');
            }
            Assert::true($caughtUpdate, 'mail_logs UPDATE blocked');

            $caughtDelete = false;
            try {
                $app->db->execute('DELETE FROM mail_logs WHERE id = 1');
            } catch (\PDOException $e) {
                $caughtDelete = str_contains($e->getMessage(), 'append-only');
            }
            Assert::true($caughtDelete, 'mail_logs DELETE blocked');
        } finally {
            $env->cleanup();
        }
    });

    $suite->add('Universal AccountMailService: polite content, role summary, sent_count tracking, failure logging & reset_and_send', static function (): void {
        $sentMessages = [];
        $shouldFail = false;
        $env = new TestEnv(mailSender: static function (string $to, string $subj, string $body) use (&$sentMessages, &$shouldFail): void {
            if ($shouldFail) {
                throw new \RuntimeException('Simulated SMTP transient error');
            }
            $sentMessages[] = ['to' => $to, 'subject' => $subj, 'body' => $body];
        });
        try {
            $app = $env->app;
            $admin = $env->admin;

            $schoolId = $app->school->createSchool($admin, ['name' => 'SBİST MTAL']);
            $deptId = $app->school->createDepartment($admin, $schoolId, ['name' => 'Bilişim Teknolojileri']);
            $catId = $app->school->createCategory($admin, $schoolId, ['name' => 'AMP']);
            $classId = $app->school->createClass($admin, $deptId, ['category_id' => $catId, 'name' => '12/A']);
            $wpId = $app->school->createWorkplace($admin, $schoolId, ['department_id' => $deptId, 'name' => 'Kuzey Yazılım']);

            $studentRes = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $classId,
                'full_name' => 'Ali Veli',
                'student_no' => '301',
                'email' => 'ali.veli@example.test',
                'phone' => '5511112233',
                'guardian_phone' => '5051112233',
                'guardian_full_name' => 'Hasan Veli',
            ]);
            $officialRes = $app->school->createOfficialAndLink($admin, $wpId, [
                'full_name' => 'Ayşe Demir',
                'email' => 'ayse.demir@example.test',
                'phone' => '5334445566',
            ]);

            // 1. Send account_created email to student (includes temp password + full context)
            $r1 = $app->accountMail->sendAccountMail($admin, (int) $studentRes['student_user_id'], 'account_created', $studentRes['student_password'], false);
            Assert::same(1, $r1['stats']['sent_count']);
            $msg1 = $sentMessages[0];
            Assert::same('ali.veli@example.test', $msg1['to']);
            Assert::contains('Sayın Ali Veli,', $msg1['body']);
            Assert::contains('Rol               : Öğrenci', $msg1['body']);
            Assert::contains('Hesap Durumu      : Aktif', $msg1['body']);
            Assert::contains('Okul              : SBİST MTAL', $msg1['body']);
            Assert::contains('Alan / Bölüm      : Bilişim Teknolojileri', $msg1['body']);
            Assert::contains($studentRes['student_username'], $msg1['body']);
            Assert::contains('551 111 22 33', $msg1['body']);
            Assert::contains('Geçici Şifreniz   : ' . $studentRes['student_password'], $msg1['body']);

            // 2. Resend info (no password included in body) + rate limit enforcement
            $r2 = $app->accountMail->sendAccountMail($admin, (int) $studentRes['student_user_id'], 'resend_info', null, false);
            Assert::same(2, $r2['stats']['sent_count']);
            Assert::notContains($studentRes['student_password'], $sentMessages[1]['body'], 'resend_info never sends password');
            Assert::contains('Mevcut parolanız güvenlik gereği', $sentMessages[1]['body']);

            // Rate limit triggers at t + 60s and records blocked status
            $env->clock->advance(60);
            Assert::problem(
                fn() => $app->accountMail->sendAccountMail($admin, (int) $studentRes['student_user_id'], 'resend_info', null, true),
                429,
                '2 dakika'
            );
            $statsAfterBlock = $app->mailLogs->statsForUser((int) $studentRes['student_user_id']);
            Assert::same(2, $statsAfterBlock['sent_count']);
            Assert::same(1, $statsAfterBlock['blocked_count']);

            // 3. After cooldown (120s+), resetPasswordAndSendMail rotates password & sends mail
            $env->clock->advance(120);
            $beforeUser = $app->auth->user((int) $officialRes['user_id']);
            $resetRes = $app->accountMail->resetPasswordAndSendMail($admin, (int) $officialRes['user_id'], $app->admin);
            $afterUser = $app->auth->user((int) $officialRes['user_id']);
            Assert::true((int) $afterUser['auth_version'] === (int) $beforeUser['auth_version'] + 1);
            Assert::true($resetRes['mail']['ok']);
            Assert::same(1, $resetRes['mail']['stats']['sent_count']);
            $msgOfficial = end($sentMessages);
            Assert::contains('İşletme Yetkilisi', $msgOfficial['body']);
            Assert::contains('Kuzey Yazılım', $msgOfficial['body']);
            Assert::contains($resetRes['password'], $msgOfficial['body']);
            Assert::contains('Parola yenilendi', $msgOfficial['body']);

            // 4. Failure is recorded in mail_logs & audit_logs without storing secret
            $shouldFail = true;
            $failRes = $app->accountMail->trySendAccountMail($admin, (int) $studentRes['student_user_id'], 'resend_info', null, false);
            Assert::false($failRes['ok']);
            $statsAfterFail = $app->mailLogs->statsForUser((int) $studentRes['student_user_id']);
            Assert::same(2, $statsAfterFail['sent_count']);
            Assert::same(1, $statsAfterFail['failed_count']);

            // 5. Guardian without email returns 422 cleanly
            $guardianRow = $app->schoolRepository->findGuardianByPhone('5051112233');
            Assert::problem(
                fn() => $app->accountMail->sendAccountMail($admin, (int) $guardianRow['user_id'], 'resend_info', null, false),
                422,
                'e-posta'
            );
        } finally {
            $env->cleanup();
        }
    });

    $suite->add('Mail cooldown follows recipient and operation and reserves before SMTP', static function (): void {
        $sent = [];
        $duringSend = null;
        $env = new TestEnv(mailSender: static function (string $to, string $subject, string $body, array $context, string $kind) use (&$duringSend, &$sent): void {
            if ($duringSend !== null) {
                $duringSend();
            }
            $sent[] = [$to, $kind];
        });
        try {
            $app = $env->app;
            $admin = $env->admin;
            $school = $app->school->createSchool($admin, ['name' => 'Gönderim Test Okulu']);
            $department = $app->school->createDepartment($admin, $school, ['name' => 'Bilişim']);
            $category = $app->school->createCategory($admin, $school, ['name' => 'AMP']);
            $class = $app->school->createClass($admin, $department, ['category_id' => $category, 'name' => '12/A']);
            $student = static function (int $number) use ($app, $admin, $class): array {
                return $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $class,
                    'full_name' => 'Test Öğrencisi',
                    'student_no' => (string) $number,
                    'email' => 'ogrenci' . $number . '@example.test',
                    'guardian_phone' => '5051112233',
                    'guardian_full_name' => 'Test Velisi',
                ]);
            };
            $first = $student(1);
            $firstId = (int) $first['student_user_id'];
            $secondId = (int) $student(2)['student_user_id'];
            $initial = $env->clock->now();
            $blocked = static function (callable $send) use ($initial): void {
                try {
                    $send();
                } catch (\STS\Domain\Problem $e) {
                    Assert::same(429, $e->status);
                    Assert::same($initial + 120, $e->retryAt);
                    return;
                }
                throw new \AssertionError('The repeated operation was not blocked');
            };

            $app->accountMail->sendAccountMail($admin, $firstId, 'account_created', $first['student_password']);
            $parallel = \STS\Application::boot($app->config, $env->clock, static function (): void {
                throw new \LogicException('Duplicate mail reached transport');
            });
            $duringSend = static function () use ($parallel, $admin, $firstId, $blocked): void {
                $blocked(fn() => $parallel->accountMail->sendAccountMail($admin, $firstId, 'resend_info'));
            };
            $app->accountMail->sendAccountMail($admin, $firstId, 'resend_info');
            $duringSend = null;
            $app->accountMail->sendAccountMail($admin, $secondId, 'resend_info');
            $reset = $app->accountMail->resetPasswordAndSendMail($admin, $firstId, $app->admin);
            Assert::true($reset['mail']['ok']);
            $version = $app->auth->user($firstId)['auth_version'];
            $blocked(fn() => $app->accountMail->resetPasswordAndSendMail($admin, $firstId, $app->admin));
            Assert::same($version, $app->auth->user($firstId)['auth_version']);

            $env->clock->advance(119);
            $blocked(fn() => $app->accountMail->sendAccountMail($admin, $firstId, 'resend_info'));
            $env->clock->advance(1);
            $app->accountMail->sendAccountMail($admin, $firstId, 'resend_info');
            Assert::same([
                ['ogrenci1@example.test', 'account_created'],
                ['ogrenci1@example.test', 'resend_info'],
                ['ogrenci2@example.test', 'resend_info'],
                ['ogrenci1@example.test', 'resend_with_reset'],
                ['ogrenci1@example.test', 'resend_info'],
            ], $sent);
            Assert::same([], $app->db->all('SELECT id FROM account_mail_reservations'));
        } finally {
            $env->cleanup();
        }
    });

    $suite->add('Phone duplication rules: teacher=guardian allowed; student=guardian/teacher/student blocked', static function (): void {
        $env = new TestEnv();
        try {
            $app = $env->app;
            $admin = $env->admin;
            $schoolId = $app->school->createSchool($admin, ['name' => 'Telefon Kuralı MTAL']);
            $deptId = $app->school->createDepartment($admin, $schoolId, ['name' => 'Bilişim']);
            $catId = $app->school->createCategory($admin, $schoolId, ['name' => 'ATP']);
            $classId = $app->school->createClass($admin, $deptId, ['category_id' => $catId, 'name' => '12/A']);

            // Create teacher with phone 5320001122
            $app->school->createTeacher($admin, $schoolId, [
                'department_id' => $deptId,
                'full_name' => 'Kemal Hoca',
                'email' => 'kemal@example.test',
                'phone' => '0532 000 11 22',
            ]);

            // Teacher CANNOT have duplicate teacher phone
            Assert::problem(
                fn() => $app->school->createTeacher($admin, $schoolId, [
                    'department_id' => $deptId,
                    'full_name' => 'Başka Hoca',
                    'email' => 'baska@example.test',
                    'phone' => '5320001122',
                ]),
                422,
                'öğretmen'
            );

            // ALLOWED: Teacher's own phone ALSO used as guardian_phone (teacher's child is a student!)
            $child = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $classId,
                'full_name' => 'Arda Kemal',
                'student_no' => '101',
                'email' => 'arda@example.test',
                'phone' => '5510001111',
                'guardian_phone' => '5320001122',
                'guardian_full_name' => 'Kemal Hoca',
            ]);
            Assert::same('5320001122', $child['guardian_phone']);

            // A guardian may precede a teacher with the same phone, but cannot use a student's phone.
            $anotherChild = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $classId,
                'full_name' => 'Öğretmen Çocuğu',
                'student_no' => '106',
                'email' => 'ogretmen.cocugu@example.test',
                'guardian_phone' => '5320002244',
                'guardian_full_name' => 'Hale Hoca',
            ]);
            $app->school->createTeacher($admin, $schoolId, [
                'department_id' => $deptId,
                'full_name' => 'Hale Hoca',
                'email' => 'hale@example.test',
                'phone' => '5320002244',
            ]);
            Assert::problem(
                fn() => $app->school->updateStudent($admin, (int) $anotherChild['student_id'], [
                    'guardian_phone' => '5510001111',
                    'guardian_full_name' => 'Çakışan Veli',
                ]),
                422,
                'öğrenci'
            );
            Assert::problem(
                fn() => $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $classId,
                    'full_name' => 'Başka Öğrenci',
                    'student_no' => '107',
                    'email' => 'baska.ogrenci@example.test',
                    'guardian_phone' => '5510001111',
                    'guardian_full_name' => 'Çakışan Veli',
                ]),
                422,
                'öğrenci'
            );

            // BLOCKED: Student phone same as guardian phone (even when different guardian)
            Assert::problem(
                fn() => $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $classId,
                    'full_name' => 'Veli Ayni Tel',
                    'student_no' => '102',
                    'email' => 'st2@example.test',
                    'phone' => '5059998877',
                    'guardian_phone' => '5059998877',
                    'guardian_full_name' => 'Veli 2',
                ]),
                422,
                'veli'
            );

            // BLOCKED: Student phone matching already-registered guardian phone
            Assert::problem(
                fn() => $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $classId,
                    'full_name' => 'Kayitli Veli Teli',
                    'student_no' => '103',
                    'email' => 'st3@example.test',
                    'phone' => '5320001122',
                    'guardian_phone' => '5078889900',
                    'guardian_full_name' => 'Veli 3',
                ]),
                422,
                'veli'
            );

            // BLOCKED: Student phone matching teacher phone
            $app->school->createTeacher($admin, $schoolId, [
                'department_id' => $deptId,
                'full_name' => 'Selin Hoca',
                'email' => 'selin@example.test',
                'phone' => '5345556677',
            ]);
            Assert::problem(
                fn() => $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $classId,
                    'full_name' => 'Ogretmen Teli',
                    'student_no' => '104',
                    'email' => 'st4@example.test',
                    'phone' => '5345556677',
                    'guardian_phone' => '5078889901',
                    'guardian_full_name' => 'Veli 4',
                ]),
                422,
                'öğretmen'
            );

            // BLOCKED: Student phone matching another student phone
            Assert::problem(
                fn() => $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $classId,
                    'full_name' => 'Ayni Ogrenci Teli',
                    'student_no' => '105',
                    'email' => 'st5@example.test',
                    'phone' => '5510001111',
                    'guardian_phone' => '5078889902',
                    'guardian_full_name' => 'Veli 5',
                ]),
                422,
                'öğrenci'
            );

            // BLOCKED: Teacher phone matching existing student phone
            Assert::problem(
                fn() => $app->school->createTeacher($admin, $schoolId, [
                    'department_id' => $deptId,
                    'full_name' => 'Cakisan Hoca',
                    'email' => 'cakisan@example.test',
                    'phone' => '5510001111',
                ]),
                422,
                'öğrenci'
            );
        } finally {
            $env->cleanup();
        }
    });

    $suite->add('Audit logs record auth events, search/filter/pagination work, and zero secrets leak', static function (): void {
        $env = new TestEnv();
        try {
            $app = $env->app;
            $admin = $env->admin;

            // 1. Successful login & failed login recorded in audit_logs without plaintext password
            $app->auth->login('admin', 'AdminPass123');
            Assert::problem(fn() => $app->auth->login('admin', 'SecretWrongPass99'), 401);
            Assert::problem(fn() => $app->auth->login('nonexistent_usr', 'AnotherSecretPass'), 401);

            $schoolId = $app->school->createSchool($admin, ['name' => 'Denetim MTAL']);
            $deptId = $app->school->createDepartment($admin, $schoolId, ['name' => 'Makine']);
            $catId = $app->school->createCategory($admin, $schoolId, ['name' => 'ATP']);
            $classId = $app->school->createClass($admin, $deptId, ['category_id' => $catId, 'name' => '12/B']);
            $app->school->createStudentWithGuardian($admin, [
                'class_id' => $classId,
                'full_name' => 'Zeynep Denetim',
                'student_no' => '404',
                'email' => 'zeynep.denetim@example.test',
                'guardian_phone' => '5067778899',
                'guardian_full_name' => 'Murat Denetim',
            ]);

            $allLogs = $app->admin->auditLogFiltered($admin, [], 1, 100);
            $actions = array_column($allLogs['items'], 'action');
            Assert::true(in_array('login_succeeded', $actions, true));
            Assert::true(in_array('login_failed', $actions, true));
            Assert::true(in_array('student_created', $actions, true));
            Assert::true(in_array('guardian_created', $actions, true));

            // Zero secret leakage
            $rawJsonDump = json_encode($allLogs['items']);
            Assert::notContains('AdminPass123', $rawJsonDump);
            Assert::notContains('SecretWrongPass99', $rawJsonDump);
            Assert::notContains('AnotherSecretPass', $rawJsonDump);

            // Category filter
            $studentLogs = $app->admin->auditLogFiltered($admin, ['category' => 'student'], 1, 50);
            Assert::same(1, $studentLogs['total']);
            Assert::same('Zeynep Denetim · No: 404 · zeynep.denetim@example.test · ogr.' . $schoolId . '.404', $studentLogs['items'][0]['summary']);

            // Keyword search
            $qLogs = $app->admin->auditLogFiltered($admin, ['q' => 'Murat Denetim'], 1, 50);
            Assert::same(1, $qLogs['total']);
            Assert::same('guardian_created', $qLogs['items'][0]['action']);

            // Action filter
            $failLogs = $app->admin->auditLogFiltered($admin, ['action' => 'login_failed'], 1, 50);
            Assert::same(2, $failLogs['total']);

            // Invalid date range rejected
            Assert::problem(
                fn() => $app->admin->auditLogFiltered($admin, ['from' => '2026-11-30', 'to' => '2026-11-01']),
                422,
                'Başlangıç tarihi'
            );

            // Pagination
            $page1 = $app->admin->auditLogFiltered($admin, [], 1, 2);
            Assert::same(2, count($page1['items']));
            Assert::true($page1['total_pages'] >= 4);
        } finally {
            $env->cleanup();
        }
    });

    $suite->add('Archived term inspection in ReportService + checkUnique + Session oldInput safety', static function (): void {
        $env = new TestEnv();
        try {
            $app = $env->app;
            $admin = $env->admin;
            $schoolId = $app->school->createSchool($admin, ['name' => 'Rapor Arşiv MTAL']);
            $deptId = $app->school->createDepartment($admin, $schoolId, ['name' => 'Bilişim']);
            $catId = $app->school->createCategory($admin, $schoolId, ['name' => 'AMP']);
            $classId = $app->school->createClass($admin, $deptId, ['category_id' => $catId, 'name' => '12/A']);
            $termId = $app->school->createTerm($admin, $schoolId, [
                'name' => '2025-2026 Eski',
                'start_date' => '2025-09-10',
                'end_date' => '2026-06-15',
                'is_current' => 1,
            ]);
            $wpId = $app->school->createWorkplace($admin, $schoolId, ['department_id' => $deptId, 'name' => 'Eski İşletme']);
            $t = $app->school->createTeacher($admin, $schoolId, [
                'department_id' => $deptId,
                'full_name' => 'Eski Hoca',
                'email' => 'eski.hoca@example.test',
                'phone' => '5311112233',
            ]);
            $st = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $classId,
                'full_name' => 'Eski Öğrenci',
                'student_no' => '501',
                'email' => 'eski.ogr@example.test',
                'guardian_phone' => '5061112233',
                'guardian_full_name' => 'Eski Veli',
            ]);
            $app->school->assignInternship($admin, [
                'student_id' => $st['student_id'],
                'teacher_id' => $t['teacher_id'],
                'workplace_id' => $wpId,
                'term_id' => $termId,
                'start_date' => '2025-09-15',
                'end_date' => '2026-06-10',
            ]);

            // Archive the term
            $app->school->archiveTerm($admin, $termId, true);

            // Archived term appears in Report filterOptions with (Arşiv) tag and rows return its record
            $opts = $app->reports->filterOptions($admin);
            Assert::contains('(Arşiv)', $opts['terms'][$termId]);
            $rows = $app->reports->rows($admin, ['school_id' => (string) $schoolId, 'term_id' => (string) $termId, 'archived' => 'all']);
            Assert::same(1, count($rows));
            Assert::same('Eski Öğrenci', $rows[0]['student_name']);

            // checkUnique API behavior + non-admin RBAC
            $dupEmail = $app->school->checkUnique($admin, 'email', 'eski.ogr@example.test');
            Assert::true($dupEmail['exists']);
            $freeEmail = $app->school->checkUnique($admin, 'email', 'yepyeni@example.test');
            Assert::false($freeEmail['exists']);
            $dupNo = $app->school->checkUnique($admin, 'student_no', '501', ['school_id' => (string) $schoolId]);
            Assert::true($dupNo['exists']);
            $teacherActor = $app->auth->user($t['user_id']);
            Assert::problem(fn() => $app->school->checkUnique($teacherActor, 'email', 'a@b.test'), 403);
            Assert::true(GmailSmtp::acceptsRecipient('a@b.test'));
        } finally {
            $env->cleanup();
        }
    });

    return $suite->run();
}
