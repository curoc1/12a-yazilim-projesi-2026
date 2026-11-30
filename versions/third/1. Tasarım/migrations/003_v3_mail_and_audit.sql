CREATE TABLE mail_logs (
    id INTEGER PRIMARY KEY,
    actor_id INTEGER REFERENCES users(id),
    target_user_id INTEGER NOT NULL REFERENCES users(id),
    target_role TEXT NOT NULL,
    recipient_email TEXT NOT NULL,
    kind TEXT NOT NULL CHECK(kind IN ('account_created', 'password_reset', 'resend_info', 'resend_with_reset', 'teacher_enrollment')),
    subject TEXT NOT NULL,
    included_password INTEGER NOT NULL DEFAULT 0 CHECK(included_password IN (0, 1)),
    status TEXT NOT NULL CHECK(status IN ('sent', 'failed', 'blocked')),
    error_summary TEXT NOT NULL DEFAULT '',
    created_at INTEGER NOT NULL
);

CREATE INDEX mail_logs_target_user ON mail_logs(target_user_id, created_at);
CREATE INDEX mail_logs_status ON mail_logs(status, created_at);
CREATE INDEX mail_logs_created ON mail_logs(created_at);

CREATE TRIGGER mail_logs_no_update BEFORE UPDATE ON mail_logs
BEGIN
    SELECT RAISE(ABORT, 'mail_logs is append-only');
END;

CREATE TRIGGER mail_logs_no_delete BEFORE DELETE ON mail_logs
BEGIN
    SELECT RAISE(ABORT, 'mail_logs is append-only');
END;

CREATE INDEX audit_action_created ON audit_logs(action, created_at);
CREATE INDEX audit_actor_created ON audit_logs(actor_id, created_at);
CREATE INDEX audit_created ON audit_logs(created_at);
