<?php
declare(strict_types=1);

namespace STS\School;

use STS\Domain\{PasswordGenerator, Problem, Validate};
use STS\Identity\UserRepository;
use STS\Infrastructure\{Audit, Database, Notifications};
use STS\Shared\Clock;

final class SchoolService
{
    public function __construct(
        private SchoolRepository $repo,
        private UserRepository $users,
        private AccessPolicy $access,
        private Database $db,
        private Audit $audit,
        private Notifications $notifications,
        private Clock $clock,
    ) {}

    // ─── KPI Stats ────────────────────────────────────────────────────────────

    public function globalStats(array $actor): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        if ($actor['role'] === 'teacher') {
            $teacher = $this->repo->teacherByUserId((int) $actor['id']);
            if (!$teacher) {
                throw new Problem('Bu okulun kayıtlarına erişim yetkiniz yok.', 403);
            }
            $schoolId = (int) $teacher['school_id'];
            $school = $this->repo->schoolById($schoolId);
            if ($school === null || $school['archived_at'] !== null) {
                return [
                    'schools' => 0,
                    'departments' => 0,
                    'total_students' => 0,
                    'placed_students' => 0,
                    'unplaced_students' => 0,
                    'active_workplaces' => 0,
                ];
            }
            $stats = $this->repo->schoolStats($schoolId);
            return [
                'schools' => 1,
                'departments' => (int) $stats['departments'],
                'total_students' => (int) $stats['total_students'],
                'placed_students' => (int) $stats['placed_students'],
                'unplaced_students' => (int) $stats['unplaced_students'],
                'active_workplaces' => (int) $stats['active_workplaces'],
            ];
        }
        return $this->repo->globalStats();
    }

    public function schoolStats(array $actor, int $schoolId): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $this->requireTeacherSchool($actor, $schoolId);
        $this->requireSchool($schoolId);
        return $this->repo->schoolStats($schoolId);
    }

    public function departmentStats(array $actor, int $departmentId): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $dept = $this->requireDepartment($departmentId);
        $this->requireTeacherSchool($actor, (int) $dept['school_id']);
        return $this->repo->departmentStats($departmentId);
    }

    public function classStats(array $actor, int $classId): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $class = $this->requireClass($classId);
        $this->requireTeacherSchool($actor, (int) $class['school_id']);
        return $this->repo->classStats($classId);
    }

    // ─── Schools ──────────────────────────────────────────────────────────────

    public function listSchools(array $actor, bool $includeArchived = false): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        if ($actor['role'] === 'teacher') {
            $teacher = $this->repo->teacherByUserId((int) $actor['id']);
            if (!$teacher) {
                return [];
            }
            $school = $this->repo->schoolById((int) $teacher['school_id']);
            if ($school === null || (!$includeArchived && $school['archived_at'] !== null)) {
                return [];
            }
            $school['stats'] = $this->repo->schoolStats((int) $school['id']);
            return [$school];
        }
        return $this->repo->listSchools($includeArchived);
    }

    public function getSchool(array $actor, int $id): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $this->requireTeacherSchool($actor, $id);
        $school = $this->requireSchool($id);
        $school['stats'] = $this->repo->schoolStats($id);
        return $school;
    }

    public function createSchool(array $actor, array $data): int
    {
        $this->access->requireRole($actor, ['admin']);
        $clean = $this->validateSchoolData($data);
        return $this->unique('Bu okul adı zaten kayıtlı.', function () use ($actor, $clean): int {
            return $this->db->transaction(function () use ($actor, $clean): int {
                $id = $this->repo->insertSchool($clean, $this->clock->now());
                $this->audit->record((int) $actor['id'], 'school_created', 'school', $id, [], $clean);
                return $id;
            });
        });
    }

    public function updateSchool(array $actor, int $id, array $data): void
    {
        $this->access->requireRole($actor, ['admin']);
        $clean = $this->validateSchoolData($data);
        $this->unique('Bu okul adı zaten kayıtlı.', function () use ($actor, $id, $clean): void {
            $this->db->transaction(function () use ($actor, $id, $clean): void {
                $before = $this->requireSchool($id);
                $this->repo->updateSchool($id, $clean);
                $this->audit->record((int) $actor['id'], 'school_updated', 'school', $id, $before, $clean);
            });
        });
    }

    public function archiveSchool(array $actor, int $id, bool $archived): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $id, $archived): void {
            $before = $this->requireSchool($id);
            $at = $archived ? $this->clock->now() : null;
            $this->repo->archiveSchool($id, $at);
            $this->audit->record((int) $actor['id'], $archived ? 'school_archived' : 'school_restored', 'school', $id, $before, ['archived_at' => $at]);
        });
    }

    // ─── Departments ──────────────────────────────────────────────────────────

    public function listDepartments(array $actor, int $schoolId, bool $includeArchived = false): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $this->requireTeacherSchool($actor, $schoolId);
        $this->requireSchool($schoolId);
        return $this->repo->listDepartments($schoolId, $includeArchived);
    }

    public function getDepartment(array $actor, int $id): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $dept = $this->requireDepartment($id);
        $this->requireTeacherSchool($actor, (int) $dept['school_id']);
        $dept['stats'] = $this->repo->departmentStats($id);
        return $dept;
    }

    public function createDepartment(array $actor, int $schoolId, array $data): int
    {
        $this->access->requireRole($actor, ['admin']);
        $clean = [
            'name' => Validate::text($data['name'] ?? '', 'Alan / Bölüm adı', 150),
            'code' => Validate::text($data['code'] ?? '', 'Alan kodu', 40, false),
        ];
        return $this->unique('Bu okulda aynı adla alan/bölüm zaten kayıtlı.', function () use ($actor, $schoolId, $clean): int {
            return $this->db->transaction(function () use ($actor, $schoolId, $clean): int {
                $school = $this->requireSchool($schoolId);
                if ($school['archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş okula alan eklenemez.', 409);
                }
                $id = $this->repo->insertDepartment($schoolId, $clean, $this->clock->now());
                $this->audit->record((int) $actor['id'], 'department_created', 'department', $id, [], array_merge($clean, ['school_id' => $schoolId]));
                return $id;
            });
        });
    }

    public function updateDepartment(array $actor, int $id, array $data): void
    {
        $this->access->requireRole($actor, ['admin']);
        $clean = [
            'name' => Validate::text($data['name'] ?? '', 'Alan / Bölüm adı', 150),
            'code' => Validate::text($data['code'] ?? '', 'Alan kodu', 40, false),
        ];
        $this->unique('Bu okulda aynı adla alan/bölüm zaten kayıtlı.', function () use ($actor, $id, $clean): void {
            $this->db->transaction(function () use ($actor, $id, $clean): void {
                $before = $this->requireDepartment($id);
                $this->repo->updateDepartment($id, $clean);
                $this->audit->record((int) $actor['id'], 'department_updated', 'department', $id, $before, $clean);
            });
        });
    }

    public function archiveDepartment(array $actor, int $id, bool $archived): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $id, $archived): void {
            $before = $this->requireDepartment($id);
            $at = $archived ? $this->clock->now() : null;
            $this->repo->archiveDepartment($id, $at);
            $this->audit->record((int) $actor['id'], $archived ? 'department_archived' : 'department_restored', 'department', $id, $before, ['archived_at' => $at]);
        });
    }

    // ─── Class Categories ─────────────────────────────────────────────────────

    public function listCategories(array $actor, int $schoolId, bool $includeArchived = false): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $this->requireTeacherSchool($actor, $schoolId);
        $this->requireSchool($schoolId);
        return $this->repo->listCategories($schoolId, $includeArchived);
    }

    public function createCategory(array $actor, int $schoolId, array $data): int
    {
        $this->access->requireRole($actor, ['admin']);
        $name = Validate::text($data['name'] ?? '', 'Sınıf kategorisi', 80);
        return $this->unique('Bu okulda aynı sınıf kategorisi zaten kayıtlı.', function () use ($actor, $schoolId, $name): int {
            return $this->db->transaction(function () use ($actor, $schoolId, $name): int {
                $school = $this->requireSchool($schoolId);
                if ($school['archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş okula sınıf kategorisi eklenemez.', 409);
                }
                $id = $this->repo->insertCategory($schoolId, $name, $this->clock->now());
                $this->audit->record((int) $actor['id'], 'category_created', 'class_category', $id, [], ['school_id' => $schoolId, 'name' => $name]);
                return $id;
            });
        });
    }

    public function archiveCategory(array $actor, int $id, bool $archived): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $id, $archived): void {
            $before = $this->repo->categoryById($id) ?? throw new Problem('Sınıf kategorisi bulunamadı.', 404);
            $at = $archived ? $this->clock->now() : null;
            $this->repo->archiveCategory($id, $at);
            $this->audit->record((int) $actor['id'], $archived ? 'category_archived' : 'category_restored', 'class_category', $id, $before, ['archived_at' => $at]);
        });
    }

    // ─── School Classes ───────────────────────────────────────────────────────

    public function listClasses(array $actor, int $departmentId, bool $includeArchived = false): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $dept = $this->requireDepartment($departmentId);
        $this->requireTeacherSchool($actor, (int) $dept['school_id']);
        return $this->repo->listClasses($departmentId, $includeArchived);
    }

    public function listClassesBySchool(array $actor, int $schoolId, bool $includeArchived = false): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $this->requireTeacherSchool($actor, $schoolId);
        $this->requireSchool($schoolId);
        return $this->repo->listClassesBySchool($schoolId, $includeArchived);
    }

    public function getClass(array $actor, int $id): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $class = $this->requireClass($id);
        $this->requireTeacherSchool($actor, (int) $class['school_id']);
        $class['stats'] = $this->repo->classStats($id);
        return $class;
    }

    public function createClass(array $actor, int $departmentId, array $data): int
    {
        $this->access->requireRole($actor, ['admin']);
        $categoryId = Validate::id($data['category_id'] ?? null);
        $name = Validate::text($data['name'] ?? '', 'Sınıf adı', 80);

        return $this->unique('Bu alan ve kategoride aynı sınıf adı zaten kayıtlı.', function () use ($actor, $departmentId, $categoryId, $name): int {
            return $this->db->transaction(function () use ($actor, $departmentId, $categoryId, $name): int {
                $dept = $this->requireDepartment($departmentId);
                if ($dept['archived_at'] !== null || $dept['school_archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş alana sınıf eklenemez.', 409);
                }
                $cat = $this->repo->categoryById($categoryId) ?? throw new Problem('Sınıf kategorisi bulunamadı.', 404);
                if ((int) $cat['school_id'] !== (int) $dept['school_id']) {
                    throw new Problem('Seçilen sınıf kategorisi bu okula ait değil.', 422);
                }
                if ($cat['archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş sınıf kategorisi seçilemez.', 409);
                }
                $id = $this->repo->insertClass($departmentId, $categoryId, $name, $this->clock->now());
                $this->audit->record((int) $actor['id'], 'class_created', 'school_class', $id, [], [
                    'department_id' => $departmentId,
                    'category_id' => $categoryId,
                    'name' => $name,
                ]);
                return $id;
            });
        });
    }

    public function archiveClass(array $actor, int $id, bool $archived): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $id, $archived): void {
            $before = $this->requireClass($id);
            $at = $archived ? $this->clock->now() : null;
            $this->repo->archiveClass($id, $at);
            $this->audit->record((int) $actor['id'], $archived ? 'class_archived' : 'class_restored', 'school_class', $id, $before, ['archived_at' => $at]);
        });
    }

    // ─── Terms ────────────────────────────────────────────────────────────────

    public function listTerms(array $actor, int $schoolId, bool $includeArchived = false): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $this->requireTeacherSchool($actor, $schoolId);
        $this->requireSchool($schoolId);
        return $this->repo->listTerms($schoolId, $includeArchived);
    }

    public function createTerm(array $actor, int $schoolId, array $data): int
    {
        $this->access->requireRole($actor, ['admin']);
        $name = Validate::text($data['name'] ?? '', 'Dönem adı', 120);
        $start = Validate::date($data['start_date'] ?? '');
        $end = Validate::date($data['end_date'] ?? '');
        if ($start > $end) {
            throw new Problem('Dönem başlangıç tarihi bitiş tarihinden sonra olamaz.');
        }
        $isCurrent = !empty($data['is_current']);

        return $this->unique('Bu okulda aynı adla dönem zaten kayıtlı.', function () use ($actor, $schoolId, $name, $start, $end, $isCurrent): int {
            return $this->db->transaction(function () use ($actor, $schoolId, $name, $start, $end, $isCurrent): int {
                $school = $this->requireSchool($schoolId);
                if ($school['archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş okula dönem eklenemez.', 409);
                }
                if ($isCurrent) {
                    $this->repo->clearCurrentTerm($schoolId);
                }
                $id = $this->repo->insertTerm($schoolId, [
                    'name' => $name,
                    'start_date' => $start,
                    'end_date' => $end,
                    'is_current' => $isCurrent,
                ]);
                $this->audit->record((int) $actor['id'], 'term_created', 'term', $id, [], [
                    'school_id' => $schoolId,
                    'name' => $name,
                    'start_date' => $start,
                    'end_date' => $end,
                    'is_current' => $isCurrent ? 1 : 0,
                ]);
                return $id;
            });
        });
    }

    public function archiveTerm(array $actor, int $id, bool $archived): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $id, $archived): void {
            $before = $this->repo->termById($id) ?? throw new Problem('Dönem bulunamadı.', 404);
            $at = $archived ? $this->clock->now() : null;
            $this->repo->archiveTerm($id, $at);
            $this->audit->record((int) $actor['id'], $archived ? 'term_archived' : 'term_restored', 'term', $id, $before, ['archived_at' => $at]);
        });
    }

    // ─── Guardian Lookup ──────────────────────────────────────────────────────

    public function lookupGuardianByPhone(array $actor, string $rawPhone): ?array
    {
        $this->access->requireRole($actor, ['admin']);
        $phone10 = Validate::phone10($rawPhone, 'Veli telefonu', true);
        $this->ensureGuardianPhoneIsNotStudentPhone($phone10);
        return $this->repo->findGuardianByPhone($phone10);
    }

    private function ensureGuardianPhoneIsNotStudentPhone(string $phone): void
    {
        if ($this->repo->findStudentByPhone($phone) !== null) {
            throw new Problem('Veli telefonu kayıtlı bir öğrenci telefonu ile aynı olamaz.');
        }
    }

    /**
     * Admin-only live uniqueness pre-check without exposing unrelated users' PII.
     */
    public function checkUnique(array $actor, string $type, string $value, array $params = []): array
    {
        $this->access->requireRole($actor, ['admin']);
        $excludeUserId = isset($params['exclude_user_id']) && $params['exclude_user_id'] !== ''
            ? Validate::id($params['exclude_user_id'])
            : null;
        $excludeStudentId = isset($params['exclude_student_id']) && $params['exclude_student_id'] !== ''
            ? Validate::id($params['exclude_student_id'])
            : null;

        if ($type === 'email') {
            $clean = Validate::email($value, true);
            $found = $this->users->findByEmail((string) $clean, $excludeUserId);
            return [
                'valid' => true,
                'exists' => $found !== null,
                'conflict_kind' => $found !== null ? 'email' : null,
                'message' => $found !== null ? 'Bu e-posta adresi sistemde zaten kayıtlı.' : '',
            ];
        }

        if ($type === 'username') {
            $clean = Validate::username($value);
            $found = $this->users->findByUsername($clean, $excludeUserId);
            return [
                'valid' => true,
                'exists' => $found !== null,
                'conflict_kind' => $found !== null ? 'username' : null,
                'message' => $found !== null ? 'Bu kullanıcı adı sistemde zaten kayıtlı.' : '',
            ];
        }

        if ($type === 'student_no') {
            $schoolId = Validate::id($params['school_id'] ?? null);
            $cleanNo = Validate::text($value, 'Öğrenci numarası', 50);
            $found = $this->repo->findStudentByNoInSchool($schoolId, $cleanNo, $excludeStudentId);
            return [
                'valid' => true,
                'exists' => $found !== null,
                'conflict_kind' => $found !== null ? 'student_no' : null,
                'message' => $found !== null ? 'Bu öğrenci numarası bu okulda zaten kayıtlı.' : '',
            ];
        }

        if ($type === 'phone') {
            $phone10 = Validate::phone10($value, 'Telefon', true);
            $role = trim((string) ($params['role'] ?? 'student'));
            if ($role === 'student') {
                if ($this->repo->findGuardianByPhone($phone10) !== null) {
                    return [
                        'valid' => true,
                        'exists' => true,
                        'conflict_kind' => 'guardian_phone',
                        'message' => 'Öğrenci cep telefonu kayıtlı bir veli telefonu ile aynı olamaz.',
                    ];
                }
                if ($this->repo->findTeacherByPhone($phone10) !== null) {
                    return [
                        'valid' => true,
                        'exists' => true,
                        'conflict_kind' => 'teacher_phone',
                        'message' => 'Öğrenci cep telefonu kayıtlı bir öğretmen telefonu ile aynı olamaz.',
                    ];
                }
                if ($this->repo->findStudentByPhone($phone10, $excludeStudentId) !== null) {
                    return [
                        'valid' => true,
                        'exists' => true,
                        'conflict_kind' => 'student_phone',
                        'message' => 'Bu cep telefonu başka bir öğrenci kaydında zaten kullanılıyor.',
                    ];
                }
                return ['valid' => true, 'exists' => false, 'conflict_kind' => null, 'message' => ''];
            }
            if ($role === 'teacher') {
                if ($this->repo->findTeacherByPhone($phone10) !== null) {
                    return [
                        'valid' => true,
                        'exists' => true,
                        'conflict_kind' => 'teacher_phone',
                        'message' => 'Bu cep telefonu başka bir öğretmen kaydında zaten kullanılıyor.',
                    ];
                }
                if ($this->repo->findStudentByPhone($phone10) !== null) {
                    return [
                        'valid' => true,
                        'exists' => true,
                        'conflict_kind' => 'student_phone',
                        'message' => 'Öğretmen cep telefonu kayıtlı bir öğrenci telefonu ile aynı olamaz.',
                    ];
                }
                return ['valid' => true, 'exists' => false, 'conflict_kind' => null, 'message' => ''];
            }
            if ($role === 'guardian') {
                $this->ensureGuardianPhoneIsNotStudentPhone($phone10);
                $found = $this->repo->findGuardianByPhone($phone10) !== null;
                return [
                    'valid' => true,
                    'exists' => $found,
                    'conflict_kind' => $found ? 'guardian_existing' : null,
                    'message' => $found ? 'Bu telefona kayıtlı veli hesabı mevcuttur; öğrenci mevcut hesaba bağlanır.' : '',
                ];
            }
            return ['valid' => true, 'exists' => false, 'conflict_kind' => null, 'message' => ''];
        }

        throw new Problem('Geçersiz doğrulama türü.');
    }

    public function listGuardiansByDepartment(array $actor, int $departmentId): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $dept = $this->requireDepartment($departmentId);
        $this->requireTeacherSchool($actor, (int) $dept['school_id']);
        return $this->repo->listGuardiansByDepartment($departmentId);
    }

    // ─── Students & Smart Guardian Auto-Link / Create ─────────────────────────

    public function classRoster(array $actor, int $classId): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $class = $this->requireClass($classId);
        $this->requireTeacherSchool($actor, (int) $class['school_id']);
        return $this->repo->classRoster($classId);
    }

    public function studentDetail(array $actor, int $studentId): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher', 'student', 'guardian']);
        $detail = $this->repo->studentDetail($studentId) ?? throw new Problem('Öğrenci bulunamadı.', 404);

        if ($actor['role'] === 'student' && (int) $detail['student']['user_id'] !== (int) $actor['id']) {
            throw new Problem('Bu öğrenci profiline erişim yetkiniz yok.', 403);
        }
        if ($actor['role'] === 'guardian' && (int) $detail['guardian']['user_id'] !== (int) $actor['id']) {
            throw new Problem('Bu öğrenci profiline erişim yetkiniz yok.', 403);
        }
        if ($actor['role'] === 'teacher') {
            $this->requireTeacherSchool($actor, (int) $detail['student']['school_id']);
        }
        return $detail;
    }

    /**
     * UC-08 + UC-09A + UC-07A:
     * Creates a student and either links to an existing unique-phone guardian OR auto-creates a new guardian.
     * Returns one-time plaintext credentials for flash display; NEVER logs passwords to audit!
     */
    public function createStudentWithGuardian(array $actor, array $data): array
    {
        $this->access->requireRole($actor, ['admin']);

        $classId = Validate::id($data['class_id'] ?? null);
        $fullName = Validate::text($data['full_name'] ?? '', 'Öğrenci ad soyad', 200);
        $studentNo = Validate::text($data['student_no'] ?? '', 'Öğrenci numarası', 50);
        $email = Validate::email($data['email'] ?? '', true);
        $studentPhone = Validate::phone10($data['phone'] ?? '', 'Öğrenci telefonu', false);
        $guardianPhone = Validate::phone10($data['guardian_phone'] ?? '', 'Veli telefonu', true);

        $rawStudentPass = trim((string) ($data['password'] ?? ''));
        $studentPassword = $rawStudentPass === ''
            ? PasswordGenerator::generate()
            : Validate::password($rawStudentPass);

        $rawUsername = trim((string) ($data['username'] ?? ''));

        return $this->unique('Kullanıcı adı, e-posta veya bu okuldaki öğrenci numarası zaten kayıtlı.', function () use (
            $actor,
            $classId,
            $fullName,
            $studentNo,
            $email,
            $studentPhone,
            $guardianPhone,
            $studentPassword,
            $rawUsername,
            $data,
        ): array {
            return $this->db->transaction(function () use (
                $actor,
                $classId,
                $fullName,
                $studentNo,
                $email,
                $studentPhone,
                $guardianPhone,
                $studentPassword,
                $rawUsername,
                $data,
            ): array {
                $class = $this->requireClass($classId);
                if ($class['archived_at'] !== null
                    || $class['department_archived_at'] !== null
                    || $class['school_archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş sınıf veya okula öğrenci eklenemez.', 409);
                }

                $schoolId = (int) $class['school_id'];
                $departmentId = (int) $class['department_id'];
                $now = $this->clock->now();

                if ($studentPhone !== '') {
                    if ($studentPhone === $guardianPhone) {
                        throw new Problem('Öğrenci cep telefonu veli telefonu ile aynı olamaz.', 422);
                    }
                    if ($this->repo->findGuardianByPhone($studentPhone) !== null) {
                        throw new Problem('Öğrenci cep telefonu kayıtlı bir veli telefonu ile aynı olamaz.', 422);
                    }
                    if ($this->repo->findTeacherByPhone($studentPhone) !== null) {
                        throw new Problem('Öğrenci cep telefonu kayıtlı bir öğretmen telefonu ile aynı olamaz.', 422);
                    }
                    if ($this->repo->findStudentByPhone($studentPhone) !== null) {
                        throw new Problem('Bu cep telefonu başka bir öğrenci kaydında zaten kullanılıyor.', 422);
                    }
                }

                $username = $rawUsername !== ''
                    ? Validate::username($rawUsername)
                    : $this->uniqueUsername('ogr.' . $schoolId . '.' . $this->slugify($studentNo));

                $this->ensureGuardianPhoneIsNotStudentPhone($guardianPhone);

                // 1 Phone = 1 Guardian check
                $existingGuardian = $this->repo->findGuardianByPhone($guardianPhone);
                $guardianCreated = false;
                $guardianPassword = null;

                if ($existingGuardian !== null) {
                    $guardianId = (int) $existingGuardian['id'];
                    $guardianName = (string) $existingGuardian['full_name'];
                } else {
                    $guardianName = Validate::text($data['guardian_full_name'] ?? '', 'Veli ad soyad', 200);
                    $rawGuardianPass = trim((string) ($data['guardian_password'] ?? ''));
                    $guardianPassword = $rawGuardianPass === ''
                        ? PasswordGenerator::generate()
                        : Validate::password($rawGuardianPass);

                    $guardianUsername = $this->uniqueUsername('veli.' . $guardianPhone);
                    $guardianUserId = $this->users->insert([
                        'role' => 'guardian',
                        'username' => $guardianUsername,
                        'email' => null,
                        'phone_login' => $guardianPhone,
                        'password' => $guardianPassword,
                    ], $now);

                    $guardianId = $this->repo->insertGuardian($guardianUserId, $guardianName, $guardianPhone);
                    $guardianCreated = true;

                    $this->audit->record((int) $actor['id'], 'guardian_created', 'guardian', $guardianId, [], [
                        'user_id' => $guardianUserId,
                        'full_name' => $guardianName,
                        'phone' => $guardianPhone,
                        'username' => $guardianUsername,
                    ]);
                }

                $studentUserId = $this->users->insert([
                    'role' => 'student',
                    'username' => $username,
                    'email' => $email,
                    'phone_login' => null,
                    'password' => $studentPassword,
                ], $now);

                $studentId = $this->repo->insertStudent([
                    'user_id' => $studentUserId,
                    'school_id' => $schoolId,
                    'department_id' => $departmentId,
                    'class_id' => $classId,
                    'guardian_id' => $guardianId,
                    'full_name' => $fullName,
                    'student_no' => $studentNo,
                    'phone' => $studentPhone,
                ]);

                $this->audit->record((int) $actor['id'], 'student_created', 'student', $studentId, [], [
                    'user_id' => $studentUserId,
                    'school_id' => $schoolId,
                    'department_id' => $departmentId,
                    'class_id' => $classId,
                    'guardian_id' => $guardianId,
                    'full_name' => $fullName,
                    'student_no' => $studentNo,
                    'username' => $username,
                    'email' => $email,
                    'guardian_created' => $guardianCreated ? 1 : 0,
                ]);

                return [
                    'student_id' => $studentId,
                    'student_user_id' => $studentUserId,
                    'student_username' => $username,
                    'student_password' => $studentPassword,
                    'guardian_id' => $guardianId,
                    'guardian_created' => $guardianCreated,
                    'guardian_name' => $guardianName,
                    'guardian_phone' => $guardianPhone,
                    'guardian_password' => $guardianPassword,
                ];
            });
        });
    }

    public function updateStudent(array $actor, int $studentId, array $data): array
    {
        $this->access->requireRole($actor, ['admin']);

        return $this->unique('E-posta, kullanıcı adı veya öğrenci numarası zaten kayıtlı.', function () use ($actor, $studentId, $data): array {
            return $this->db->transaction(function () use ($actor, $studentId, $data): array {
                $existing = $this->repo->studentById($studentId) ?? throw new Problem('Öğrenci bulunamadı.', 404);
                $now = $this->clock->now();

                $classId = array_key_exists('class_id', $data) && $data['class_id'] !== ''
                    ? Validate::id($data['class_id'])
                    : (int) $existing['class_id'];
                $class = $this->requireClass($classId);
                if ($class['archived_at'] !== null
                    || $class['department_archived_at'] !== null
                    || $class['school_archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş sınıfa geçiş yapılamaz.', 409);
                }

                $fullName = array_key_exists('full_name', $data)
                    ? Validate::text($data['full_name'], 'Öğrenci ad soyad', 200)
                    : (string) $existing['full_name'];
                $studentNo = array_key_exists('student_no', $data)
                    ? Validate::text($data['student_no'], 'Öğrenci numarası', 50)
                    : (string) $existing['student_no'];
                $email = array_key_exists('email', $data)
                    ? Validate::email($data['email'], true)
                    : (string) $existing['email'];
                $username = array_key_exists('username', $data) && trim((string) $data['username']) !== ''
                    ? Validate::username($data['username'])
                    : (string) $existing['username'];
                $studentPhone = array_key_exists('phone', $data)
                    ? Validate::phone10($data['phone'], 'Öğrenci telefonu', false)
                    : (string) $existing['phone'];

                $guardianId = (int) $existing['guardian_id'];
                $guardianName = (string) $existing['guardian_name'];
                $guardianPhone = (string) $existing['guardian_phone'];
                $guardianCreated = false;
                $guardianPassword = null;

                $sameGuardian = true;
                if (array_key_exists('guardian_phone', $data) && trim((string) $data['guardian_phone']) !== '') {
                    $targetPhone = Validate::phone10($data['guardian_phone'], 'Veli telefonu', true);
                    if ($targetPhone !== $guardianPhone) {
                        $this->ensureGuardianPhoneIsNotStudentPhone($targetPhone);
                        $sameGuardian = false;
                        $found = $this->repo->findGuardianByPhone($targetPhone);
                        if ($found !== null) {
                            $guardianId = (int) $found['id'];
                            $guardianName = (string) $found['full_name'];
                            $guardianPhone = (string) $found['phone'];
                        } else {
                            $guardianName = Validate::text($data['guardian_full_name'] ?? '', 'Veli ad soyad', 200);
                            $rawGuardianPass = trim((string) ($data['guardian_password'] ?? ''));
                            $guardianPassword = $rawGuardianPass === ''
                                ? PasswordGenerator::generate()
                                : Validate::password($rawGuardianPass);
                            $guardianUsername = $this->uniqueUsername('veli.' . $targetPhone);
                            $guardianUserId = $this->users->insert([
                                'role' => 'guardian',
                                'username' => $guardianUsername,
                                'email' => null,
                                'phone_login' => $targetPhone,
                                'password' => $guardianPassword,
                            ], $now);
                            $guardianId = $this->repo->insertGuardian($guardianUserId, $guardianName, $targetPhone);
                            $guardianPhone = $targetPhone;
                            $guardianCreated = true;

                            $this->audit->record((int) $actor['id'], 'guardian_created', 'guardian', $guardianId, [], [
                                'user_id' => $guardianUserId,
                                'full_name' => $guardianName,
                                'phone' => $targetPhone,
                                'username' => $guardianUsername,
                            ]);
                        }
                    }
                }

                if ($sameGuardian && array_key_exists('guardian_full_name', $data) && trim((string) $data['guardian_full_name']) !== '') {
                    $newGuardianName = Validate::text($data['guardian_full_name'], 'Veli ad soyad', 200);
                    if ($newGuardianName !== $guardianName) {
                        $beforeGuardianName = $guardianName;
                        $this->repo->updateGuardianName($guardianId, $newGuardianName);
                        $guardianName = $newGuardianName;
                        $this->audit->record((int) $actor['id'], 'guardian_updated', 'guardian', $guardianId, [
                            'full_name' => $beforeGuardianName,
                            'phone' => $guardianPhone,
                        ], [
                            'full_name' => $newGuardianName,
                            'phone' => $guardianPhone,
                        ]);
                    }
                }

                $this->users->update((int) $existing['user_id'], [
                    'username' => $username,
                    'email' => $email,
                    'phone_login' => null,
                ], $now);

                if ($studentPhone !== '') {
                    if ($studentPhone === $guardianPhone) {
                        throw new Problem('Öğrenci cep telefonu veli telefonu ile aynı olamaz.', 422);
                    }
                    if ($this->repo->findGuardianByPhone($studentPhone) !== null) {
                        throw new Problem('Öğrenci cep telefonu kayıtlı bir veli telefonu ile aynı olamaz.', 422);
                    }
                    if ($this->repo->findTeacherByPhone($studentPhone) !== null) {
                        throw new Problem('Öğrenci cep telefonu kayıtlı bir öğretmen telefonu ile aynı olamaz.', 422);
                    }
                    if ($this->repo->findStudentByPhone($studentPhone, $studentId) !== null) {
                        throw new Problem('Bu cep telefonu başka bir öğrenci kaydında zaten kullanılıyor.', 422);
                    }
                }

                $updated = [
                    'school_id' => (int) $class['school_id'],
                    'department_id' => (int) $class['department_id'],
                    'class_id' => $classId,
                    'guardian_id' => $guardianId,
                    'full_name' => $fullName,
                    'student_no' => $studentNo,
                    'phone' => $studentPhone,
                ];
                $this->repo->updateStudent($studentId, $updated);

                $this->audit->record((int) $actor['id'], 'student_updated', 'student', $studentId, $existing, array_merge($updated, [
                    'username' => $username,
                    'email' => $email,
                ]));

                return [
                    'student_id' => $studentId,
                    'guardian_id' => $guardianId,
                    'guardian_created' => $guardianCreated,
                    'guardian_name' => $guardianName,
                    'guardian_phone' => $guardianPhone,
                    'guardian_password' => $guardianPassword,
                ];
            });
        });
    }

    // ─── Teachers ─────────────────────────────────────────────────────────────

    public function listTeachers(array $actor, int $schoolId, ?int $departmentId = null): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $this->requireTeacherSchool($actor, $schoolId);
        $this->requireSchool($schoolId);
        return $this->repo->listTeachers($schoolId, $departmentId);
    }

    public function teacherEnrollmentRecipient(array $actor, int $departmentId, int $teacherId): string
    {
        $this->access->requireRole($actor, ['admin']);
        $department = $this->requireDepartment($departmentId);
        $teacher = $this->repo->teacherById($teacherId);
        if ($teacher === null || $teacher['user_role'] !== 'teacher'
            || (int) $teacher['school_id'] !== (int) $department['school_id']
            || ($teacher['department_id'] !== null && (int) $teacher['department_id'] !== $departmentId)) {
            throw new Problem('Bu alanda koordinatör öğretmen bulunamadı.', 404);
        }
        if (empty($teacher['active']) || $teacher['archived_at'] !== null
            || $department['archived_at'] !== null || $department['school_archived_at'] !== null) {
            throw new Problem('Pasif veya arşivlenmiş kayıtlar için e-posta gönderilemez.', 409);
        }
        return (string) $teacher['email'];
    }

    public function createTeacher(array $actor, int $schoolId, array $data): array
    {
        $this->access->requireRole($actor, ['admin']);
        $fullName = Validate::text($data['full_name'] ?? '', 'Öğretmen ad soyad', 200);
        $email = Validate::email($data['email'] ?? '', true);
        $phone = Validate::phone10($data['phone'] ?? '', 'Öğretmen telefonu', false);
        $departmentId = isset($data['department_id']) && $data['department_id'] !== '' ? Validate::id($data['department_id']) : null;
        $rawUsername = trim((string) ($data['username'] ?? ''));
        $rawPassword = trim((string) ($data['password'] ?? ''));
        $password = $rawPassword === '' ? PasswordGenerator::generate() : Validate::password($rawPassword);

        return $this->unique('Kullanıcı adı veya e-posta zaten kayıtlı.', function () use (
            $actor,
            $schoolId,
            $departmentId,
            $fullName,
            $email,
            $phone,
            $rawUsername,
            $password,
        ): array {
            return $this->db->transaction(function () use (
                $actor,
                $schoolId,
                $departmentId,
                $fullName,
                $email,
                $phone,
                $rawUsername,
                $password,
            ): array {
                $school = $this->requireSchool($schoolId);
                if ($school['archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş okula öğretmen eklenemez.', 409);
                }
                if ($departmentId !== null) {
                    $dept = $this->requireDepartment($departmentId);
                    if ((int) $dept['school_id'] !== $schoolId) {
                        throw new Problem('Seçilen alan bu okula ait değil.', 422);
                    }
                    if ($dept['archived_at'] !== null) {
                        throw new Problem('Arşivlenmiş alana öğretmen eklenemez.', 409);
                    }
                }

                $now = $this->clock->now();
                if ($phone !== '') {
                    if ($this->repo->findTeacherByPhone($phone) !== null) {
                        throw new Problem('Bu cep telefonu başka bir öğretmen kaydında zaten kullanılıyor.', 422);
                    }
                    if ($this->repo->findStudentByPhone($phone) !== null) {
                        throw new Problem('Öğretmen cep telefonu kayıtlı bir öğrenci telefonu ile aynı olamaz.', 422);
                    }
                }
                $username = $rawUsername !== ''
                    ? Validate::username($rawUsername)
                    : $this->uniqueUsername('ogrt.' . $this->slugify($fullName));

                $userId = $this->users->insert([
                    'role' => 'teacher',
                    'username' => $username,
                    'email' => $email,
                    'phone_login' => null,
                    'password' => $password,
                ], $now);

                $teacherId = $this->repo->insertTeacher($userId, $schoolId, $departmentId, $fullName, $phone);
                $this->audit->record((int) $actor['id'], 'teacher_created', 'teacher', $teacherId, [], [
                    'user_id' => $userId,
                    'school_id' => $schoolId,
                    'department_id' => $departmentId,
                    'full_name' => $fullName,
                    'username' => $username,
                    'email' => $email,
                ]);

                return [
                    'teacher_id' => $teacherId,
                    'user_id' => $userId,
                    'username' => $username,
                    'password' => $password,
                    'full_name' => $fullName,
                ];
            });
        });
    }

    // ─── Workplaces & Officials ───────────────────────────────────────────────

    public function listWorkplaces(array $actor, int $schoolId, ?int $departmentId = null, bool $includeArchived = false): array
    {
        $this->access->requireRole($actor, ['admin', 'teacher']);
        $this->requireTeacherSchool($actor, $schoolId);
        $this->requireSchool($schoolId);
        return $this->repo->listWorkplaces($schoolId, $departmentId, $includeArchived);
    }

    public function createWorkplace(array $actor, int $schoolId, array $data): int
    {
        $this->access->requireRole($actor, ['admin']);
        $clean = $this->validateWorkplaceData($data);
        return $this->db->transaction(function () use ($actor, $schoolId, $clean): int {
            $school = $this->requireSchool($schoolId);
            if ($school['archived_at'] !== null) {
                throw new Problem('Arşivlenmiş okula işletme eklenemez.', 409);
            }
            if ($clean['department_id'] !== null) {
                $dept = $this->requireDepartment($clean['department_id']);
                if ((int) $dept['school_id'] !== $schoolId) {
                    throw new Problem('Seçilen alan bu okula ait değil.', 422);
                }
            }
            $id = $this->repo->insertWorkplace($schoolId, $clean);
            $this->audit->record((int) $actor['id'], 'workplace_created', 'workplace', $id, [], array_merge($clean, ['school_id' => $schoolId]));
            return $id;
        });
    }

    public function updateWorkplace(array $actor, int $id, array $data): void
    {
        $this->access->requireRole($actor, ['admin']);
        $clean = $this->validateWorkplaceData($data);
        $this->db->transaction(function () use ($actor, $id, $clean): void {
            $before = $this->repo->workplaceById($id) ?? throw new Problem('İşletme bulunamadı.', 404);
            if ($clean['department_id'] !== null) {
                $dept = $this->requireDepartment($clean['department_id']);
                if ((int) $dept['school_id'] !== (int) $before['school_id']) {
                    throw new Problem('Seçilen alan bu okula ait değil.', 422);
                }
            }
            $this->repo->updateWorkplace($id, $clean);
            $this->audit->record((int) $actor['id'], 'workplace_updated', 'workplace', $id, $before, $clean);
        });
    }

    public function archiveWorkplace(array $actor, int $id, bool $archived): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $id, $archived): void {
            $before = $this->repo->workplaceById($id) ?? throw new Problem('İşletme bulunamadı.', 404);
            $at = $archived ? $this->clock->now() : null;
            $this->repo->archiveWorkplace($id, $at);
            $this->audit->record((int) $actor['id'], $archived ? 'workplace_archived' : 'workplace_restored', 'workplace', $id, $before, ['archived_at' => $at]);
        });
    }

    public function createOfficialAndLink(array $actor, int $workplaceId, array $data): array
    {
        $this->access->requireRole($actor, ['admin']);
        $fullName = Validate::text($data['full_name'] ?? '', 'İşletme yetkilisi ad soyad', 200);
        $email = Validate::email($data['email'] ?? '', true);
        $phone = Validate::phone10($data['phone'] ?? '', 'Yetkili telefonu', false);
        $rawUsername = trim((string) ($data['username'] ?? ''));
        $rawPassword = trim((string) ($data['password'] ?? ''));
        $password = $rawPassword === '' ? PasswordGenerator::generate() : Validate::password($rawPassword);

        return $this->unique('Kullanıcı adı veya e-posta zaten kayıtlı.', function () use (
            $actor,
            $workplaceId,
            $fullName,
            $email,
            $phone,
            $rawUsername,
            $password,
        ): array {
            return $this->db->transaction(function () use (
                $actor,
                $workplaceId,
                $fullName,
                $email,
                $phone,
                $rawUsername,
                $password,
            ): array {
                $workplace = $this->repo->workplaceById($workplaceId) ?? throw new Problem('İşletme bulunamadı.', 404);
                if ($workplace['archived_at'] !== null) {
                    throw new Problem('Arşivlenmiş işletmeye yetkili eklenemez.', 409);
                }

                $now = $this->clock->now();
                $username = $rawUsername !== ''
                    ? Validate::username($rawUsername)
                    : $this->uniqueUsername('yetkili.' . $this->slugify($fullName));

                $userId = $this->users->insert([
                    'role' => 'workplace',
                    'username' => $username,
                    'email' => $email,
                    'phone_login' => null,
                    'password' => $password,
                ], $now);

                $officialId = $this->repo->insertOfficial($userId, $fullName, $phone);
                $this->repo->linkOfficial($workplaceId, $userId);

                $this->audit->record((int) $actor['id'], 'official_created_and_linked', 'official', $officialId, [], [
                    'user_id' => $userId,
                    'workplace_id' => $workplaceId,
                    'full_name' => $fullName,
                    'username' => $username,
                    'email' => $email,
                ]);

                return [
                    'official_id' => $officialId,
                    'user_id' => $userId,
                    'username' => $username,
                    'password' => $password,
                    'full_name' => $fullName,
                ];
            });
        });
    }

    public function linkOfficial(array $actor, int $workplaceId, int $userId): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $workplaceId, $userId): void {
            $workplace = $this->repo->workplaceById($workplaceId) ?? throw new Problem('İşletme bulunamadı.', 404);
            if ($workplace['archived_at'] !== null) {
                throw new Problem('Arşivlenmiş işletmeye yetkili bağlanamaz.', 409);
            }
            $official = $this->repo->officialByUserId($userId) ?? throw new Problem('İşletme yetkilisi bulunamadı.', 404);
            if (empty($official['active']) || $official['archived_at'] !== null) {
                throw new Problem('Pasif veya arşivlenmiş yetkili bağlanamaz.', 409);
            }
            $this->repo->linkOfficial($workplaceId, $userId);
            $this->audit->record((int) $actor['id'], 'official_linked', 'workplace', $workplaceId, [], ['user_id' => $userId]);
        });
    }

    public function unlinkOfficial(array $actor, int $workplaceId, int $userId): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $workplaceId, $userId): void {
            $this->repo->workplaceById($workplaceId) ?? throw new Problem('İşletme bulunamadı.', 404);
            $this->repo->unlinkOfficial($workplaceId, $userId);
            $this->audit->record((int) $actor['id'], 'official_unlinked', 'workplace', $workplaceId, ['user_id' => $userId], []);
        });
    }

    // ─── Internships & Mid-Term Transfers ─────────────────────────────────────

    public function assignInternship(array $actor, array $data): int
    {
        $this->access->requireRole($actor, ['admin']);
        $studentId = Validate::id($data['student_id'] ?? null);
        $teacherId = Validate::id($data['teacher_id'] ?? null);
        $workplaceId = Validate::id($data['workplace_id'] ?? null);
        $termId = Validate::id($data['term_id'] ?? null);
        $startDate = Validate::date($data['start_date'] ?? '');
        $endDate = Validate::date($data['end_date'] ?? '');

        if ($startDate > $endDate) {
            throw new Problem('Staj başlangıç tarihi bitiş tarihinden sonra olamaz.');
        }

        return $this->unique('Öğrencinin bu dönemde zaten aktif bir staj kaydı var.', function () use (
            $actor,
            $studentId,
            $teacherId,
            $workplaceId,
            $termId,
            $startDate,
            $endDate,
        ): int {
            return $this->db->transaction(function () use (
                $actor,
                $studentId,
                $teacherId,
                $workplaceId,
                $termId,
                $startDate,
                $endDate,
            ): int {
                $student = $this->repo->studentById($studentId) ?? throw new Problem('Öğrenci bulunamadı.', 404);
                $teacher = $this->repo->teacherById($teacherId) ?? throw new Problem('Koordinatör öğretmen bulunamadı.', 404);
                $workplace = $this->repo->workplaceById($workplaceId) ?? throw new Problem('İşletme bulunamadı.', 404);
                $term = $this->repo->termById($termId) ?? throw new Problem('Dönem bulunamadı.', 404);

                $this->validatePlacementEntities($student, $teacher, $workplace, $term, $startDate, $endDate);

                $id = $this->repo->insertInternship([
                    'student_id' => $studentId,
                    'teacher_id' => $teacherId,
                    'workplace_id' => $workplaceId,
                    'term_id' => $termId,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ]);

                $this->audit->record((int) $actor['id'], 'internship_assigned', 'internship', $id, [], [
                    'student_id' => $studentId,
                    'teacher_id' => $teacherId,
                    'workplace_id' => $workplaceId,
                    'term_id' => $termId,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'status' => 'active',
                ]);

                $this->notifications->forInternship(
                    $id,
                    'placement',
                    $student['full_name'] . ' için ' . $workplace['name'] . ' işletmesine staj yerleştirme kaydı oluşturuldu.',
                    ['teacher', 'student', 'workplace', 'guardian']
                );

                return $id;
            });
        });
    }

    /**
     * Mid-term workplace transfer: closes current active internship as 'transferred'
     * (preserving History!) and opens a new active internship for the new workplace/teacher.
     */
    public function transferInternship(array $actor, int $studentId, array $data): int
    {
        $this->access->requireRole($actor, ['admin']);
        $newWorkplaceId = Validate::id($data['workplace_id'] ?? null);
        $endReason = Validate::text($data['end_reason'] ?? '', 'Değişiklik / Nakil nedeni', 500);
        $endedAt = isset($data['ended_at']) && trim((string) $data['ended_at']) !== ''
            ? Validate::date($data['ended_at'])
            : gmdate('Y-m-d', $this->clock->now());

        return $this->db->transaction(function () use ($actor, $studentId, $newWorkplaceId, $endReason, $endedAt, $data): int {
            $current = $this->repo->activeInternshipForStudent($studentId)
                ?? throw new Problem('Öğrencinin nakil yapılabilecek aktif bir staj kaydı bulunamadı.', 404);

            $teacherId = isset($data['teacher_id']) && $data['teacher_id'] !== ''
                ? Validate::id($data['teacher_id'])
                : (int) $current['teacher_id'];
            $termId = isset($data['term_id']) && $data['term_id'] !== ''
                ? Validate::id($data['term_id'])
                : (int) $current['term_id'];
            $newStartDate = isset($data['start_date']) && trim((string) $data['start_date']) !== ''
                ? Validate::date($data['start_date'])
                : $endedAt;
            $newEndDate = isset($data['end_date']) && trim((string) $data['end_date']) !== ''
                ? Validate::date($data['end_date'])
                : (string) $current['end_date'];

            if ($endedAt < (string) $current['start_date']) {
                throw new Problem('Önceki stajın kapanış tarihi başlangıç tarihinden önce olamaz.');
            }
            if ($newStartDate > $newEndDate) {
                throw new Problem('Yeni staj başlangıç tarihi bitiş tarihinden sonra olamaz.');
            }
            if ($newWorkplaceId === (int) $current['workplace_id'] && $teacherId === (int) $current['teacher_id']) {
                throw new Problem('Nakil için farklı bir işletme veya koordinatör öğretmen seçiniz.');
            }

            $student = $this->repo->studentById($studentId) ?? throw new Problem('Öğrenci bulunamadı.', 404);
            $teacher = $this->repo->teacherById($teacherId) ?? throw new Problem('Koordinatör öğretmen bulunamadı.', 404);
            $workplace = $this->repo->workplaceById($newWorkplaceId) ?? throw new Problem('İşletme bulunamadı.', 404);
            $term = $this->repo->termById($termId) ?? throw new Problem('Dönem bulunamadı.', 404);

            $this->validatePlacementEntities($student, $teacher, $workplace, $term, $newStartDate, $newEndDate);

            // 1) Close current active internship as 'transferred' (releases partial unique index)
            $this->repo->transferCloseInternship((int) $current['id'], $endedAt, $endReason);

            // 2) Create new active internship
            $newId = $this->repo->insertInternship([
                'student_id' => $studentId,
                'teacher_id' => $teacherId,
                'workplace_id' => $newWorkplaceId,
                'term_id' => $termId,
                'start_date' => $newStartDate,
                'end_date' => $newEndDate,
            ]);

            $this->audit->record((int) $actor['id'], 'internship_transferred', 'internship', $newId, [
                'id' => (int) $current['id'],
                'workplace_id' => (int) $current['workplace_id'],
                'teacher_id' => (int) $current['teacher_id'],
                'status' => 'active',
            ], [
                'previous_internship_id' => (int) $current['id'],
                'student_id' => $studentId,
                'workplace_id' => $newWorkplaceId,
                'teacher_id' => $teacherId,
                'term_id' => $termId,
                'start_date' => $newStartDate,
                'end_date' => $newEndDate,
                'ended_at' => $endedAt,
                'end_reason' => $endReason,
                'status' => 'active',
            ]);

            $this->notifications->forInternship(
                $newId,
                'transfer',
                $student['full_name'] . ' yeni işletmeye nakledildi: ' . $workplace['name'] . ' (' . $endReason . ')',
                ['teacher', 'student', 'workplace', 'guardian']
            );

            return $newId;
        });
    }

    public function archiveInternship(array $actor, int $id, bool $archived): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->unique('Öğrencinin bu dönemde zaten aktif başka bir staj kaydı var.', function () use ($actor, $id, $archived): void {
            $this->db->transaction(function () use ($actor, $id, $archived): void {
                $before = $this->repo->internship($id) ?? throw new Problem('Staj kaydı bulunamadı.', 404);
                $at = $archived ? $this->clock->now() : null;
                $this->repo->archiveInternship($id, $at);
                $this->audit->record(
                    (int) $actor['id'],
                    $archived ? 'internship_archived' : 'internship_restored',
                    'internship',
                    $id,
                    ['archived_at' => $before['archived_at']],
                    ['archived_at' => $at]
                );
            });
        });
    }

    // ─── Internal Helpers ─────────────────────────────────────────────────────

    private function validateSchoolData(array $data): array
    {
        return [
            'name' => Validate::text($data['name'] ?? '', 'Okul adı', 200),
            'code' => Validate::text($data['code'] ?? '', 'Okul kodu', 50, false),
            'city' => Validate::text($data['city'] ?? '', 'İl', 80, false),
            'district' => Validate::text($data['district'] ?? '', 'İlçe', 80, false),
            'address' => Validate::text($data['address'] ?? '', 'Adres', 400, false),
        ];
    }

    private function validateWorkplaceData(array $data): array
    {
        return [
            'department_id' => isset($data['department_id']) && $data['department_id'] !== '' ? Validate::id($data['department_id']) : null,
            'name' => Validate::text($data['name'] ?? '', 'İşletme adı', 200),
            'sector' => Validate::text($data['sector'] ?? '', 'Sektör', 120, false),
            'phone' => Validate::text($data['phone'] ?? '', 'Telefon', 40, false),
            'address' => Validate::text($data['address'] ?? '', 'Adres', 400, false),
            'quota' => isset($data['quota']) && $data['quota'] !== '' ? Validate::nonNegativeInt($data['quota'], 'Kontenjan') : 0,
        ];
    }

    private function validatePlacementEntities(
        array $student,
        array $teacher,
        array $workplace,
        array $term,
        string $startDate,
        string $endDate,
    ): void {
        if (empty($student['active']) || $student['archived_at'] !== null) {
            throw new Problem('Pasif veya arşivlenmiş öğrenciye staj atanamaz.', 409);
        }
        if (empty($teacher['active']) || $teacher['archived_at'] !== null) {
            throw new Problem('Pasif veya arşivlenmiş öğretmen seçilemez.', 409);
        }
        if ($workplace['archived_at'] !== null) {
            throw new Problem('Arşivlenmiş işletme seçilemez.', 409);
        }
        if ($term['archived_at'] !== null) {
            throw new Problem('Arşivlenmiş dönem seçilemez.', 409);
        }
        $schoolId = (int) $student['school_id'];
        if ((int) $teacher['school_id'] !== $schoolId
            || (int) $workplace['school_id'] !== $schoolId
            || (int) $term['school_id'] !== $schoolId) {
            throw new Problem('Öğrenci, öğretmen, işletme ve dönem aynı okula ait olmalıdır.', 422);
        }
        if ($startDate < (string) $term['start_date'] || $endDate > (string) $term['end_date']) {
            throw new Problem('Staj tarihleri seçilen dönem tarihleri içinde olmalıdır.', 422);
        }
    }

    private function requireTeacherSchool(array $actor, int $schoolId): void
    {
        if (($actor['role'] ?? '') !== 'teacher') {
            return;
        }
        $teacher = $this->repo->teacherByUserId((int) $actor['id']);
        if (!$teacher || (int) $teacher['school_id'] !== $schoolId) {
            throw new Problem('Bu okulun kayıtlarına erişim yetkiniz yok.', 403);
        }
    }

    private function requireSchool(int $id): array
    {
        return $this->repo->schoolById($id) ?? throw new Problem('Okul bulunamadı.', 404);
    }

    private function requireDepartment(int $id): array
    {
        return $this->repo->departmentById($id) ?? throw new Problem('Alan / Bölüm bulunamadı.', 404);
    }

    private function requireClass(int $id): array
    {
        return $this->repo->classById($id) ?? throw new Problem('Sınıf bulunamadı.', 404);
    }

    private function slugify(string $value): string
    {
        $map = [
            'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g',
            'ı' => 'i', 'İ' => 'i', 'I' => 'i', 'ö' => 'o', 'Ö' => 'o',
            'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u',
        ];
        $ascii = strtr($value, $map);
        $ascii = strtolower($ascii);
        $slug = preg_replace('/[^a-z0-9]+/', '.', $ascii) ?? '';
        $slug = trim($slug, '.');
        return $slug !== '' ? substr($slug, 0, 48) : 'kullanici';
    }

    private function uniqueUsername(string $base): string
    {
        $clean = substr(preg_replace('/[^a-z0-9_.-]+/', '', strtolower($base)) ?? 'usr', 0, 70);
        if (strlen($clean) < 3) {
            $clean = str_pad($clean, 3, 'x');
        }
        if (!$this->users->usernameExists($clean)) {
            return $clean;
        }
        for ($i = 2; $i <= 9999; ++$i) {
            $candidate = substr($clean, 0, 74) . '.' . $i;
            if (!$this->users->usernameExists($candidate)) {
                return $candidate;
            }
        }
        throw new Problem('Benzersiz kullanıcı adı üretilemedi.', 409);
    }

    private function unique(string $message, callable $fn): mixed
    {
        try {
            return $fn();
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new Problem($message, 409);
            }
            throw $e;
        }
    }
}
