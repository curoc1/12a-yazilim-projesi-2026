<?php
declare(strict_types=1);

namespace STS\Tests;

use STS\Infrastructure\{GmailSmtp, TeacherMailRateLimit};

function runTeacherEnrollmentMailSuite(): array
{
    $suite = new SuiteRunner('teacher_enrollment_mail');

    $suite->add('Enrollment resolves only the eligible teacher’s saved email', static function (): void {
        $env = new TestEnv();
        try {
            $school = $env->app->school;
            $admin = $env->admin;
            $schoolId = $school->createSchool($admin, ['name' => 'Test Okulu']);
            $department = $school->createDepartment($admin, $schoolId, ['name' => 'Bilişim']);
            $otherDepartment = $school->createDepartment($admin, $schoolId, ['name' => 'Elektrik']);
            $teacher = $school->createTeacher($admin, $schoolId, [
                'department_id' => $department,
                'full_name' => 'Test Öğretmeni',
                'email' => 'teacher@example.test',
            ]);
            $teacherId = $teacher['teacher_id'];
            $teacherActor = $env->app->auth->user($teacher['user_id']);
            Assert::same('teacher@example.test', $school->teacherEnrollmentRecipient($admin, $department, $teacherId));
            Assert::problem(fn() => $school->teacherEnrollmentRecipient($teacherActor, $department, $teacherId), 403, 'yetkiniz');
            Assert::problem(fn() => $school->teacherEnrollmentRecipient($admin, $otherDepartment, $teacherId), 404, 'bulunamadı');
            Assert::problem(fn() => $school->teacherEnrollmentRecipient($admin, $department, PHP_INT_MAX), 404, 'bulunamadı');
            $env->app->db->execute('UPDATE users SET active = 0 WHERE id = ?', [$teacher['user_id']]);
            Assert::problem(fn() => $school->teacherEnrollmentRecipient($admin, $department, $teacherId), 409, 'Pasif');
        } finally {
            $env->cleanup();
        }
    });

    $suite->add('Rate limits are shared across instances and expire by elapsed time', static function (): void {
        $env = new TestEnv(bootstrapAdmin: false);
        try {
            $now = $env->clock->now();
            $rateLimit = new TeacherMailRateLimit($env->runtime);
            $rateLimit->reserve(1, $now);
            $nextRequest = new TeacherMailRateLimit($env->runtime);
            Assert::problem(fn() => $nextRequest->reserve(1, $now + 119), 429, '2 dakika');
            $nextRequest->reserve(1, $now + 120);
            for ($id = 2; $id <= 19; $id++) {
                $nextRequest->reserve($id, $now + 120);
            }
            Assert::problem(fn() => $nextRequest->reserve(20, $now + 3599), 429, 'Saatlik');
            $nextRequest->reserve(20, $now + 3600);
        } finally {
            $env->cleanup();
        }
    });

    $suite->add('SMTP configuration fails closed before connecting', static function (): void {
        $env = new TestEnv(bootstrapAdmin: false);
        try {
            $public = $env->app->config->root . '/public';
            $path = $env->runtime . '/mail-secret';
            Assert::false(GmailSmtp::acceptsRecipient("teacher@example.test\r\nBcc: extra@example.test"));
            Assert::false(GmailSmtp::acceptsRecipient('teacher@example.test,extra@example.test'));
            Assert::problem(fn() => GmailSmtp::fromPasswordFile('', $public), 503, 'yapılandırılmamış');
            Assert::problem(fn() => GmailSmtp::fromPasswordFile($public . '/index.php', $public), 503, 'yapılandırılmamış');
            file_put_contents($path, str_repeat('x', 16));
            chmod($path, 0644);
            Assert::problem(fn() => GmailSmtp::fromPasswordFile($path, $public), 503, 'yapılandırılmamış');
            chmod($path, 0600);
            Assert::true(GmailSmtp::fromPasswordFile($path, $public) instanceof GmailSmtp);
        } finally {
            $env->cleanup();
        }
    });

    return $suite->run();
}
