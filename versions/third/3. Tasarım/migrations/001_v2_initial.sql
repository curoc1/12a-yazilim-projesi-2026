CREATE TABLE roles (
    code TEXT PRIMARY KEY
);
INSERT INTO roles VALUES ('admin'), ('teacher'), ('workplace'), ('student'), ('guardian');

CREATE TABLE schools (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE,
    code TEXT NOT NULL DEFAULT '',
    city TEXT NOT NULL DEFAULT '',
    district TEXT NOT NULL DEFAULT '',
    address TEXT NOT NULL DEFAULT '',
    archived_at INTEGER,
    created_at INTEGER NOT NULL
);

CREATE TABLE departments (
    id INTEGER PRIMARY KEY,
    school_id INTEGER NOT NULL REFERENCES schools(id),
    name TEXT NOT NULL,
    code TEXT NOT NULL DEFAULT '',
    archived_at INTEGER,
    created_at INTEGER NOT NULL,
    UNIQUE(school_id, name)
);

CREATE TABLE class_categories (
    id INTEGER PRIMARY KEY,
    school_id INTEGER NOT NULL REFERENCES schools(id),
    name TEXT NOT NULL,
    archived_at INTEGER,
    created_at INTEGER NOT NULL,
    UNIQUE(school_id, name)
);

CREATE TABLE school_classes (
    id INTEGER PRIMARY KEY,
    department_id INTEGER NOT NULL REFERENCES departments(id),
    category_id INTEGER NOT NULL REFERENCES class_categories(id),
    name TEXT NOT NULL,
    archived_at INTEGER,
    created_at INTEGER NOT NULL,
    UNIQUE(department_id, category_id, name)
);

CREATE TABLE users (
    id INTEGER PRIMARY KEY,
    role TEXT NOT NULL REFERENCES roles(code),
    username TEXT NOT NULL COLLATE NOCASE UNIQUE,
    email TEXT COLLATE NOCASE UNIQUE,
    phone_login TEXT UNIQUE CHECK(
        phone_login IS NULL OR (
            length(phone_login) = 10
            AND substr(phone_login, 1, 1) = '5'
            AND phone_login NOT GLOB '*[^0-9]*'
        )
    ),
    password_hash TEXT NOT NULL,
    active INTEGER NOT NULL DEFAULT 1 CHECK(active IN (0, 1)),
    failed_attempts INTEGER NOT NULL DEFAULT 0 CHECK(failed_attempts >= 0),
    locked_until INTEGER,
    auth_version INTEGER NOT NULL DEFAULT 1,
    first_login_at INTEGER,
    last_login_at INTEGER,
    created_at INTEGER NOT NULL,
    updated_at INTEGER NOT NULL,
    archived_at INTEGER
);

CREATE TABLE guardians (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id),
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE CHECK(
        length(phone) = 10
        AND substr(phone, 1, 1) = '5'
        AND phone NOT GLOB '*[^0-9]*'
    )
);

CREATE TABLE students (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id),
    school_id INTEGER NOT NULL REFERENCES schools(id),
    department_id INTEGER NOT NULL REFERENCES departments(id),
    class_id INTEGER NOT NULL REFERENCES school_classes(id),
    guardian_id INTEGER NOT NULL REFERENCES guardians(id),
    full_name TEXT NOT NULL,
    student_no TEXT NOT NULL,
    phone TEXT NOT NULL DEFAULT '',
    UNIQUE(school_id, student_no)
);

CREATE TABLE teachers (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id),
    school_id INTEGER NOT NULL REFERENCES schools(id),
    department_id INTEGER REFERENCES departments(id),
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL DEFAULT ''
);

CREATE TABLE workplaces (
    id INTEGER PRIMARY KEY,
    school_id INTEGER NOT NULL REFERENCES schools(id),
    department_id INTEGER REFERENCES departments(id),
    name TEXT NOT NULL,
    sector TEXT NOT NULL DEFAULT '',
    phone TEXT NOT NULL DEFAULT '',
    address TEXT NOT NULL DEFAULT '',
    quota INTEGER NOT NULL DEFAULT 0 CHECK(quota >= 0),
    archived_at INTEGER
);

CREATE TABLE officials (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id),
    full_name TEXT NOT NULL,
    phone TEXT NOT NULL DEFAULT ''
);

CREATE TABLE workplace_users (
    workplace_id INTEGER NOT NULL REFERENCES workplaces(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    PRIMARY KEY(workplace_id, user_id)
);

CREATE TABLE terms (
    id INTEGER PRIMARY KEY,
    school_id INTEGER NOT NULL REFERENCES schools(id),
    name TEXT NOT NULL,
    start_date TEXT NOT NULL,
    end_date TEXT NOT NULL,
    is_current INTEGER NOT NULL DEFAULT 0 CHECK(is_current IN (0, 1)),
    archived_at INTEGER,
    UNIQUE(school_id, name),
    CHECK(start_date <= end_date)
);

CREATE TABLE internships (
    id INTEGER PRIMARY KEY,
    student_id INTEGER NOT NULL REFERENCES students(id),
    teacher_id INTEGER NOT NULL REFERENCES teachers(id),
    workplace_id INTEGER NOT NULL REFERENCES workplaces(id),
    term_id INTEGER NOT NULL REFERENCES terms(id),
    start_date TEXT NOT NULL,
    end_date TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'completed', 'transferred', 'cancelled')),
    ended_at TEXT,
    end_reason TEXT NOT NULL DEFAULT '',
    archived_at INTEGER,
    version INTEGER NOT NULL DEFAULT 1,
    CHECK(start_date <= end_date)
);

CREATE UNIQUE INDEX internship_one_active_per_term
    ON internships(student_id, term_id)
    WHERE status = 'active' AND archived_at IS NULL;

