<?php
declare(strict_types=1);

namespace STS\Tests;

use STS\Infrastructure\{Database, SmtpDeliveryUncertain};

function runAutomationSuite(): array
{
    $suite = new SuiteRunner('design3_automation');
    $suite->add('An older database replacement applies automation migrations even with a legacy stamp', static function (): void {
        $env = new TestEnv();
        try {
            $allMigrations = dirname(__DIR__) . '/migrations';
            $olderMigrations = $env->runtime . '/older-migrations';
            mkdir($olderMigrations, 0700);
            $signatureParts = [];
            foreach (glob($allMigrations . '/*.sql') as $file) {
                $name = basename($file);
                $signatureParts[] = $name . ':' . filemtime($file) . ':' . filesize($file);
                if (!in_array($name, ['004_design3_automation.sql', '006_design3_automation_groups.sql', '007_design3_automation_log.sql'], true)) {
                    copy($file, $olderMigrations . '/' . $name);
                }
            }
            $incoming = $env->runtime . '/incoming.sqlite';
            $older = new Database($incoming);
            $older->migrate($olderMigrations, $env->clock);
            Assert::same(null, $older->one("SELECT name FROM sqlite_master WHERE name = 'automation_rules'"));
            unset($older);

            $current = $env->runtime . '/current.sqlite';
            rename($incoming, $current);
            $stamp = $env->runtime . '/.migrations.' . substr(hash('sha256', $current), 0, 12) . '.stamp';
            file_put_contents($stamp, hash('sha256', implode('|', $signatureParts)) . "\n");
            $restored = new Database($current);
            $restored->migrate($allMigrations, $env->clock);
            Assert::same(['name' => 'automation_rules'], $restored->one("SELECT name FROM sqlite_master WHERE name = 'automation_rules'"));
            Assert::same(['name' => 'automation_rule_groups'], $restored->one("SELECT name FROM sqlite_master WHERE name = 'automation_rule_groups'"));
            Assert::same(['name' => 'automation_mail_attempts'], $restored->one("SELECT name FROM sqlite_master WHERE name = 'automation_mail_attempts'"));
            Assert::same([], $restored->all('PRAGMA foreign_key_check'));
        } finally {
            $env->cleanup();
        }
    });
    $suite->add('Rules send after activation, scope by school, deduplicate recipients, cancel on pause and record results', static function (): void {
        $env = new TestEnv();
        try {
            $app = $env->app;
            $admin = $env->admin;
            $school = $app->school->createSchool($admin, ['name' => 'Test Okulu']);
            $department = $app->school->createDepartment($admin, $school, ['name' => 'Bilişim']);
            $category = $app->school->createCategory($admin, $school, ['name' => 'ATP']);
            $class = $app->school->createClass($admin, $department, ['category_id' => $category, 'name' => '12/A']);
            $anotherSchool = $app->school->createSchool($admin, ['name' => 'Farklı Okul']);
            $student = static function (int $number) use ($app, $admin, $class): void {
                $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $class, 'full_name' => 'Test Öğrencisi', 'student_no' => (string) $number,
                    'email' => 'ogrenci' . $number . '@example.test',
                    'guardian_phone' => '5301234567', 'guardian_full_name' => 'Test Velisi',
                ]);
            };
            $rule = $app->automation->save(null, [
                'name' => 'Öğrenci kaydını bildir', 'event' => 'student_created', 'school_id' => (string) $school,
                'to_student' => '1', 'addresses' => 'ogrenci2@example.test, staj@example.test',
                'subject' => 'Yeni öğrenci', 'message' => 'Kayıt ekranını kontrol edin.',
            ]);
            $other = $app->automation->save(null, [
                'name' => 'Farklı okul', 'event' => 'student_created', 'school_id' => (string) $anotherSchool,
                'addresses' => 'denetim@example.test',
            ]);
            $app->automation->setEnabled($other, true);
            $student(1);
            Assert::same([], $app->automation->history());
            $app->automation->setEnabled($rule, true);
            $student(2);
            Assert::same(2, count($app->automation->history()));
            $sent = [];
            $results = $app->automation->dispatch(static function ($to, $subject, $body) use (&$sent): void {
                Assert::same('Yeni öğrenci', $subject);
                Assert::contains('Test Okulu', $body);
                Assert::notContains('Test Öğrencisi', $body);
                $sent[] = $to;
                if ($to === 'staj@example.test') throw new \RuntimeException('Synthetic transport failure');
            });
            Assert::same(['ogrenci2@example.test', 'staj@example.test'], $sent);
            Assert::same(['sent' => 1, 'failed' => 1, 'cancelled' => 0], $results);
            $student(3);
            $app->automation->setEnabled($rule, false);
            Assert::same(0, $app->automation->dispatch(static function (): void {
                throw new \LogicException('Cancelled jobs must not be sent');
            })['sent']);
            Assert::same(3, count(array_filter($app->automation->history(), static fn(array $row): bool => $row['state'] === 'cancelled')));
            $app->automation->archive($rule);
            Assert::same(1, count($app->automation->rules()));
            Assert::same(5, count($app->automation->history()));
        } finally {
            $env->cleanup();
        }
    });
    $suite->add('One automation covers selected classes and resolves new students from events', static function (): void {
        $env = new TestEnv();
        try {
            $app = $env->app;
            $admin = $env->admin;
            $school = $app->school->createSchool($admin, ['name' => 'Kapsam Okulu']);
            $dept = $app->school->createDepartment($admin, $school, ['name' => 'Bilişim']);
            $otherDept = $app->school->createDepartment($admin, $school, ['name' => 'Elektrik']);
            $category = $app->school->createCategory($admin, $school, ['name' => 'ATP']);
            $classes = [];
            foreach ([$dept, $dept, $otherDept] as $index => $department) {
                $classes[] = $app->school->createClass($admin, $department, [
                    'category_id' => $category, 'name' => '12/' . ($index + 1),
                ]);
            }
            $input = [
                'name' => 'Sınıfa yeni öğrenci', 'event' => 'student_created', 'school_id' => $school,
                'scope_type' => 'class', 'class_ids' => [$classes[0], $classes[1]], 'to_student' => '1',
            ];
            Assert::problem(fn() => $app->automation->save(null, array_replace($input, ['class_ids' => []])), 422, 'en az bir');
            $otherSchool = $app->school->createSchool($admin, ['name' => 'Kapsam Dışı Okul']);
            Assert::problem(fn() => $app->automation->save(null, array_replace($input, ['school_id' => $otherSchool])), 422, 'aktif alan veya sınıflardan');
            $id = $app->automation->save(null, $input);
            Assert::same([$classes[0], $classes[1]], $app->automation->scopeIds($id));
            Assert::contains('Bilişim / 12/2', $app->automation->rules()[0]['group_names']);
            $app->automation->setEnabled($id, true);
            $student = static function (int $class, int $number) use ($app, $admin): void {
                $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $class, 'full_name' => 'Test Öğrencisi', 'student_no' => (string) $number,
                    'email' => 'kapsam' . $number . '@example.test',
                    'guardian_phone' => '5301234567', 'guardian_full_name' => 'Test Velisi',
                ]);
            };
            foreach ($classes as $index => $class) {
                $student($class, $index + 1);
            }
            Assert::same(['kapsam2@example.test', 'kapsam1@example.test'], array_column($app->automation->history(), 'recipient'));
            $app->automation->save($id, array_replace($input, ['scope_type' => 'department', 'department_ids' => [$otherDept]]));
            $app->automation->setEnabled($id, true);
            $student($classes[1], 4);
            $student($classes[2], 5);
            Assert::same(['kapsam5@example.test', 'kapsam2@example.test', 'kapsam1@example.test'], array_column($app->automation->history(), 'recipient'));
        } finally {
            $env->cleanup();
        }
    });
    $suite->add('Multiple school rules resolve recipients and retry only confirmed failures with audit and quota', static function (): void {
        $env = new TestEnv();
        $previousUrl = getenv('STS_ACCOUNT_LOGIN_URL', true);
        putenv('STS_ACCOUNT_LOGIN_URL=https://tasarim4.stajtakipsistemi.com/login');
        try {
            $app = $env->app;
            $f = buildTrackingFixture($env);
            $actor = (int) $env->admin['id'];
            $second = $app->school->createSchool($env->admin, ['name' => 'İkinci seçili okul']);
            $excluded = $app->school->createSchool($env->admin, ['name' => 'Kapsam dışında']);
            $input = [
                'name' => 'Yoklama özeti', 'event' => 'attendance_absent', 'scope_type' => 'schools',
                'school_ids' => [$f['school_id'], $second], 'to_admin' => '1', 'to_workplace' => '1',
                'subject' => 'Devam bildirimi',
            ];
            Assert::problem(fn() => $app->automation->save(null, array_replace($input, ['school_ids' => []])), 422, 'okul seçin');
            $rule = $app->automation->save(null, $input, $actor);
            Assert::same([$f['school_id'], $second], $app->automation->schoolIds($rule));
            Assert::contains('İkinci seçili okul', $app->automation->rules()[0]['school_names']);
            $app->automation->setEnabled($rule, true, $actor);
            $schoolRule = $app->automation->save(null, array_replace($input, ['event' => 'teacher_created', 'to_workplace' => '0']));
            $app->automation->setEnabled($schoolRule, true);
            foreach ([$second, $excluded] as $index => $school) {
                $app->school->createTeacher($env->admin, $school, [
                    'full_name' => 'Deneme Öğretmeni', 'email' => "deneme{$index}@example.test",
                ]);
            }
            Assert::same(1, $app->automation->logs(['rule' => $schoolRule])['total']);
            Assert::same(1, $app->automation->dispatch(static fn() => null)['sent']);
            $app->tracking->saveAttendance($f['official'], $f['internship_id'], [
                'date' => '2026-10-26', 'status' => 'absent', 'note' => 'Özel not örneği',
            ]);
            $status = $app->automation->dispatch(static function ($to, $subject, $body): void {
                Assert::same('Devam bildirimi', $subject);
                Assert::contains('https://tasarim4.stajtakipsistemi.com/login', $body);
                Assert::notContains('Özel not örneği', $body);
                Assert::notContains('Efe Yılmaz', $body);
                Assert::notContains('StudentPass12', $body);
                if ($to === 'admin@example.test') throw new SmtpDeliveryUncertain('No response after DATA');
                Assert::same('kemal@kuzey.example.test', $to);
                throw new \RuntimeException('Confirmed failure');
            });
            Assert::same(2, $status['failed']);
            $log = $app->automation->logs(['rule' => $rule, 'event' => 'attendance_absent', 'q' => 'devam bildirimi', 'per_page' => '20']);
            Assert::same(2, $log['total']);
            Assert::same(20, $log['perPage']);
            Assert::same(3, $log['hourly']);
            Assert::same(['failed' => 1, 'unknown' => 1], $log['summary']);
            $failed = $app->automation->logs(['state' => 'failed', 'q' => 'kuzey.example.test'])['rows'][0];
            $unknown = $app->automation->logs(['state' => 'unknown'])['rows'][0];
            Assert::same(1, (int) $failed['can_retry']);
            Assert::problem(fn() => $app->automation->retry((int) $unknown['id'], $actor), 409, 'yeniden denenemiyor');
            $app->automation->retry((int) $failed['id'], $actor);
            Assert::problem(fn() => $app->automation->retry((int) $failed['id'], $actor), 409, 'yeniden denenemiyor');
            Assert::same(3, $app->automation->logs([])['hourly']);
            Assert::same(1, $app->automation->dispatch(static fn() => null)['sent']);
            Assert::same(4, $app->automation->logs([])['hourly']);
            Assert::same(1, (int) $app->automation->logs(['state' => 'sent', 'rule' => $rule])['rows'][0]['retry_count']);
            Assert::same(0, $app->automation->logs(['to' => '2026-01-01'])['total']);
            for ($i = 4; $i < 30; ++$i) {
                $app->db->execute('INSERT INTO automation_mail_attempts(queue_id,attempted_at) VALUES(?,?)', [$failed['id'], $env->clock->now()]);
            }
            $app->tracking->saveAttendance($f['official'], $f['internship_id'], [
                'date' => '2026-10-25', 'status' => 'absent',
            ]);
            Assert::same(30, $app->automation->logs([])['hourly']);
            Assert::same(2, $app->automation->logs(['state' => 'queued'])['total']);
            Assert::same(0, $app->automation->dispatch(static function (): void {
                throw new \LogicException('The hourly quota must prevent delivery');
            })['sent']);
            Assert::same(2, $app->automation->logs(['state' => 'queued'])['total']);
            $app->automation->setEnabled($rule, false, $actor);
            $app->automation->archive($rule, $actor);
            Assert::same([
                'automation_rule_saved', 'automation_rule_enabled', 'automation_retry_queued',
                'automation_rule_paused', 'automation_rule_archived',
            ], array_column($app->db->all("SELECT action FROM audit_logs WHERE entity IN ('automation_rule','automation_delivery') ORDER BY id"), 'action'));
        } finally {
            putenv(is_string($previousUrl) ? 'STS_ACCOUNT_LOGIN_URL=' . $previousUrl : 'STS_ACCOUNT_LOGIN_URL');
            $env->cleanup();
        }
    });
    return $suite->run();
}
