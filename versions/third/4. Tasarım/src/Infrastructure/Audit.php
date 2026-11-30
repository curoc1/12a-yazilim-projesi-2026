<?php
declare(strict_types=1);

namespace STS\Infrastructure;

use STS\Automation\Automation;
use STS\Shared\Clock;

final class Audit
{
    private const ALLOWED = [
        'id', 'role', 'username', 'email', 'phone_login', 'active', 'archived', 'archived_at', 'state',
        'locked_until', 'full_name', 'student_no', 'phone', 'name', 'code', 'city', 'district', 'address',
        'sector', 'quota', 'start_date', 'end_date', 'is_current', 'ended_at', 'end_reason',
        'school_id', 'department_id', 'category_id', 'class_id', 'guardian_id', 'user_id',
        'student_id', 'teacher_id', 'workplace_id', 'term_id', 'internship_id', 'previous_internship_id',
        'date', 'status', 'note', 'week_start', 'body', 'feedback', 'reviewed_by',
        'kind', 'score', 'author_id', 'version', 'recorded_by', 'updated_at', 'created_at',
        'guardian_created',
        'recipient_email', 'mail_kind', 'mail_status', 'mail_sent_count', 'with_temp_credential',
        'error_summary', 'target_user_id', 'target_role', 'identifier', 'reason',
        'school_name', 'department_name', 'workplace_name', 'class_name', 'term_name',
        'result', 'row_count', 'filters',
    ];

    public function __construct(private Database $db, private Clock $clock, private ?Automation $automation = null) {}

    public function record(?int $actor, string $action, string $entity, int $id, array $before = [], array $after = []): void
    {
        $allowed = array_flip(self::ALLOWED);
        $clean = static function (array $data) use ($allowed): array {
            $safe = [];
            foreach ($data as $key => $value) {
                $k = (string) $key;
                if (!isset($allowed[$k]) || preg_match('/password|hash|token|csrf|secret|session/i', $k) === 1) {
                    continue;
                }
                if (is_scalar($value) || $value === null) {
                    $safe[$k] = $value;
                }
            }
            return $safe;
        };

        $auditId = $this->db->insert(
            'INSERT INTO audit_logs(actor_id, action, entity, entity_id, before_json, after_json, created_at) VALUES(?, ?, ?, ?, ?, ?, ?)',
            [
                $actor,
                $action,
                $entity,
                $id,
                json_encode($clean($before), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                json_encode($clean($after), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                $this->clock->now(),
            ]
        );
        $this->automation?->capture($auditId, $action, $id, $before, $after);
    }
}
