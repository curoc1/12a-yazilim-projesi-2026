<?php
declare(strict_types=1);

use STS\Application;

/** Synthetic accounts only. Generated passwords stay in memory, never test output. */
function sts_fixture(Application $app): array
{
    $fx = ['passwords' => []];
    $fx['passwords']['admin'] = bin2hex(random_bytes(20));
    $adminId = $app->admin->bootstrapAdmin('fixture_admin', 'admin@fixture.invalid', $fx['passwords']['admin']);
    $fx['admin'] = $app->auth->user($adminId);
    $roles = [
        'teacher1' => 'teacher', 'teacher2' => 'teacher',
        'workplace_user1' => 'workplace', 'workplace_user2' => 'workplace',
        'student1' => 'student', 'student2' => 'student',
        'guardian1' => 'guardian', 'guardian2' => 'guardian',
    ];
    foreach ($roles as $key => $role) {
        $fx['passwords'][$key] = bin2hex(random_bytes(20));
        $data = [
            'username' => 'fixture_' . $key,
            'email' => $key . '@fixture.invalid',
            'password' => $fx['passwords'][$key],
            'role' => $role,
            'full_name' => 'Synthetic ' . $key,
            'student_no' => $role === 'student' ? ($key === 'student1' ? 'SYN001' : 'SYN002') : '',
            'class_name' => $key === 'student1' ? '12/A' : '12/B',
            'department' => 'Synthetic Computing',
            'phone' => '',
        ];
        $id = $app->admin->createUser($fx['admin'], $data);
        $fx[$key] = $app->auth->user($id);
        $table = ['student' => 'students', 'teacher' => 'teachers', 'guardian' => 'guardians'][$role] ?? null;
        if ($table !== null) {
            $profile = $app->db->one('SELECT id FROM ' . $table . ' WHERE user_id = ?', [$id]);
            if ($profile === null) {
                throw new RuntimeException('Fixture profile missing for ' . $key);
            }
            $fx[$key . '_id'] = (int)$profile['id'];
        }
    }
    $fx['term_id'] = $app->school->createTerm($fx['admin'], [
        'name' => 'Synthetic 2026–2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30',
    ]);
    for ($cohort = 1; $cohort <= 2; $cohort++) {
        $fx['workplace' . $cohort . '_id'] = $app->school->createWorkplace($fx['admin'], [
            'name' => $cohort === 1 ? '=1+1 Synthetic Workplace' : 'Unrelated Synthetic Workplace',
            'address' => 'Synthetic test address', 'sector' => 'Computing', 'phone' => '',
        ]);
        $app->school->linkOfficial($fx['admin'], $fx['workplace' . $cohort . '_id'], (int)$fx['workplace_user' . $cohort]['id']);
        $app->school->linkGuardian($fx['admin'], $fx['guardian' . $cohort . '_id'], $fx['student' . $cohort . '_id']);
        $fx['internship' . $cohort . '_id'] = $app->school->assign($fx['admin'], [
            'student_id' => $fx['student' . $cohort . '_id'],
            'teacher_id' => $fx['teacher' . $cohort . '_id'],
            'workplace_id' => $fx['workplace' . $cohort . '_id'],
            'term_id' => $fx['term_id'],
            'start_date' => '2026-09-01', 'end_date' => '2027-06-30',
        ]);
    }
    return $fx;
}
