CREATE TABLE automation_rules (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    event TEXT NOT NULL,
    school_id INTEGER REFERENCES schools(id),
    recipient_roles TEXT NOT NULL,
    addresses TEXT NOT NULL,
    subject TEXT NOT NULL,
    message TEXT NOT NULL,
    enabled INTEGER NOT NULL DEFAULT 0 CHECK (enabled IN (0, 1)),
    version INTEGER NOT NULL DEFAULT 1,
    updated_at INTEGER NOT NULL,
    archived_at INTEGER
);
CREATE INDEX automation_matching_rules ON automation_rules(event, enabled);

CREATE TABLE automation_mail_queue (
    id INTEGER PRIMARY KEY,
    rule_id INTEGER NOT NULL REFERENCES automation_rules(id),
    rule_version INTEGER NOT NULL,
    audit_id INTEGER NOT NULL REFERENCES audit_logs(id),
    recipient TEXT NOT NULL,
    recipient_user_id INTEGER REFERENCES users(id),
    subject TEXT NOT NULL,
    body TEXT NOT NULL,
    state TEXT NOT NULL CHECK (state IN ('queued', 'sending', 'sent', 'failed', 'skipped', 'cancelled', 'unknown')),
    note TEXT NOT NULL DEFAULT '',
    created_at INTEGER NOT NULL,
    attempted_at INTEGER,
    UNIQUE (rule_id, audit_id, recipient)
);
CREATE INDEX automation_queue_pending ON automation_mail_queue(state, id);
CREATE INDEX automation_queue_limits ON automation_mail_queue(attempted_at);
