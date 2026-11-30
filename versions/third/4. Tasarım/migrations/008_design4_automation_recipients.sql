CREATE TABLE automation_rule_users (
    rule_id INTEGER NOT NULL REFERENCES automation_rules(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id),
    PRIMARY KEY (rule_id, user_id)
);

ALTER TABLE automation_mail_queue ADD COLUMN department_id INTEGER REFERENCES departments(id);
ALTER TABLE automation_mail_queue ADD COLUMN delivery_address TEXT;

-- Keep the delivery history, but retire outstanding jobs without an account.
UPDATE automation_mail_queue
SET state = CASE WHEN state = 'sending' THEN 'unknown' ELSE 'cancelled' END,
    retry_safe = 0, note = 'Serbest e-posta alıcıları kaldırıldı.'
WHERE recipient_user_id IS NULL AND state IN ('queued', 'failed', 'sending');

UPDATE automation_rules
SET enabled = 0, version = version + 1
WHERE addresses <> '' AND recipient_roles = '' AND enabled = 1;

UPDATE automation_rules SET addresses = '' WHERE addresses <> '';
