<?php
declare(strict_types=1);

namespace STS\School;

use STS\Infrastructure\Database;

final class SchoolRepository
{
    private const INTERNSHIP_SELECT = 'SELECT i.*, '
        . 's.user_id AS student_user_id, s.full_name AS student_name, s.student_no, s.phone AS student_phone, '
        . 's.school_id, s.department_id, s.class_id, s.guardian_id, '
        . 'sch.name AS school_name, sch.archived_at AS school_archived_at, '
        . 'd.name AS department_name, d.archived_at AS department_archived_at, '
        . 'sc.name AS class_name, sc.archived_at AS class_archived_at, '
        . 'cc.name AS category_name, '
        . 'g.user_id AS guardian_user_id, g.full_name AS guardian_name, g.phone AS guardian_phone, '
        . 'su.active AS student_active, su.archived_at AS student_archived_at, '
        . 't.user_id AS teacher_user_id, t.full_name AS teacher_name, '
        . 'tu.active AS teacher_active, tu.archived_at AS teacher_archived_at, '
        . 'w.name AS workplace_name, w.sector AS workplace_sector, w.archived_at AS workplace_archived_at, '
        . 'tm.name AS term_name, tm.start_date AS term_start, tm.end_date AS term_end, tm.archived_at AS term_archived_at '
        . 'FROM internships i '
        . 'JOIN students s ON s.id = i.student_id '
        . 'JOIN users su ON su.id = s.user_id '
        . 'JOIN schools sch ON sch.id = s.school_id '
        . 'JOIN departments d ON d.id = s.department_id '
        . 'JOIN school_classes sc ON sc.id = s.class_id '
        . 'JOIN class_categories cc ON cc.id = sc.category_id '
        . 'JOIN guardians g ON g.id = s.guardian_id '
        . 'JOIN teachers t ON t.id = i.teacher_id '
        . 'JOIN users tu ON tu.id = t.user_id '
        . 'JOIN workplaces w ON w.id = i.workplace_id '
        . 'JOIN terms tm ON tm.id = i.term_id ';

    private const ACTIVE_INTERNSHIP_EXISTS = 'EXISTS('
        . 'SELECT 1 FROM internships i '
        . 'JOIN terms tm ON tm.id = i.term_id '
        . 'JOIN workplaces w ON w.id = i.workplace_id '
        . "WHERE i.student_id = s.id AND i.status = 'active' AND i.archived_at IS NULL "
        . 'AND tm.archived_at IS NULL AND w.archived_at IS NULL'
        . ')';

    public function __construct(private Database $db) {}

    // ─── Schools ──────────────────────────────────────────────────────────────

    public function listSchools(bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : 'WHERE archived_at IS NULL ';
        $rows = $this->db->all('SELECT * FROM schools ' . $where . 'ORDER BY name, id');
        foreach ($rows as &$row) {
            $row['stats'] = $this->schoolStats((int) $row['id']);
        }
        unset($row);
        return $rows;
    }

    public function schoolById(int $id): ?array
    {
        return $this->db->one('SELECT * FROM schools WHERE id = ?', [$id]);
    }

