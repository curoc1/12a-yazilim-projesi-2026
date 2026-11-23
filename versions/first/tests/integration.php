<?php
declare(strict_types=1);

use STS\Application;
use STS\Domain\Problem;

return static function (TestSuite $t, Application $app, array $fx): void {
    $t->test('all five roles authenticate with username and email; hashes and actors are safe', function () use ($t, $app, $fx): void {
        foreach (['admin', 'teacher1', 'workplace_user1', 'student1', 'guardian1'] as $key) {
            $actor = $app->auth->login($fx[$key]['username'], $fx['passwords'][$key]);
            $t->same($fx[$key]['id'], $actor['id']);
            $t->same($fx[$key]['role'], $actor['role']);
            $byEmail = $app->auth->login($fx[$key]['email'], $fx['passwords'][$key]);
            $t->same($actor['id'], $byEmail['id']);
            $t->true(!array_key_exists('password_hash', $actor));
            $row = $app->db->one('SELECT password_hash FROM users WHERE id = ?', [$actor['id']]);
            $t->true(password_verify($fx['passwords'][$key], $row['password_hash']));
            $t->true($row['password_hash'] !== $fx['passwords'][$key]);
        }
    });

    $t->test('account uniqueness is atomic, role is not derived from username, admin actions are scoped', function () use ($t, $app, $fx): void {
        $count = (int)$app->db->one('SELECT count(*) AS n FROM users')['n'];
        $data = ['role' => 'student', 'username' => $fx['student1']['username'], 'email' => 'duplicate@fixture.invalid', 'password' => bin2hex(random_bytes(20)), 'full_name' => 'Duplicate synthetic', 'student_no' => 'DUP001', 'class_name' => '12/A'];
        $t->problem(fn() => $app->admin->createUser($fx['admin'], $data), 409);
        $data['username'] = 'different_name';
        $data['email'] = $fx['student1']['email'];
        $t->problem(fn() => $app->admin->createUser($fx['admin'], $data), 409);
        $t->same($count, (int)$app->db->one('SELECT count(*) AS n FROM users')['n']);
        $t->problem(fn() => $app->admin->createUser($fx['student1'], $data), 403);
        $t->problem(fn() => $app->admin->users($fx['guardian1']), 403);
        $data['username'] = 'admin_prefix_student';
        $data['email'] = 'prefix@fixture.invalid';
        $data['student_no'] = 'PREFIX001';
        $id = $app->admin->createUser($fx['admin'], $data);
        $actor = $app->auth->login($data['username'], $data['password']);
        $t->same($id, $actor['id']);
        $t->same('student', $actor['role']);
        $t->problem(fn() => $app->admin->users($actor), 403);
    });

    $t->test('10 failures lock for 600 seconds, expiry reopens login and successful login resets counter', function () use ($t, $app, $fx): void {
        $password = bin2hex(random_bytes(20));
        $id = $app->admin->createUser($fx['admin'], ['role' => 'guardian', 'username' => 'lock_test', 'email' => 'lock@fixture.invalid', 'password' => $password, 'full_name' => 'Lock synthetic']);
        $before = $app->clock->now();
        for ($i = 1; $i <= 10; $i++) {
            try {
                $app->auth->login('lock_test', bin2hex(random_bytes(16)));
                throw new RuntimeException('Wrong password unexpectedly accepted');
            } catch (Problem $error) {
                $t->true(in_array($error->status, $i === 10 ? [401, 423] : [401], true));
            }
        }
        $row = $app->db->one('SELECT * FROM users WHERE id = ?', [$id]);
        $t->same(10, (int)$row['failed_attempts']);
        $lockedUntil = is_numeric($row['locked_until']) ? (int)$row['locked_until'] : strtotime($row['locked_until']);
        $t->same($before + 600, $lockedUntil);
        $t->problem(fn() => $app->auth->login('lock_test', $password), 423);
        $app->clock->timestamp = $before + 601;
        try {
            $t->same($id, $app->auth->login('lock_test', $password)['id']);
            $row = $app->db->one('SELECT * FROM users WHERE id = ?', [$id]);
            $t->same(0, (int)$row['failed_attempts']);
            $t->same(null, $row['archived_at']);
            $t->true((bool)$app->auth->user($id)['active']);
        } finally {
            $app->clock->timestamp = $before;
        }
    });

    $t->test('inactive and archived accounts reject login; reset changes hash and auth version', function () use ($t, $app, $fx): void {
        $password = bin2hex(random_bytes(20));
        $id = $app->admin->createUser($fx['admin'], ['role' => 'guardian', 'username' => 'state_test', 'email' => 'state@fixture.invalid', 'password' => $password, 'full_name' => 'State synthetic']);
        foreach (['inactive', 'archived'] as $state) {
            $app->admin->setState($fx['admin'], $id, $state);
            $t->problem(fn() => $app->auth->login('state_test', $password), 401);
        }
        $app->admin->setState($fx['admin'], $id, 'active');
        $version = (int)$app->auth->user($id)['auth_version'];
        $newPassword = bin2hex(random_bytes(20));
        $app->admin->resetPassword($fx['admin'], $id, $newPassword);
        $t->true((int)$app->auth->user($id)['auth_version'] > $version);
        $t->problem(fn() => $app->auth->login('state_test', $password), 401);
        $t->same($id, $app->auth->login('state_test', $newPassword)['id']);
        $t->problem(fn() => $app->auth->login("' OR 1=1 --", $newPassword), 401);
    });

    $t->test('every role obeys internship ownership and guardian projection is narrow', function () use ($t, $app, $fx): void {
        $t->same(2, count($app->access->list($fx['admin'])));
        foreach (['teacher1', 'workplace_user1', 'student1', 'guardian1'] as $key) {
            $rows = $app->access->list($fx[$key]);
            $t->same(1, count($rows));
            $t->same($fx['internship1_id'], (int)$rows[0]['id']);
            $t->same($fx['internship1_id'], (int)$app->access->internship($fx[$key], $fx['internship1_id'])['id']);
            $t->problem(fn() => $app->access->internship($fx[$key], $fx['internship2_id']), 403);
            $t->problem(fn() => $app->tracking->detail($fx[$key], $fx['internship2_id']), 403);
        }
        $guardian = $app->access->internship($fx['guardian1'], $fx['internship1_id']);
        foreach (['email', 'phone', 'student_user_id', 'teacher_user_id', 'note', 'department'] as $field) {
            $t->true(!array_key_exists($field, $guardian));
        }
        $detail = $app->tracking->detail($fx['guardian1'], $fx['internship1_id']);
        foreach (['weekly_reports', 'visits', 'evaluations', 'risk_reviews', 'indicators'] as $field) {
            $t->true(!array_key_exists($field, $detail) || $detail[$field] === []);
        }
        $t->problem(fn() => $app->reports->rows($fx['guardian1']), 403);
        $t->problem(fn() => $app->reports->csv($fx['student1']), 403);
        $t->problem(fn() => $app->reports->csv($fx['workplace_user1']), 403);
    });

    $t->test('placement validation and FK constraints prevent invalid or duplicate relationships', function () use ($t, $app, $fx): void {
        $data = ['student_id' => $fx['student1_id'], 'teacher_id' => $fx['teacher1_id'], 'workplace_id' => $fx['workplace1_id'], 'term_id' => $fx['term_id'], 'start_date' => '2026-09-01', 'end_date' => '2027-06-30'];
        $t->problem(fn() => $app->school->assign($fx['admin'], $data), 409);
        $t->problem(fn() => $app->school->assign($fx['student1'], $data), 403);
        $data['end_date'] = '2026-08-01';
        $t->problem(fn() => $app->school->assign($fx['admin'], $data), 422);
        $t->problem(fn() => $app->school->createTerm($fx['admin'], ['name' => 'Invalid', 'start_date' => '2026-02-30', 'end_date' => '2027-06-30']), 422);
        $t->true((int)$app->db->one('PRAGMA foreign_keys')['foreign_keys'] === 1);
        $t->same([], $app->db->all('PRAGMA foreign_key_check'));
    });

    $t->test('report totals, filters and CSV obey scope and neutralize spreadsheet formulas', function () use ($t, $app, $fx): void {
        $app->tracking->saveAttendance($fx['workplace_user1'], $fx['internship1_id'], ['date' => '2026-09-07', 'status' => 'absent', 'note' => 'Synthetic absence']);
        $app->tracking->saveAttendance($fx['workplace_user2'], $fx['internship2_id'], ['date' => '2026-09-07', 'status' => 'present', 'note' => 'Unrelated cohort']);
        $app->tracking->saveAttendance($fx['workplace_user1'], $fx['internship1_id'], ['date' => '2026-09-08', 'status' => 'present', 'note' => 'Synthetic presence']);
        $rows = $app->reports->rows($fx['teacher1'], ['from' => '2026-09-07', 'to' => '2026-09-07']);
        $t->same(1, count($rows));
        $t->same(1, (int)$rows[0]['days_absent']);
        $t->same(0, (int)$rows[0]['days_present']);
        $t->same([], $app->reports->rows($fx['teacher1'], ['student_id' => $fx['student2_id']]));
        $t->problem(fn() => $app->reports->rows($fx['teacher1'], ['from' => '2026-02-30']), 422);
        $csv = $app->reports->csv($fx['teacher1']);
        $t->true(str_contains($csv, 'Synthetic student1'));
        $t->true(!str_contains($csv, 'Synthetic student2'));
        $t->true(!str_contains($csv, 'Unrelated Synthetic Workplace'));
        $t->true(str_contains($csv, "'=1+1 Synthetic Workplace"));
        $t->same(null, $rows[0]['illustrative_grade']);
    });

    $t->test('notifications are owned and current guardian relationship is rechecked', function () use ($t, $app, $fx): void {
        $own = $app->notifications->list($fx['guardian1']);
        $t->true(count($own) > 0);
        $id = (int)$own[0]['id'];
        $t->problem(fn() => $app->notifications->markRead($fx['guardian2'], $id), 403);
        $app->notifications->markRead($fx['guardian1'], $id);
        $app->school->unlinkGuardian($fx['admin'], $fx['guardian1_id'], $fx['student1_id']);
        try {
            $t->same([], $app->notifications->list($fx['guardian1']));
            $t->problem(fn() => $app->notifications->markRead($fx['guardian1'], $id), 403);
            $t->same([], $app->access->list($fx['guardian1']));
        } finally {
            $app->school->linkGuardian($fx['admin'], $fx['guardian1_id'], $fx['student1_id']);
        }
    });

    $t->test('archives preserve history, block operational writes and permit controlled restoration', function () use ($t, $app, $fx): void {
        $before = (int)$app->db->one('SELECT count(*) AS n FROM attendance WHERE internship_id = ?', [$fx['internship1_id']])['n'];
        foreach ([['internship', $fx['internship1_id']], ['term', $fx['term_id']], ['workplace', $fx['workplace1_id']]] as [$entity, $id]) {
            $app->school->archive($fx['admin'], $entity, $id, true);
            try {
                $t->problem(fn() => $app->tracking->saveAttendance($fx['workplace_user1'], $fx['internship1_id'], ['date' => '2026-09-09', 'status' => 'present', 'note' => 'Blocked archive']), 409);
                $t->same($fx['internship1_id'], (int)$app->access->internship($fx['student1'], $fx['internship1_id'])['id']);
                $t->same($before, (int)$app->db->one('SELECT count(*) AS n FROM attendance WHERE internship_id = ?', [$fx['internship1_id']])['n']);
            } finally {
                $app->school->archive($fx['admin'], $entity, $id, false);
            }
        }
        $t->problem(fn() => $app->school->archive($fx['teacher1'], 'internship', $fx['internship1_id'], true), 403);
        $t->same([], $app->db->all('PRAGMA foreign_key_check'));
    });

    $t->test('audit records actor and operation, excludes secrets and rolls back with failed transaction', function () use ($t, $app, $fx): void {
        $logs = $app->admin->auditLog($fx['admin']);
        $t->true(count($logs) > 10);
        $serialized = json_encode($logs, JSON_THROW_ON_ERROR);
        foreach ($fx['passwords'] as $password) {
            $t->true(!str_contains($serialized, $password));
        }
        $t->true(!str_contains($serialized, 'password_hash'));
        $t->problem(fn() => $app->admin->auditLog($fx['student1']), 403);
        $before = (int)$app->db->one('SELECT count(*) AS n FROM audit_logs')['n'];
        try {
            $app->db->transaction(function () use ($app, $fx): void {
                $app->audit->record((int)$fx['admin']['id'], 'synthetic.rollback', 'internship', $fx['internship1_id']);
                throw new RuntimeException('Intentional rollback');
            });
        } catch (RuntimeException $error) {
            $t->same('Intentional rollback', $error->getMessage());
        }
        $t->same($before, (int)$app->db->one('SELECT count(*) AS n FROM audit_logs')['n']);
        $reopened = Application::boot($app->config, $app->clock);
        $t->same($before, (int)$reopened->db->one('SELECT count(*) AS n FROM audit_logs')['n']);
        $t->same(1, count($reopened->reports->rows($fx['teacher1'])));
    });
};
