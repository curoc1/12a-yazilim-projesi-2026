ALTER TABLE automation_rules ADD COLUMN scope_type TEXT NOT NULL DEFAULT 'school'
    CHECK (scope_type IN ('school', 'department', 'class'));

CREATE TABLE automation_rule_groups (
    rule_id INTEGER NOT NULL REFERENCES automation_rules(id) ON DELETE CASCADE,
    department_id INTEGER REFERENCES departments(id) ON DELETE CASCADE,
    class_id INTEGER REFERENCES school_classes(id) ON DELETE CASCADE,
    CHECK ((department_id IS NULL) <> (class_id IS NULL)),
    UNIQUE (rule_id, department_id),
    UNIQUE (rule_id, class_id)
);