CREATE TABLE attendance (
    id INTEGER PRIMARY KEY,
    internship_id INTEGER NOT NULL REFERENCES internships(id),
    date TEXT NOT NULL,
    status TEXT NOT NULL CHECK(status IN ('present', 'absent', 'excused', 'late')),
    note TEXT NOT NULL DEFAULT '',
    recorded_by INTEGER NOT NULL REFERENCES users(id),
    updated_at INTEGER NOT NULL,
    archived_at INTEGER,
    version INTEGER NOT NULL DEFAULT 1,
    UNIQUE(internship_id, date)
);

CREATE TABLE weekly_reports (
    id INTEGER PRIMARY KEY,
    internship_id INTEGER NOT NULL REFERENCES internships(id),
    week_start TEXT NOT NULL,
    body TEXT NOT NULL,
    state TEXT NOT NULL DEFAULT 'draft' CHECK(state IN ('draft', 'submitted', 'correction_requested', 'approved')),
    feedback TEXT NOT NULL DEFAULT '',
    reviewed_by INTEGER REFERENCES users(id),
    updated_at INTEGER NOT NULL,
    archived_at INTEGER,
    version INTEGER NOT NULL DEFAULT 1,
    UNIQUE(internship_id, week_start)
);

CREATE TABLE teacher_visits (
    id INTEGER PRIMARY KEY,
    internship_id INTEGER NOT NULL REFERENCES internships(id),
    teacher_user_id INTEGER NOT NULL REFERENCES users(id),
    date TEXT NOT NULL,
    note TEXT NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE TABLE evaluations (
    id INTEGER PRIMARY KEY,
    internship_id INTEGER NOT NULL REFERENCES internships(id),
    kind TEXT NOT NULL CHECK(kind IN ('student', 'workplace', 'teacher')),
    author_id INTEGER NOT NULL REFERENCES users(id),
    score REAL NOT NULL CHECK(score >= 0 AND score <= 100),
    note TEXT NOT NULL DEFAULT '',
    date TEXT NOT NULL,
    updated_at INTEGER NOT NULL,
    version INTEGER NOT NULL DEFAULT 1,
    UNIQUE(internship_id, kind)
);

CREATE TABLE risk_reviews (
    id INTEGER PRIMARY KEY,
    internship_id INTEGER NOT NULL REFERENCES internships(id),
    reviewer_id INTEGER NOT NULL REFERENCES users(id),
    note TEXT NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE TABLE notifications (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    internship_id INTEGER NOT NULL REFERENCES internships(id),
    kind TEXT NOT NULL,
    message TEXT NOT NULL,
    created_at INTEGER NOT NULL,
    read_at INTEGER
);

CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY,
    actor_id INTEGER REFERENCES users(id),
    action TEXT NOT NULL,
    entity TEXT NOT NULL,
    entity_id INTEGER NOT NULL,
    before_json TEXT NOT NULL,
    after_json TEXT NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE INDEX departments_school ON departments(school_id);
CREATE INDEX class_categories_school ON class_categories(school_id);
CREATE INDEX school_classes_department ON school_classes(department_id);
CREATE INDEX school_classes_category ON school_classes(category_id);
CREATE INDEX students_school ON students(school_id);
CREATE INDEX students_department ON students(department_id);
CREATE INDEX students_class ON students(class_id);
CREATE INDEX students_guardian ON students(guardian_id);
CREATE INDEX teachers_school ON teachers(school_id);
CREATE INDEX teachers_department ON teachers(department_id);
CREATE INDEX workplaces_school ON workplaces(school_id);
CREATE INDEX workplaces_department ON workplaces(department_id);
CREATE INDEX terms_school ON terms(school_id);
CREATE INDEX official_user ON workplace_users(user_id);
CREATE INDEX internship_student_status ON internships(student_id, status);
CREATE INDEX internship_teacher ON internships(teacher_id);
CREATE INDEX internship_workplace ON internships(workplace_id);
CREATE INDEX internship_term ON internships(term_id);
CREATE INDEX notification_recipient ON notifications(user_id, read_at);
CREATE INDEX audit_entity ON audit_logs(entity, entity_id);
CREATE INDEX attendance_dates ON attendance(date);
CREATE INDEX weekly_internship ON weekly_reports(internship_id, state);
CREATE INDEX visits_internship ON teacher_visits(internship_id, date);
CREATE INDEX evaluations_date ON evaluations(date);
CREATE INDEX risk_internship ON risk_reviews(internship_id);

CREATE TRIGGER student_role BEFORE INSERT ON students
WHEN (SELECT role FROM users WHERE id = NEW.user_id) != 'student'
BEGIN
    SELECT RAISE(ABORT, 'invalid profile role');
END;

CREATE TRIGGER teacher_role BEFORE INSERT ON teachers
WHEN (SELECT role FROM users WHERE id = NEW.user_id) != 'teacher'
BEGIN
    SELECT RAISE(ABORT, 'invalid profile role');
END;

CREATE TRIGGER guardian_role BEFORE INSERT ON guardians
WHEN (SELECT role FROM users WHERE id = NEW.user_id) != 'guardian'
BEGIN
    SELECT RAISE(ABORT, 'invalid profile role');
END;

CREATE TRIGGER official_role BEFORE INSERT ON officials
WHEN (SELECT role FROM users WHERE id = NEW.user_id) != 'workplace'
BEGIN
    SELECT RAISE(ABORT, 'invalid profile role');
END;

CREATE TRIGGER linked_official_role BEFORE INSERT ON workplace_users
WHEN (SELECT role FROM users WHERE id = NEW.user_id) != 'workplace'
BEGIN
    SELECT RAISE(ABORT, 'invalid official role');
END;
