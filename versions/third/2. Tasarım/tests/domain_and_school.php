<?php
declare(strict_types=1);

namespace STS\Tests;

require_once __DIR__ . '/fixtures.php';

use STS\Domain\{PasswordGenerator, Validate};

function runDomainAndSchoolSuite(): array
{
    $suite = new SuiteRunner('domain_and_school');

    // 1. PasswordGenerator & Validate::password
    $suite->add('PasswordGenerator produces non-zero-leading 8-char password & Validate::password enforces rules', static function (): void {
        for ($i = 0; $i < 250; ++$i) {
            $pw = PasswordGenerator::generate();
            Assert::same(8, strlen($pw), 'Default generated password length must be 8');
            Assert::false(str_starts_with($pw, '0'), 'Generated password must never start with 0');
            Assert::same($pw, Validate::password($pw), 'Generated password must pass Validate::password');
        }

        $pw16 = PasswordGenerator::generate(16);
        Assert::same(16, strlen($pw16), 'Custom length 16');
        Assert::false(str_starts_with($pw16, '0'), 'Custom length must not start with 0');

        Assert::problem(static fn() => PasswordGenerator::generate(7), 422, '8 ile 72', 'Length < 8 rejected');
        Assert::problem(static fn() => PasswordGenerator::generate(73), 422, '8 ile 72', 'Length > 72 rejected');

        Assert::problem(static fn() => Validate::password('0Abcdefg'), 422, '0 (sıfır)', 'Leading zero rejected');
        Assert::problem(static fn() => Validate::password('0123456789'), 422, '0 (sıfır)', 'Numeric leading zero rejected');
        Assert::problem(static fn() => Validate::password('Abc1234'), 422, '8–72', '7 chars rejected');
        Assert::problem(static fn() => Validate::password(''), 422, '8–72', 'Empty rejected');
        Assert::problem(static fn() => Validate::password(str_repeat('A', 73)), 422, '8–72', '73 chars rejected');
        Assert::problem(static fn() => Validate::password("Abcd123\0"), 422, '8–72', 'NUL byte rejected');
        Assert::same('A0bcdefg', Validate::password('A0bcdefg'), 'Non-leading zero allowed');
    });

    // 2. Multi-school isolation & zero hardcoding
    $suite->add('Multi-school isolation (Meslek Lisesi + Anadolu Lisesi) & zero hardcoding', static function (): void {
        $env = new TestEnv();
        try {
            $app = $env->app;
            $admin = $env->admin;

            // School A: Meslek Lisesi with Bilişim + ATP/AMP
            $mtalId = $app->school->createSchool($admin, [
                'name' => 'Örnek Meslek Lisesi',
                'code' => '340901',
                'city' => 'İstanbul',
                'district' => 'Kadıköy',
                'address' => 'Kadıköy / İstanbul',
            ]);
            $deptBilisim = $app->school->createDepartment($admin, $mtalId, ['name' => 'Bilişim', 'code' => 'BIL']);
            $catAtp = $app->school->createCategory($admin, $mtalId, ['name' => 'ATP']);
            $catAmp = $app->school->createCategory($admin, $mtalId, ['name' => 'AMP']);
            $clsAtp = $app->school->createClass($admin, $deptBilisim, ['category_id' => $catAtp, 'name' => '12/A']);
            $clsAmp = $app->school->createClass($admin, $deptBilisim, ['category_id' => $catAmp, 'name' => '12/B']);
            $termMtal = $app->school->createTerm($admin, $mtalId, [
                'name' => '2026-2027',
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
                'is_current' => true,
            ]);
            $teacherMtal = $app->school->createTeacher($admin, $mtalId, [
                'department_id' => $deptBilisim,
                'full_name' => 'Meral Koç',
                'email' => 'meral@mtal.example.test',
            ]);
            $wpMtal = $app->school->createWorkplace($admin, $mtalId, [
                'department_id' => $deptBilisim,
                'name' => 'Tekno Yazılım',
                'quota' => 5,
            ]);

            // School B: Anadolu Lisesi with Sayısal/Sözel + custom category
            $anadoluId = $app->school->createSchool($admin, [
                'name' => 'Atatürk Anadolu Lisesi',
                'code' => '060501',
                'city' => 'Ankara',
                'district' => 'Çankaya',
                'address' => 'Çankaya / Ankara',
            ]);
            $deptSayisal = $app->school->createDepartment($admin, $anadoluId, ['name' => 'Sayısal', 'code' => 'SAY']);
            $deptSozel = $app->school->createDepartment($admin, $anadoluId, ['name' => 'Sözel', 'code' => 'SOZ']);
            $catCustom = $app->school->createCategory($admin, $anadoluId, ['name' => 'Fen & Proje']);
            $clsSayisal = $app->school->createClass($admin, $deptSayisal, ['category_id' => $catCustom, 'name' => '11/F']);
            $termAnadolu = $app->school->createTerm($admin, $anadoluId, [
                'name' => '2026-2027',
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
                'is_current' => true,
            ]);
            $teacherAnadolu = $app->school->createTeacher($admin, $anadoluId, [
                'department_id' => $deptSayisal,
                'full_name' => 'Deniz Çelik',
                'email' => 'deniz@anadolu.example.test',
            ]);
            $wpAnadolu = $app->school->createWorkplace($admin, $anadoluId, [
                'department_id' => $deptSayisal,
                'name' => 'Ankara Ar-Ge',
                'quota' => 3,
            ]);

            // Verify school isolation of departments, categories, and classes
            Assert::same(2, count($app->school->listSchools($admin)), '2 active schools');
            Assert::same(1, count($app->school->listDepartments($admin, $mtalId)), 'MTAL has 1 dept');
            Assert::same(2, count($app->school->listDepartments($admin, $anadoluId)), 'Anadolu has 2 depts');
            Assert::same(['AMP', 'ATP'], array_column($app->school->listCategories($admin, $mtalId), 'name'), 'MTAL categories');
            Assert::same(['Fen & Proje'], array_column($app->school->listCategories($admin, $anadoluId), 'name'), 'Anadolu custom category');
            Assert::same(2, count($app->school->listClasses($admin, $deptBilisim)), 'MTAL Bilişim has 2 classes');
            Assert::same(1, count($app->school->listClasses($admin, $deptSayisal)), 'Anadolu Sayısal has 1 class');
            Assert::same(0, count($app->school->listClasses($admin, $deptSozel)), 'Anadolu Sözel has 0 classes');

            // Cross-school category rejected
            Assert::problem(
                static fn() => $app->school->createClass($admin, $deptBilisim, ['category_id' => $catCustom, 'name' => '12/X']),
                422,
                'bu okula ait değil',
                'Cross-school category rejected'
            );

            // Create students in each school & verify cross-school internship assignment rejected
            $stMtal = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $clsAtp,
                'full_name' => 'Can Özkan',
                'student_no' => '201',
                'email' => 'can@mtal.example.test',
                'guardian_phone' => '5301112233',
                'guardian_full_name' => 'Ali Özkan',
            ]);
            $stAnadolu = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $clsSayisal,
                'full_name' => 'Ece Şahin',
                'student_no' => '201', // same student_no allowed in different school!
                'email' => 'ece@anadolu.example.test',
                'guardian_phone' => '5312223344',
                'guardian_full_name' => 'Ayşe Şahin',
            ]);

            Assert::problem(
                static fn() => $app->school->assignInternship($admin, [
                    'student_id' => $stMtal['student_id'],
                    'teacher_id' => $teacherAnadolu['teacher_id'],
                    'workplace_id' => $wpMtal,
                    'term_id' => $termMtal,
                    'start_date' => '2026-09-14',
                    'end_date' => '2027-06-18',
                ]),
                422,
                'aynı okula ait',
                'Cross-school teacher rejected'
            );

            Assert::problem(
                static fn() => $app->school->assignInternship($admin, [
                    'student_id' => $stMtal['student_id'],
                    'teacher_id' => $teacherMtal['teacher_id'],
                    'workplace_id' => $wpAnadolu,
                    'term_id' => $termMtal,
                    'start_date' => '2026-09-14',
                    'end_date' => '2027-06-18',
                ]),
                422,
                'aynı okula ait',
                'Cross-school workplace rejected'
            );

            Assert::problem(
                static fn() => $app->school->assignInternship($admin, [
                    'student_id' => $stMtal['student_id'],
                    'teacher_id' => $teacherMtal['teacher_id'],
                    'workplace_id' => $wpMtal,
                    'term_id' => $termAnadolu,
                    'start_date' => '2026-09-14',
                    'end_date' => '2027-06-18',
                ]),
                422,
                'aynı okula ait',
                'Cross-school term rejected'
            );

            // Cross-school teacher tenant isolation across ALL SchoolService read methods
            $mtalTeacherActor = $app->auth->user($teacherMtal['user_id']);
            $anadoluTeacherActor = $app->auth->user($teacherAnadolu['user_id']);

            // listSchools & globalStats scoped strictly to teacher's own school
            $mtalTeacherSchools = $app->school->listSchools($mtalTeacherActor);
            Assert::same(1, count($mtalTeacherSchools), 'Teacher listSchools returns only own school');
            Assert::same($mtalId, (int) $mtalTeacherSchools[0]['id'], 'Teacher sees own school ID');

            $mtalGlobalStats = $app->school->globalStats($mtalTeacherActor);
            Assert::same(1, $mtalGlobalStats['schools'], 'Teacher globalStats schools === 1');
            Assert::same(1, $mtalGlobalStats['departments'], 'Teacher globalStats scoped to own school depts');
            Assert::same(1, $mtalGlobalStats['total_students'], 'Teacher globalStats scoped to own school students');

            // Own school reads succeed for teacher
            Assert::same($mtalId, (int) $app->school->getSchool($mtalTeacherActor, $mtalId)['id']);
            Assert::same(1, count($app->school->listDepartments($mtalTeacherActor, $mtalId)));
            Assert::same(2, count($app->school->listClasses($mtalTeacherActor, $deptBilisim)));
            Assert::same(1, count($app->school->classRoster($mtalTeacherActor, $clsAtp)));
            Assert::same($stMtal['student_id'], (int) $app->school->studentDetail($mtalTeacherActor, $stMtal['student_id'])['student']['id']);

            // Cross-school teacher blocked (403) across EVERY read endpoint
            Assert::problem(static fn() => $app->school->getSchool($anadoluTeacherActor, $mtalId), 403, null, 'Cross-school getSchool 403');
            Assert::problem(static fn() => $app->school->schoolStats($anadoluTeacherActor, $mtalId), 403, null, 'Cross-school schoolStats 403');
            Assert::problem(static fn() => $app->school->listDepartments($anadoluTeacherActor, $mtalId), 403, null, 'Cross-school listDepartments 403');
            Assert::problem(static fn() => $app->school->getDepartment($anadoluTeacherActor, $deptBilisim), 403, null, 'Cross-school getDepartment 403');
            Assert::problem(static fn() => $app->school->departmentStats($anadoluTeacherActor, $deptBilisim), 403, null, 'Cross-school departmentStats 403');
            Assert::problem(static fn() => $app->school->listCategories($anadoluTeacherActor, $mtalId), 403, null, 'Cross-school listCategories 403');
            Assert::problem(static fn() => $app->school->listClasses($anadoluTeacherActor, $deptBilisim), 403, null, 'Cross-school listClasses 403');
            Assert::problem(static fn() => $app->school->listClassesBySchool($anadoluTeacherActor, $mtalId), 403, null, 'Cross-school listClassesBySchool 403');
            Assert::problem(static fn() => $app->school->getClass($anadoluTeacherActor, $clsAtp), 403, null, 'Cross-school getClass 403');
            Assert::problem(static fn() => $app->school->classStats($anadoluTeacherActor, $clsAtp), 403, null, 'Cross-school classStats 403');
            Assert::problem(static fn() => $app->school->listTerms($anadoluTeacherActor, $mtalId), 403, null, 'Cross-school listTerms 403');
            Assert::problem(static fn() => $app->school->listGuardiansByDepartment($anadoluTeacherActor, $deptBilisim), 403, null, 'Cross-school listGuardiansByDepartment 403');
            Assert::problem(static fn() => $app->school->classRoster($anadoluTeacherActor, $clsAtp), 403, null, 'Cross-school classRoster 403');
            Assert::problem(static fn() => $app->school->listTeachers($anadoluTeacherActor, $mtalId), 403, null, 'Cross-school listTeachers 403');
            Assert::problem(static fn() => $app->school->listWorkplaces($anadoluTeacherActor, $mtalId), 403, null, 'Cross-school listWorkplaces 403');
            Assert::problem(static fn() => $app->school->studentDetail($anadoluTeacherActor, $stMtal['student_id']), 403, null, 'Cross-school studentDetail 403');

            // lookupGuardianByPhone restricted to admin ONLY (403 for teacher)
            Assert::problem(
                static fn() => $app->school->lookupGuardianByPhone($mtalTeacherActor, '5301112233'),
                403,
                null,
                'Teacher blocked from lookupGuardianByPhone'
            );

            // Same-school student_no duplicate IS rejected
            Assert::problem(
                static fn() => $app->school->createStudentWithGuardian($admin, [
                    'class_id' => $clsAmp,
                    'full_name' => 'Kopya No',
                    'student_no' => '201',
                    'email' => 'kopya@mtal.example.test',
                    'guardian_phone' => '5399998877',
                    'guardian_full_name' => 'Veli Kopya',
                ]),
                409,
                null,
                'Duplicate student_no in same school rejected'
            );
            Assert::true($stAnadolu['student_id'] > 0, 'Same student_no succeeded in different school');
        } finally {
            $env->cleanup();
        }
    });

    // 3. Single-step createStudentWithGuardian + 1 Phone = 1 Guardian + lookupGuardianByPhone
    $suite->add('Single-step createStudentWithGuardian: phone normalization, email=null, sibling reuse & lookup', static function (): void {
        $env = new TestEnv();
        try {
            $app = $env->app;
            $admin = $env->admin;

            $schoolId = $app->school->createSchool($admin, ['name' => 'Test MTAL']);
            $deptId = $app->school->createDepartment($admin, $schoolId, ['name' => 'Bilişim']);
            $catAtp = $app->school->createCategory($admin, $schoolId, ['name' => 'ATP']);
            $catAmp = $app->school->createCategory($admin, $schoolId, ['name' => 'AMP']);
            $cls1 = $app->school->createClass($admin, $deptId, ['category_id' => $catAtp, 'name' => '12/A']);
            $cls2 = $app->school->createClass($admin, $deptId, ['category_id' => $catAmp, 'name' => '12/B']);

            // Reject invalid guardian phone formats
            foreach (['02121234567', '12345', '50612345', '050612345678', 'abc5061234567', ''] as $badPhone) {
                Assert::problem(
                    static fn() => $app->school->createStudentWithGuardian($admin, [
                        'class_id' => $cls1,
                        'full_name' => 'Geçersiz Tel',
                        'student_no' => '999',
                        'email' => 'bad@example.test',
                        'guardian_phone' => $badPhone,
                        'guardian_full_name' => 'Test Veli',
                    ]),
                    422,
                    null,
                    "Invalid guardian phone '{$badPhone}' rejected"
                );
            }

            // First child: creates guardian with normalized 5061234567, email === null, auto non-zero-leading 8-char passwords
            $child1 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $cls1,
                'full_name' => 'Efe Yılmaz',
                'student_no' => '101',
                'email' => 'efe@example.test',
                'guardian_phone' => '0506 123 45 67',
                'guardian_full_name' => 'Ahmet Yılmaz',
            ]);

            Assert::true($child1['guardian_created'], 'First child creates guardian');
            Assert::same('5061234567', $child1['guardian_phone'], 'Guardian phone normalized to 5XXXXXXXXX');
            Assert::same(8, strlen($child1['student_password']), 'Auto student password is 8 chars');
            Assert::false(str_starts_with($child1['student_password'], '0'), 'Student password does not start with 0');
            Assert::same(8, strlen((string) $child1['guardian_password']), 'Auto guardian password is 8 chars');
            Assert::false(str_starts_with((string) $child1['guardian_password'], '0'), 'Guardian password does not start with 0');

            // Verify guardian user row has email === null and phone_login === '5061234567'
            $guardianRow = $app->schoolRepository->guardianById($child1['guardian_id']);
            Assert::true($guardianRow !== null, 'Guardian row exists');
            $guardianUser = $app->userRepository->byId((int) $guardianRow['user_id']);
            Assert::same(null, $guardianUser['email'], 'Guardian email must be NULL');
            Assert::same('5061234567', $guardianUser['phone_login'], 'Guardian phone_login normalized');

            // Second sibling with +90 506 123 45 67 reuses the SAME guardian row
            $child2 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $cls2,
                'full_name' => 'Elif Yılmaz',
                'student_no' => '102',
                'email' => 'elif@example.test',
                'guardian_phone' => '+90 (506) 123-45-67',
            ]);

            Assert::false($child2['guardian_created'], 'Second sibling must NOT create a duplicate guardian');
            Assert::same(null, $child2['guardian_password'], 'Existing guardian password must be null');
            Assert::same($child1['guardian_id'], $child2['guardian_id'], 'Same guardian_id reused');
            Assert::same('Ahmet Yılmaz', $child2['guardian_name'], 'Existing guardian name preserved');
            Assert::same(1, count($app->schoolRepository->listGuardians()), 'Exactly 1 guardian row in DB');

            // Third sibling with raw 5061234567 also reuses same guardian
            $child3 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $cls1,
                'full_name' => 'Mert Yılmaz',
                'student_no' => '103',
                'email' => 'mert@example.test',
                'guardian_phone' => '5061234567',
            ]);
            Assert::false($child3['guardian_created'], 'Third sibling reuses guardian');
            Assert::same($child1['guardian_id'], $child3['guardian_id'], 'Same guardian_id for 3rd child');
            Assert::same(1, count($app->schoolRepository->listGuardians()), 'Still 1 guardian row');

            // lookupGuardianByPhone returns existing guardian + all children
            $lookup = $app->school->lookupGuardianByPhone($admin, '05061234567');
            Assert::true($lookup !== null, 'Lookup finds guardian');
            Assert::same('Ahmet Yılmaz', $lookup['full_name']);
            Assert::same('5061234567', $lookup['phone']);
            Assert::same(3, count($lookup['children']), 'Lookup lists all 3 siblings');
            $names = array_column($lookup['children'], 'full_name');
            Assert::true(in_array('Efe Yılmaz', $names, true), 'Contains Efe');
            Assert::true(in_array('Elif Yılmaz', $names, true), 'Contains Elif');
            Assert::true(in_array('Mert Yılmaz', $names, true), 'Contains Mert');

            // Non-existent phone returns null
            Assert::same(null, $app->school->lookupGuardianByPhone($admin, '5559998877'), 'Unknown phone returns null');

            // Updating guardian name with same phone via updateStudent updates guardians.full_name and writes guardian_updated audit log
            $upd = $app->school->updateStudent($admin, $child1['student_id'], [
                'guardian_phone' => '0506 123 45 67',
                'guardian_full_name' => 'Ahmet Kemal Yılmaz',
            ]);
            Assert::false($upd['guardian_created'], 'Same phone does not create new guardian');
            Assert::same('Ahmet Kemal Yılmaz', $upd['guardian_name'], 'Updated guardian name returned');
            $refreshedGuardian = $app->schoolRepository->guardianById($child1['guardian_id']);
            Assert::same('Ahmet Kemal Yılmaz', $refreshedGuardian['full_name'], 'DB guardian full_name updated');
            $siblingDetail = $app->school->studentDetail($admin, $child2['student_id']);
            Assert::same('Ahmet Kemal Yılmaz', $siblingDetail['guardian']['full_name'], 'Updated guardian name reflected on sibling');

            $auditActions = array_column($app->admin->auditLog($admin), 'action');
            Assert::true(in_array('guardian_updated', $auditActions, true), 'guardian_updated recorded in audit_logs');
        } finally {
            $env->cleanup();
        }
    });

    // 4. Hierarchical Roll-Up KPI Stats + Mid-Term Transfer + History Preservation
    $suite->add('Hierarchical roll-up KPI stats (before/after assignment & transfer) + History preservation', static function (): void {
        $env = new TestEnv();
        try {
            $app = $env->app;
            $admin = $env->admin;

            $schoolId = $app->school->createSchool($admin, ['name' => 'SBİST MTAL']);
            $deptBilisim = $app->school->createDepartment($admin, $schoolId, ['name' => 'Bilişim Teknolojileri']);
            $deptElektrik = $app->school->createDepartment($admin, $schoolId, ['name' => 'Elektrik-Elektronik']);
            $catAtp = $app->school->createCategory($admin, $schoolId, ['name' => 'ATP']);
            $catAmp = $app->school->createCategory($admin, $schoolId, ['name' => 'AMP']);

            $cls12A = $app->school->createClass($admin, $deptBilisim, ['category_id' => $catAtp, 'name' => '12/A ATP']);
            $cls12B = $app->school->createClass($admin, $deptBilisim, ['category_id' => $catAmp, 'name' => '12/B AMP']);
            $clsEl = $app->school->createClass($admin, $deptElektrik, ['category_id' => $catAmp, 'name' => '12/A AMP']);

            $termId = $app->school->createTerm($admin, $schoolId, [
                'name' => '2026-2027',
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
                'is_current' => true,
            ]);
            $teacher1 = $app->school->createTeacher($admin, $schoolId, [
                'department_id' => $deptBilisim,
                'full_name' => 'Oğuzhan Yıldız',
                'email' => 'oguzhan@example.test',
            ]);
            $wp1 = $app->school->createWorkplace($admin, $schoolId, [
                'department_id' => $deptBilisim,
                'name' => 'Salih Bilişim',
                'quota' => 5,
            ]);
            $wp2 = $app->school->createWorkplace($admin, $schoolId, [
                'department_id' => $deptBilisim,
                'name' => 'Kuzey Yazılım',
                'quota' => 5,
            ]);

            $s1 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $cls12A,
                'full_name' => 'Öğrenci Bir',
                'student_no' => '101',
                'email' => 's1@example.test',
                'guardian_phone' => '5061001001',
                'guardian_full_name' => 'Veli Bir',
            ]);
            $s2 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $cls12B,
                'full_name' => 'Öğrenci İki',
                'student_no' => '102',
                'email' => 's2@example.test',
                'guardian_phone' => '5061001002',
                'guardian_full_name' => 'Veli İki',
            ]);
            $s3 = $app->school->createStudentWithGuardian($admin, [
                'class_id' => $clsEl,
                'full_name' => 'Öğrenci Üç',
                'student_no' => '103',
                'email' => 's3@example.test',
                'guardian_phone' => '5061001003',
                'guardian_full_name' => 'Veli Üç',
            ]);

            // BEFORE ASSIGNMENT: total=3, placed=0, unplaced=3
            $g0 = $app->school->globalStats($admin);
            Assert::same(3, $g0['total_students'], 'Global total before assign');
            Assert::same(0, $g0['placed_students'], 'Global placed before assign');
            Assert::same(3, $g0['unplaced_students'], 'Global unplaced before assign');

            $sc0 = $app->school->schoolStats($admin, $schoolId);
            Assert::same(3, $sc0['total_students']);
            Assert::same(0, $sc0['placed_students']);
            Assert::same(3, $sc0['unplaced_students']);

            $dp0 = $app->school->departmentStats($admin, $deptBilisim);
            Assert::same(2, $dp0['total_students']);
            Assert::same(0, $dp0['placed_students']);
            Assert::same(2, $dp0['unplaced_students']);

            $cl0 = $app->school->classStats($admin, $cls12A);
            Assert::same(1, $cl0['total_students']);
            Assert::same(0, $cl0['placed_students']);
            Assert::same(1, $cl0['unplaced_students']);

            // ASSIGN s1 & s2
            $intern1 = $app->school->assignInternship($admin, [
                'student_id' => $s1['student_id'],
                'teacher_id' => $teacher1['teacher_id'],
                'workplace_id' => $wp1,
                'term_id' => $termId,
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
            ]);
            $app->school->assignInternship($admin, [
                'student_id' => $s2['student_id'],
                'teacher_id' => $teacher1['teacher_id'],
                'workplace_id' => $wp1,
                'term_id' => $termId,
                'start_date' => '2026-09-14',
                'end_date' => '2027-06-18',
            ]);

            // Duplicate active assignment in same term rejected (409)
            Assert::problem(
                static fn() => $app->school->assignInternship($admin, [
                    'student_id' => $s1['student_id'],
                    'teacher_id' => $teacher1['teacher_id'],
                    'workplace_id' => $wp2,
                    'term_id' => $termId,
                    'start_date' => '2026-10-01',
                    'end_date' => '2027-06-18',
                ]),
                409,
                'zaten aktif',
                'Second active internship in same term rejected'
            );

            // AFTER ASSIGNMENT: global placed=2, unplaced=1; Bilişim placed=2, unplaced=0; cls12A placed=1, unplaced=0
            $g1 = $app->school->globalStats($admin);
            Assert::same(3, $g1['total_students']);
            Assert::same(2, $g1['placed_students']);
            Assert::same(1, $g1['unplaced_students']);

            $sc1 = $app->school->schoolStats($admin, $schoolId);
            Assert::same(2, $sc1['placed_students']);
            Assert::same(1, $sc1['unplaced_students']);

            $dp1 = $app->school->departmentStats($admin, $deptBilisim);
            Assert::same(2, $dp1['total_students']);
            Assert::same(2, $dp1['placed_students']);
            Assert::same(0, $dp1['unplaced_students']);

            $cl1 = $app->school->classStats($admin, $cls12A);
            Assert::same(1, $cl1['total_students']);
            Assert::same(1, $cl1['placed_students']);
            Assert::same(0, $cl1['unplaced_students']);

            // MID-TERM TRANSFER s1: Salih Bilişim -> Kuzey Yazılım in same term
            $intern1New = $app->school->transferInternship($admin, $s1['student_id'], [
                'workplace_id' => $wp2,
                'teacher_id' => $teacher1['teacher_id'],
                'ended_at' => '2026-10-16',
                'end_reason' => 'Yazılım ekibine geçiş',
                'start_date' => '2026-10-19',
                'end_date' => '2027-06-18',
            ]);
            Assert::true($intern1New !== $intern1, 'Transfer creates new internship ID');

            // AFTER TRANSFER: KPI counts must NOT double-count s1! Still placed=2, unplaced=1
            $g2 = $app->school->globalStats($admin);
            Assert::same(3, $g2['total_students'], 'Global total after transfer');
            Assert::same(2, $g2['placed_students'], 'Global placed after transfer (no double count)');
            Assert::same(1, $g2['unplaced_students'], 'Global unplaced after transfer');

            $cl2 = $app->school->classStats($admin, $cls12A);
            Assert::same(1, $cl2['total_students']);
            Assert::same(1, $cl2['placed_students']);
            Assert::same(0, $cl2['unplaced_students']);

            // Verify studentDetail preserves full History (active + transferred)
            $detail = $app->school->studentDetail($admin, $s1['student_id']);
            Assert::same($intern1New, (int) $detail['active_internship']['id'], 'New internship is active');
            Assert::same('Kuzey Yazılım', $detail['active_internship']['workplace_name']);
            Assert::same(2, count($detail['history']), 'History has both records');

            $byId = [];
            foreach ($detail['history'] as $h) {
                $byId[(int) $h['id']] = $h;
            }
            Assert::same('transferred', $byId[$intern1]['status'], 'Old internship marked transferred');
            Assert::same('2026-10-16', $byId[$intern1]['ended_at'], 'Old internship ended_at recorded');
            Assert::same('Yazılım ekibine geçiş', $byId[$intern1]['end_reason'], 'Old internship end_reason recorded');
            Assert::same('Salih Bilişim', $byId[$intern1]['workplace_name']);

            Assert::same('active', $byId[$intern1New]['status'], 'New internship active');
            Assert::same('Kuzey Yazılım', $byId[$intern1New]['workplace_name']);
            Assert::same(null, $byId[$intern1New]['ended_at']);
            Assert::true($s3['student_id'] > 0, 'Unplaced student remains counted');
        } finally {
            $env->cleanup();
        }
    });

    return $suite->run();
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $res = runDomainAndSchoolSuite();
    exit($res['failed'] > 0 ? 1 : 0);
}
