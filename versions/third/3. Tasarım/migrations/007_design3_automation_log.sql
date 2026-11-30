CREATE TABLE automation_rule_schools (
    rule_id INTEGER NOT NULL REFERENCES automation_rules(id) ON DELETE CASCADE,
    school_id INTEGER NOT NULL REFERENCES schools(id) ON DELETE CASCADE,
    PRIMARY KEY (rule_id, school_id)
);
ALTER TABLE automation_rules ADD COLUMN multiple_schools INTEGER NOT NULL DEFAULT 0 CHECK (multiple_schools IN (0,1));

ALTER TABLE automation_mail_queue ADD COLUMN event_type TEXT;
ALTER TABLE automation_mail_queue ADD COLUMN recipient_role TEXT;
ALTER TABLE automation_mail_queue ADD COLUMN workplace_id INTEGER REFERENCES workplaces(id);
ALTER TABLE automation_mail_queue ADD COLUMN retry_safe INTEGER NOT NULL DEFAULT 0 CHECK (retry_safe IN (0,1));
ALTER TABLE automation_mail_queue ADD COLUMN retry_count INTEGER NOT NULL DEFAULT 0;
-- The audit preserves the original event when a rule has been edited since delivery.
UPDATE automation_mail_queue
SET event_type = COALESCE(
    (SELECT CASE WHEN a.action='attendance_saved' AND r.event='attendance_absent' AND r.version=automation_mail_queue.rule_version
                 THEN 'attendance_absent' ELSE a.action END
     FROM audit_logs a JOIN automation_rules r ON r.id=automation_mail_queue.rule_id WHERE a.id=automation_mail_queue.audit_id),
    (SELECT event FROM automation_rules WHERE id=automation_mail_queue.rule_id)
);

CREATE TABLE automation_mail_attempts (
    id INTEGER PRIMARY KEY,
    queue_id INTEGER NOT NULL REFERENCES automation_mail_queue(id),
    attempted_at INTEGER NOT NULL
);
CREATE INDEX automation_attempt_time ON automation_mail_attempts(attempted_at);
INSERT INTO automation_mail_attempts(queue_id,attempted_at)
SELECT id,attempted_at FROM automation_mail_queue WHERE attempted_at IS NOT NULL;
CREATE INDEX automation_log_time ON automation_mail_queue(created_at);