    public function insertSchool(array $d, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO schools(name, code, city, district, address, created_at) VALUES(?, ?, ?, ?, ?, ?)',
            [$d['name'], $d['code'], $d['city'], $d['district'], $d['address'], $now]
        );
    }

    public function updateSchool(int $id, array $d): void
    {
        $this->db->execute(
            'UPDATE schools SET name = ?, code = ?, city = ?, district = ?, address = ? WHERE id = ?',
            [$d['name'], $d['code'], $d['city'], $d['district'], $d['address'], $id]
        );
    }

    public function archiveSchool(int $id, ?int $archivedAt): void
    {
        $this->db->execute('UPDATE schools SET archived_at = ? WHERE id = ?', [$archivedAt, $id]);
    }

    // ─── Departments ──────────────────────────────────────────────────────────

    public function listDepartments(int $schoolId, bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : 'AND d.archived_at IS NULL ';
        $rows = $this->db->all(
            'SELECT d.*, sch.name AS school_name FROM departments d JOIN schools sch ON sch.id = d.school_id WHERE d.school_id = ? ' . $where . 'ORDER BY d.name, d.id',
            [$schoolId]
        );
        foreach ($rows as &$row) {
            $row['stats'] = $this->departmentStats((int) $row['id']);
        }
        unset($row);
        return $rows;
    }

    public function departmentById(int $id): ?array
    {
        return $this->db->one(
            'SELECT d.*, sch.name AS school_name, sch.archived_at AS school_archived_at FROM departments d JOIN schools sch ON sch.id = d.school_id WHERE d.id = ?',
            [$id]
        );
    }

    public function insertDepartment(int $schoolId, array $d, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO departments(school_id, name, code, created_at) VALUES(?, ?, ?, ?)',
            [$schoolId, $d['name'], $d['code'], $now]
        );
    }

    public function updateDepartment(int $id, array $d): void
    {
        $this->db->execute('UPDATE departments SET name = ?, code = ? WHERE id = ?', [$d['name'], $d['code'], $id]);
    }

    public function archiveDepartment(int $id, ?int $archivedAt): void
    {
        $this->db->execute('UPDATE departments SET archived_at = ? WHERE id = ?', [$archivedAt, $id]);
    }

    // ─── Class Categories (Dynamic, Zero Hardcoding) ──────────────────────────

    public function listCategories(int $schoolId, bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : 'AND archived_at IS NULL ';
        return $this->db->all(
            'SELECT * FROM class_categories WHERE school_id = ? ' . $where . 'ORDER BY name, id',
            [$schoolId]
        );
    }

    public function categoryById(int $id): ?array
    {
        return $this->db->one('SELECT * FROM class_categories WHERE id = ?', [$id]);
    }

    public function insertCategory(int $schoolId, string $name, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO class_categories(school_id, name, created_at) VALUES(?, ?, ?)',
            [$schoolId, $name, $now]
        );
    }

    public function archiveCategory(int $id, ?int $archivedAt): void
    {
        $this->db->execute('UPDATE class_categories SET archived_at = ? WHERE id = ?', [$archivedAt, $id]);
    }

    // ─── School Classes ───────────────────────────────────────────────────────

    public function listClasses(int $departmentId, bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : 'AND sc.archived_at IS NULL ';
        $rows = $this->db->all(
            'SELECT sc.*, cc.name AS category_name, d.name AS department_name, d.school_id, sch.name AS school_name '
            . 'FROM school_classes sc '
            . 'JOIN class_categories cc ON cc.id = sc.category_id '
            . 'JOIN departments d ON d.id = sc.department_id '
            . 'JOIN schools sch ON sch.id = d.school_id '
            . 'WHERE sc.department_id = ? ' . $where . 'ORDER BY cc.name, sc.name, sc.id',
            [$departmentId]
        );
        foreach ($rows as &$row) {
            $row['stats'] = $this->classStats((int) $row['id']);
        }
        unset($row);
        return $rows;
    }

    public function listClassesBySchool(int $schoolId, bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : 'AND sc.archived_at IS NULL AND d.archived_at IS NULL ';
        return $this->db->all(
            'SELECT sc.*, cc.name AS category_name, d.name AS department_name, d.school_id '
            . 'FROM school_classes sc '
            . 'JOIN class_categories cc ON cc.id = sc.category_id '
            . 'JOIN departments d ON d.id = sc.department_id '
            . 'WHERE d.school_id = ? ' . $where . 'ORDER BY d.name, cc.name, sc.name, sc.id',
            [$schoolId]
        );
    }

    public function classById(int $id): ?array
    {
        return $this->db->one(
            'SELECT sc.*, cc.name AS category_name, cc.archived_at AS category_archived_at, '
            . 'd.name AS department_name, d.school_id, d.archived_at AS department_archived_at, '
            . 'sch.name AS school_name, sch.archived_at AS school_archived_at '
            . 'FROM school_classes sc '
            . 'JOIN class_categories cc ON cc.id = sc.category_id '
            . 'JOIN departments d ON d.id = sc.department_id '
            . 'JOIN schools sch ON sch.id = d.school_id '
            . 'WHERE sc.id = ?',
            [$id]
        );
    }

    public function insertClass(int $departmentId, int $categoryId, string $name, int $now): int
    {
        return $this->db->insert(
            'INSERT INTO school_classes(department_id, category_id, name, created_at) VALUES(?, ?, ?, ?)',
            [$departmentId, $categoryId, $name, $now]
        );
    }

    public function archiveClass(int $id, ?int $archivedAt): void
    {
        $this->db->execute('UPDATE school_classes SET archived_at = ? WHERE id = ?', [$archivedAt, $id]);
    }

    // ─── Terms ────────────────────────────────────────────────────────────────

    public function listTerms(int $schoolId, bool $includeArchived = false): array
    {
        $where = $includeArchived ? '' : 'AND archived_at IS NULL ';
        return $this->db->all(
            'SELECT * FROM terms WHERE school_id = ? ' . $where . 'ORDER BY is_current DESC, start_date DESC, id DESC',
            [$schoolId]
        );
    }

    public function termById(int $id): ?array
    {
        return $this->db->one('SELECT * FROM terms WHERE id = ?', [$id]);
    }

    public function insertTerm(int $schoolId, array $d): int
    {
        return $this->db->insert(
            'INSERT INTO terms(school_id, name, start_date, end_date, is_current) VALUES(?, ?, ?, ?, ?)',
            [$schoolId, $d['name'], $d['start_date'], $d['end_date'], $d['is_current'] ? 1 : 0]
        );
    }

    public function clearCurrentTerm(int $schoolId): void
    {
        $this->db->execute('UPDATE terms SET is_current = 0 WHERE school_id = ?', [$schoolId]);
    }

    public function archiveTerm(int $id, ?int $archivedAt): void
    {
        $this->db->execute('UPDATE terms SET archived_at = ?, is_current = CASE WHEN ? IS NOT NULL THEN 0 ELSE is_current END WHERE id = ?', [$archivedAt, $archivedAt, $id]);
    }

    // ─── Workplaces & Officials ───────────────────────────────────────────────

    public function listWorkplaces(int $schoolId, ?int $departmentId = null, bool $includeArchived = false): array
    {
        $sql = 'SELECT w.*, d.name AS department_name, '
            . "(SELECT COUNT(*) FROM internships i JOIN terms tm ON tm.id = i.term_id WHERE i.workplace_id = w.id AND i.status = 'active' AND i.archived_at IS NULL AND tm.archived_at IS NULL) AS active_intern_count "
            . 'FROM workplaces w LEFT JOIN departments d ON d.id = w.department_id '
            . 'WHERE w.school_id = ? ';
        $args = [$schoolId];
        if ($departmentId !== null) {
            $sql .= 'AND (w.department_id = ? OR w.department_id IS NULL) ';
            $args[] = $departmentId;
        }
        if (!$includeArchived) {
            $sql .= 'AND w.archived_at IS NULL ';
        }
        $sql .= 'ORDER BY w.name, w.id';
        $rows = $this->db->all($sql, $args);
        foreach ($rows as &$row) {
            $row['officials'] = $this->workplaceOfficials((int) $row['id']);
        }
        unset($row);
        return $rows;
    }

    public function workplaceById(int $id): ?array
    {
        return $this->db->one(
            'SELECT w.*, d.name AS department_name, sch.name AS school_name FROM workplaces w LEFT JOIN departments d ON d.id = w.department_id JOIN schools sch ON sch.id = w.school_id WHERE w.id = ?',
            [$id]
        );
    }

    public function insertWorkplace(int $schoolId, array $d): int
    {
        return $this->db->insert(
            'INSERT INTO workplaces(school_id, department_id, name, sector, phone, address, quota) VALUES(?, ?, ?, ?, ?, ?, ?)',
            [$schoolId, $d['department_id'], $d['name'], $d['sector'], $d['phone'], $d['address'], $d['quota']]
        );
    }

    public function updateWorkplace(int $id, array $d): void
    {
        $this->db->execute(
            'UPDATE workplaces SET department_id = ?, name = ?, sector = ?, phone = ?, address = ?, quota = ? WHERE id = ?',
            [$d['department_id'], $d['name'], $d['sector'], $d['phone'], $d['address'], $d['quota'], $id]
        );
    }

    public function archiveWorkplace(int $id, ?int $archivedAt): void
    {
        $this->db->execute('UPDATE workplaces SET archived_at = ? WHERE id = ?', [$archivedAt, $id]);
    }

    public function workplaceOfficials(int $workplaceId): array
    {
        return $this->db->all(
            'SELECT o.id, o.user_id, o.full_name, o.phone, u.username, u.email, u.active, u.archived_at, u.locked_until '
            . 'FROM workplace_users wu '
            . 'JOIN officials o ON o.user_id = wu.user_id '
            . 'JOIN users u ON u.id = wu.user_id '
            . 'WHERE wu.workplace_id = ? ORDER BY o.full_name',
            [$workplaceId]
        );
    }

    public function listOfficials(): array
    {
        return $this->db->all(
            'SELECT o.*, u.username, u.email, u.active, u.archived_at '
            . 'FROM officials o JOIN users u ON u.id = o.user_id ORDER BY o.full_name'
        );
    }

    public function officialByUserId(int $userId): ?array
    {
        return $this->db->one(
            'SELECT o.*, u.username, u.email, u.active, u.archived_at FROM officials o JOIN users u ON u.id = o.user_id WHERE o.user_id = ?',
            [$userId]
        );
    }

    public function insertOfficial(int $userId, string $fullName, string $phone): int
    {
        return $this->db->insert(
            'INSERT INTO officials(user_id, full_name, phone) VALUES(?, ?, ?)',
            [$userId, $fullName, $phone]
        );
    }

    public function linkOfficial(int $workplaceId, int $userId): void
    {
        $this->db->execute('INSERT OR IGNORE INTO workplace_users(workplace_id, user_id) VALUES(?, ?)', [$workplaceId, $userId]);
    }

    public function unlinkOfficial(int $workplaceId, int $userId): void
    {
        $this->db->execute('DELETE FROM workplace_users WHERE workplace_id = ? AND user_id = ?', [$workplaceId, $userId]);
    }

    public function hasOfficialLink(int $workplaceId, int $userId): bool
    {
        return $this->db->one('SELECT 1 AS ok FROM workplace_users WHERE workplace_id = ? AND user_id = ?', [$workplaceId, $userId]) !== null;
    }

    // ─── Teachers ─────────────────────────────────────────────────────────────

    public function listTeachers(int $schoolId, ?int $departmentId = null): array
    {
        $sql = 'SELECT t.*, u.username, u.email, u.active, u.archived_at, u.locked_until, u.role AS user_role, d.name AS department_name '
            . 'FROM teachers t JOIN users u ON u.id = t.user_id '
            . 'LEFT JOIN departments d ON d.id = t.department_id '
            . 'WHERE t.school_id = ? ';
        $args = [$schoolId];
        if ($departmentId !== null) {
            $sql .= 'AND (t.department_id = ? OR t.department_id IS NULL) ';
            $args[] = $departmentId;
        }
        $sql .= 'ORDER BY t.full_name, t.id';
        return $this->db->all($sql, $args);
    }

    public function teacherById(int $id): ?array
    {
        return $this->db->one(
            'SELECT t.*, u.username, u.email, u.active, u.archived_at, u.role AS user_role, d.name AS department_name FROM teachers t JOIN users u ON u.id = t.user_id LEFT JOIN departments d ON d.id = t.department_id WHERE t.id = ?',
            [$id]
        );
    }

    public function teacherByUserId(int $userId): ?array
    {
        return $this->db->one(
            'SELECT t.*, u.username, u.email, u.active, u.archived_at FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.user_id = ?',
            [$userId]
        );
    }

    public function insertTeacher(int $userId, int $schoolId, ?int $departmentId, string $fullName, string $phone): int
    {
        return $this->db->insert(
            'INSERT INTO teachers(user_id, school_id, department_id, full_name, phone) VALUES(?, ?, ?, ?, ?)',
            [$userId, $schoolId, $departmentId, $fullName, $phone]
        );
    }

    // ─── Guardians (1 Phone = 1 Guardian, 1:N to Students) ────────────────────

    public function listGuardians(): array
    {
        return $this->db->all(
            'SELECT g.*, u.username, u.phone_login, u.active, u.archived_at, '
            . '(SELECT COUNT(*) FROM students s WHERE s.guardian_id = g.id) AS child_count '
            . 'FROM guardians g JOIN users u ON u.id = g.user_id ORDER BY g.full_name, g.id'
        );
    }

    public function guardianById(int $id): ?array
    {
        return $this->db->one(
            'SELECT g.*, u.username, u.phone_login, u.active, u.archived_at FROM guardians g JOIN users u ON u.id = g.user_id WHERE g.id = ?',
            [$id]
        );
    }

    public function listGuardiansByDepartment(int $departmentId): array
    {
        $rows = $this->db->all(
            'SELECT DISTINCT g.id, g.user_id, g.full_name, g.phone, u.username, u.phone_login, u.active, u.archived_at, u.locked_until '
            . 'FROM guardians g '
            . 'JOIN users u ON u.id = g.user_id '
            . 'JOIN students s ON s.guardian_id = g.id '
            . 'WHERE s.department_id = ? '
            . 'ORDER BY g.full_name, g.id',
            [$departmentId]
        );
        foreach ($rows as &$row) {
            $row['children'] = $this->db->all(
                'SELECT s.id AS student_id, s.full_name, s.student_no, s.department_id, sc.name AS class_name, cc.name AS category_name, d.name AS department_name '
                . 'FROM students s '
                . 'JOIN school_classes sc ON sc.id = s.class_id '
                . 'JOIN class_categories cc ON cc.id = sc.category_id '
                . 'JOIN departments d ON d.id = s.department_id '
                . 'WHERE s.guardian_id = ? ORDER BY s.full_name, s.id',
                [(int) $row['id']]
            );
        }
        unset($row);
        return $rows;
    }

    public function findGuardianByPhone(string $phone10): ?array
    {
        $guardian = $this->db->one(
            'SELECT g.id, g.user_id, g.full_name, g.phone, u.active, u.archived_at, u.locked_until '
            . 'FROM guardians g JOIN users u ON u.id = g.user_id WHERE g.phone = ?',
            [$phone10]
        );
        if ($guardian === null) {
            return null;
        }
        $guardian['children'] = $this->db->all(
            'SELECT s.id AS student_id, s.full_name, s.student_no, sc.name AS class_name, cc.name AS category_name, d.name AS department_name, sch.name AS school_name '
            . 'FROM students s '
            . 'JOIN school_classes sc ON sc.id = s.class_id '
            . 'JOIN class_categories cc ON cc.id = sc.category_id '
            . 'JOIN departments d ON d.id = s.department_id '
            . 'JOIN schools sch ON sch.id = s.school_id '
            . 'WHERE s.guardian_id = ? ORDER BY s.full_name, s.id',
            [(int) $guardian['id']]
        );
        return $guardian;
    }

    public function insertGuardian(int $userId, string $fullName, string $phone10): int
    {
        return $this->db->insert(
            'INSERT INTO guardians(user_id, full_name, phone) VALUES(?, ?, ?)',
            [$userId, $fullName, $phone10]
        );
    }

    public function updateGuardian(int $id, string $fullName): void
    {
        $this->updateGuardianName($id, $fullName);
    }

    public function updateGuardianName(int $guardianId, string $fullName): void
    {
        $this->db->execute('UPDATE guardians SET full_name = ? WHERE id = ?', [$fullName, $guardianId]);
    }

    // ─── Students ─────────────────────────────────────────────────────────────

    public function studentById(int $id): ?array
    {
        return $this->db->one(
            'SELECT s.*, u.username, u.email, u.active, u.archived_at, u.locked_until, '
            . 'sch.name AS school_name, d.name AS department_name, sc.name AS class_name, cc.name AS category_name, '
            . 'g.full_name AS guardian_name, g.phone AS guardian_phone, g.user_id AS guardian_user_id '
            . 'FROM students s '
            . 'JOIN users u ON u.id = s.user_id '
            . 'JOIN schools sch ON sch.id = s.school_id '
            . 'JOIN departments d ON d.id = s.department_id '
            . 'JOIN school_classes sc ON sc.id = s.class_id '
            . 'JOIN class_categories cc ON cc.id = sc.category_id '
            . 'JOIN guardians g ON g.id = s.guardian_id '
            . 'WHERE s.id = ?',
            [$id]
        );
    }

    public function studentByUserId(int $userId): ?array
    {
        $row = $this->db->one('SELECT id FROM students WHERE user_id = ?', [$userId]);
        return $row ? $this->studentById((int) $row['id']) : null;
    }

    public function insertStudent(array $d): int
    {
        return $this->db->insert(
            'INSERT INTO students(user_id, school_id, department_id, class_id, guardian_id, full_name, student_no, phone) VALUES(?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $d['user_id'],
                $d['school_id'],
                $d['department_id'],
                $d['class_id'],
                $d['guardian_id'],
                $d['full_name'],
                $d['student_no'],
                $d['phone'],
            ]
        );
    }

    public function updateStudent(int $id, array $d): void
    {
        $this->db->execute(
            'UPDATE students SET school_id = ?, department_id = ?, class_id = ?, guardian_id = ?, full_name = ?, student_no = ?, phone = ? WHERE id = ?',
            [
                $d['school_id'],
                $d['department_id'],
                $d['class_id'],
                $d['guardian_id'],
                $d['full_name'],
                $d['student_no'],
                $d['phone'],
                $id,
            ]
        );
    }

    /**
     * Exact columns for the 4th whiteboard screen (Class Roster):
     * student_no, full_name, email, phone, active, archived_at, guardian_id, guardian_name,
     * guardian_phone, active_internship_id, workplace_name, teacher_name, term_name, internship_status.
     */
    public function classRoster(int $classId): array
    {
        return $this->db->all(
            "SELECT s.id, s.id AS student_id, s.user_id, s.student_no, s.full_name, s.phone, "
            . "u.username, u.email, u.active, u.archived_at, "
            . "g.id AS guardian_id, g.full_name AS guardian_name, g.phone AS guardian_phone, "
            . "ai.id AS active_internship_id, ai.workplace_id, w.name AS workplace_name, "
            . "ai.teacher_id, t.full_name AS teacher_name, ai.term_id, tm.name AS term_name, "
            . "CASE WHEN ai.id IS NOT NULL THEN ai.status ELSE 'unplaced' END AS internship_status "
            . 'FROM students s '
            . 'JOIN users u ON u.id = s.user_id '
            . 'JOIN guardians g ON g.id = s.guardian_id '
            . "LEFT JOIN internships ai ON ai.id = ("
            . "    SELECT i2.id FROM internships i2 "
            . "    JOIN terms tm2 ON tm2.id = i2.term_id "
            . "    JOIN workplaces w2 ON w2.id = i2.workplace_id "
            . "    WHERE i2.student_id = s.id AND i2.status = 'active' AND i2.archived_at IS NULL "
            . "      AND tm2.archived_at IS NULL AND w2.archived_at IS NULL "
            . "    ORDER BY i2.id DESC LIMIT 1"
            . ") "
            . 'LEFT JOIN workplaces w ON w.id = ai.workplace_id '
            . 'LEFT JOIN teachers t ON t.id = ai.teacher_id '
            . 'LEFT JOIN terms tm ON tm.id = ai.term_id '
            . 'WHERE s.class_id = ? '
            . 'ORDER BY CAST(s.student_no AS INTEGER), s.student_no, s.full_name',
            [$classId]
        );
    }

    /**
     * Exact 5th whiteboard screen (Student Detail + Guardian + Active Internship + Chronological History).
     */
    public function studentDetail(int $studentId): ?array
    {
        $student = $this->studentById($studentId);
        if ($student === null) {
            return null;
        }

        $guardian = $this->findGuardianByPhone((string) $student['guardian_phone']);
        $siblings = array_values(array_filter(
            $guardian['children'] ?? [],
            static fn(array $c): bool => (int) $c['student_id'] !== $studentId
        ));

        $history = $this->internshipHistoryForStudent($studentId);
        $activeInternship = null;
        foreach ($history as $item) {
            if ($item['status'] === 'active'
                && $item['archived_at'] === null
                && $item['term_archived_at'] === null
                && $item['workplace_archived_at'] === null) {
                $activeInternship = $item;
                break;
            }
        }

        return [
            'student' => $student,
            'guardian' => [
                'id' => (int) $student['guardian_id'],
                'user_id' => (int) $student['guardian_user_id'],
                'full_name' => $student['guardian_name'],
                'phone' => $student['guardian_phone'],
                'active' => (int) ($guardian['active'] ?? 1),
                'archived_at' => $guardian['archived_at'] ?? null,
                'locked_until' => $guardian['locked_until'] ?? null,
                'sibling_count' => count($siblings),
                'siblings' => $siblings,
            ],
            'active_internship' => $activeInternship,
            'history' => $history,
        ];
    }

    // ─── Roll-Up KPI Stats ────────────────────────────────────────────────────

    public function navigationTree(): array
    {
        $rows = $this->db->all(
            'SELECT s.id, s.name, d.id AS department_id, d.name AS department_name, c.id AS class_id, c.name AS class_name
             FROM schools s
             LEFT JOIN departments d ON d.school_id = s.id AND d.archived_at IS NULL
             LEFT JOIN school_classes c ON c.department_id = d.id AND c.archived_at IS NULL
             WHERE s.archived_at IS NULL ORDER BY s.name, d.name, c.name'
        );
        $tree = [];
        foreach ($rows as $row) {
            $id = $row['id'];
            $tree[$id] ??= ['name' => $row['name'], 'departments' => []];
            $dept = $row['department_id'];
            if ($dept !== null) {
                $tree[$id]['departments'][$dept] ??= ['name' => $row['department_name'], 'classes' => []];
                if ($row['class_id'] !== null) {
                    $tree[$id]['departments'][$dept]['classes'][$row['class_id']] = $row['class_name'];
                }
            }
        }
        return $tree;
    }

    public function globalStats(): array
    {
        $schools = (int) ($this->db->one('SELECT COUNT(*) AS n FROM schools WHERE archived_at IS NULL')['n'] ?? 0);
        $departments = (int) ($this->db->one(
            'SELECT COUNT(*) AS n FROM departments d JOIN schools sch ON sch.id = d.school_id WHERE d.archived_at IS NULL AND sch.archived_at IS NULL'
        )['n'] ?? 0);
        $workplaces = (int) ($this->db->one(
            'SELECT COUNT(*) AS n FROM workplaces w JOIN schools sch ON sch.id = w.school_id WHERE w.archived_at IS NULL AND sch.archived_at IS NULL'
        )['n'] ?? 0);
        $row = $this->db->one(
            'SELECT COUNT(*) AS total_students, '
            . 'COALESCE(SUM(CASE WHEN ' . self::ACTIVE_INTERNSHIP_EXISTS . ' THEN 1 ELSE 0 END), 0) AS placed_students '
            . 'FROM students s '
            . 'JOIN users u ON u.id = s.user_id '
            . 'JOIN school_classes sc ON sc.id = s.class_id '
            . 'JOIN departments d ON d.id = s.department_id '
            . 'JOIN schools sch ON sch.id = s.school_id '
            . 'WHERE u.active = 1 AND u.archived_at IS NULL AND sc.archived_at IS NULL AND d.archived_at IS NULL AND sch.archived_at IS NULL'
        );
        $total = (int) ($row['total_students'] ?? 0);
        $placed = (int) ($row['placed_students'] ?? 0);
        return [
            'schools' => $schools,
            'departments' => $departments,
            'total_students' => $total,
            'placed_students' => $placed,
            'unplaced_students' => max(0, $total - $placed),
            'active_workplaces' => $workplaces,
        ];
    }

    public function schoolStats(int $schoolId): array
    {
        $departments = (int) ($this->db->one(
            'SELECT COUNT(*) AS n FROM departments WHERE school_id = ? AND archived_at IS NULL',
            [$schoolId]
        )['n'] ?? 0);
        $classes = (int) ($this->db->one(
            'SELECT COUNT(*) AS n FROM school_classes sc JOIN departments d ON d.id = sc.department_id WHERE d.school_id = ? AND d.archived_at IS NULL AND sc.archived_at IS NULL',
            [$schoolId]
        )['n'] ?? 0);
        $workplaces = (int) ($this->db->one(
            'SELECT COUNT(*) AS n FROM workplaces WHERE school_id = ? AND archived_at IS NULL',
            [$schoolId]
        )['n'] ?? 0);
        $row = $this->db->one(
            'SELECT COUNT(*) AS total_students, '
            . 'COALESCE(SUM(CASE WHEN ' . self::ACTIVE_INTERNSHIP_EXISTS . ' THEN 1 ELSE 0 END), 0) AS placed_students '
            . 'FROM students s '
            . 'JOIN users u ON u.id = s.user_id '
            . 'JOIN school_classes sc ON sc.id = s.class_id '
            . 'JOIN departments d ON d.id = s.department_id '
            . 'WHERE s.school_id = ? AND u.active = 1 AND u.archived_at IS NULL AND sc.archived_at IS NULL AND d.archived_at IS NULL',
            [$schoolId]
        );
        $total = (int) ($row['total_students'] ?? 0);
        $placed = (int) ($row['placed_students'] ?? 0);
        return [
            'departments' => $departments,
            'classes' => $classes,
            'total_students' => $total,
            'placed_students' => $placed,
            'unplaced_students' => max(0, $total - $placed),
            'active_workplaces' => $workplaces,
        ];
    }

    public function departmentStats(int $departmentId): array
    {
        $classes = (int) ($this->db->one(
            'SELECT COUNT(*) AS n FROM school_classes WHERE department_id = ? AND archived_at IS NULL',
            [$departmentId]
        )['n'] ?? 0);
        $teachers = (int) ($this->db->one(
            'SELECT COUNT(*) AS n FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.department_id = ? AND u.active = 1 AND u.archived_at IS NULL',
            [$departmentId]
        )['n'] ?? 0);
        $workplaces = (int) ($this->db->one(
            'SELECT COUNT(*) AS n FROM workplaces WHERE department_id = ? AND archived_at IS NULL',
            [$departmentId]
        )['n'] ?? 0);
        $row = $this->db->one(
            'SELECT COUNT(*) AS total_students, '
            . 'COALESCE(SUM(CASE WHEN ' . self::ACTIVE_INTERNSHIP_EXISTS . ' THEN 1 ELSE 0 END), 0) AS placed_students '
            . 'FROM students s '
            . 'JOIN users u ON u.id = s.user_id '
            . 'JOIN school_classes sc ON sc.id = s.class_id '
            . 'WHERE s.department_id = ? AND u.active = 1 AND u.archived_at IS NULL AND sc.archived_at IS NULL',
            [$departmentId]
        );
        $total = (int) ($row['total_students'] ?? 0);
        $placed = (int) ($row['placed_students'] ?? 0);
        return [
            'classes' => $classes,
            'teachers' => $teachers,
            'workplaces' => $workplaces,
            'total_students' => $total,
            'placed_students' => $placed,
            'unplaced_students' => max(0, $total - $placed),
        ];
    }

    public function classStats(int $classId): array
    {
        $row = $this->db->one(
            'SELECT COUNT(*) AS total_students, '
            . 'COALESCE(SUM(CASE WHEN ' . self::ACTIVE_INTERNSHIP_EXISTS . ' THEN 1 ELSE 0 END), 0) AS placed_students '
            . 'FROM students s '
            . 'JOIN users u ON u.id = s.user_id '
            . 'WHERE s.class_id = ? AND u.active = 1 AND u.archived_at IS NULL',
            [$classId]
        );
        $total = (int) ($row['total_students'] ?? 0);
        $placed = (int) ($row['placed_students'] ?? 0);
        return [
            'total_students' => $total,
            'placed_students' => $placed,
            'unplaced_students' => max(0, $total - $placed),
        ];
    }

    // ─── Internships & Ownership ──────────────────────────────────────────────

    public function internship(int $id): ?array
    {
        return $this->db->one(self::INTERNSHIP_SELECT . 'WHERE i.id = ?', [$id]);
    }

    public function activeInternshipForStudent(int $studentId): ?array
    {
        return $this->db->one(
            self::INTERNSHIP_SELECT . "WHERE i.student_id = ? AND i.status = 'active' AND i.archived_at IS NULL ORDER BY i.id DESC LIMIT 1",
            [$studentId]
        );
    }

    public function internshipHistoryForStudent(int $studentId): array
    {
        return $this->db->all(
            self::INTERNSHIP_SELECT . 'WHERE i.student_id = ? ORDER BY CASE WHEN i.status = \'active\' THEN 0 ELSE 1 END, i.start_date DESC, i.id DESC',
            [$studentId]
        );
    }

    public function insertInternship(array $d): int
    {
        return $this->db->insert(
            "INSERT INTO internships(student_id, teacher_id, workplace_id, term_id, start_date, end_date, status) VALUES(?, ?, ?, ?, ?, ?, 'active')",
            [$d['student_id'], $d['teacher_id'], $d['workplace_id'], $d['term_id'], $d['start_date'], $d['end_date']]
        );
    }

    public function transferCloseInternship(int $id, string $endedAt, string $reason): void
    {
        $this->db->execute(
            "UPDATE internships SET status = 'transferred', ended_at = ?, end_reason = ?, version = version + 1 WHERE id = ? AND status = 'active' AND archived_at IS NULL",
            [$endedAt, $reason, $id]
        );
    }

    public function archiveInternship(int $id, ?int $archivedAt): void
    {
        $this->db->execute(
            'UPDATE internships SET archived_at = ?, version = version + 1 WHERE id = ?',
            [$archivedAt, $id]
        );
    }

    public function counts(int $internshipId): array
    {
        $result = ['days_present' => 0, 'days_absent' => 0, 'days_excused' => 0, 'days_late' => 0];
        foreach ($this->db->all('SELECT status, COUNT(*) AS n FROM attendance WHERE internship_id = ? AND archived_at IS NULL GROUP BY status', [$internshipId]) as $row) {
            $result['days_' . $row['status']] = (int) $row['n'];
        }
        return $result;
    }

    public function owns(array $actor, array $internshipRow): bool
    {
        $uid = (int) ($actor['id'] ?? 0);
        return match ($actor['role'] ?? '') {
            'admin' => true,
            'teacher' => (int) $internshipRow['teacher_user_id'] === $uid,
            'student' => (int) $internshipRow['student_user_id'] === $uid,
            'workplace' => $this->hasOfficialLink((int) $internshipRow['workplace_id'], $uid),
            'guardian' => (int) $internshipRow['guardian_user_id'] === $uid,
            default => false,
        };
    }

    public function scoped(array $actor): array
    {
        $uid = (int) ($actor['id'] ?? 0);
        [$where, $args] = match ($actor['role'] ?? '') {
            'admin' => ['1=1', []],
            'teacher' => ['t.user_id = ?', [$uid]],
            'student' => ['s.user_id = ?', [$uid]],
            'workplace' => ['EXISTS(SELECT 1 FROM workplace_users wu WHERE wu.workplace_id = i.workplace_id AND wu.user_id = ?)', [$uid]],
            'guardian' => ['g.user_id = ?', [$uid]],
            default => ['1=0', []],
        };
        return $this->db->all(
            self::INTERNSHIP_SELECT . 'WHERE ' . $where . ' ORDER BY i.id DESC',
            $args
        );
    }

    public function findStudentByPhone(string $phone10, ?int $excludeStudentId = null): ?array
    {
        if ($phone10 === '') {
            return null;
        }
        if ($excludeStudentId !== null && $excludeStudentId > 0) {
            return $this->db->one(
                'SELECT id, user_id, school_id, full_name, student_no, phone FROM students WHERE phone = ? AND id != ? LIMIT 1',
                [$phone10, $excludeStudentId]
            );
        }
        return $this->db->one(
            'SELECT id, user_id, school_id, full_name, student_no, phone FROM students WHERE phone = ? LIMIT 1',
            [$phone10]
        );
    }

    public function findTeacherByPhone(string $phone10, ?int $excludeTeacherId = null): ?array
    {
        if ($phone10 === '') {
            return null;
        }
        if ($excludeTeacherId !== null && $excludeTeacherId > 0) {
            return $this->db->one(
                'SELECT id, user_id, school_id, full_name, phone FROM teachers WHERE phone = ? AND id != ? LIMIT 1',
                [$phone10, $excludeTeacherId]
            );
        }
        return $this->db->one(
            'SELECT id, user_id, school_id, full_name, phone FROM teachers WHERE phone = ? LIMIT 1',
            [$phone10]
        );
    }

    public function findStudentByNoInSchool(int $schoolId, string $studentNo, ?int $excludeStudentId = null): ?array
    {
        if ($excludeStudentId !== null && $excludeStudentId > 0) {
            return $this->db->one(
                'SELECT id, user_id, student_no FROM students WHERE school_id = ? AND student_no = ? AND id != ? LIMIT 1',
                [$schoolId, $studentNo, $excludeStudentId]
            );
        }
        return $this->db->one(
            'SELECT id, user_id, student_no FROM students WHERE school_id = ? AND student_no = ? LIMIT 1',
            [$schoolId, $studentNo]
        );
    }

    public function listAllTerms(?int $schoolId = null): array
    {
        if ($schoolId !== null && $schoolId > 0) {
            return $this->db->all(
                'SELECT tm.*, sch.name AS school_name FROM terms tm JOIN schools sch ON sch.id = tm.school_id WHERE tm.school_id = ? ORDER BY tm.is_current DESC, tm.start_date DESC, tm.id DESC',
                [$schoolId]
            );
        }
        return $this->db->all(
            'SELECT tm.*, sch.name AS school_name FROM terms tm JOIN schools sch ON sch.id = tm.school_id ORDER BY sch.name, tm.is_current DESC, tm.start_date DESC, tm.id DESC'
        );
    }
}
