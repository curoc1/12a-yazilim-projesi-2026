<?php
declare(strict_types=1);

namespace STS\Automation;

use STS\Domain\{Problem, Validate};
use STS\Infrastructure\{Audit, Config, Database, GmailSmtp, SmtpDeliveryUncertain};
use STS\Shared\Clock;

final class Automation
{
    public const EVENTS = [
        'student_created' => ['Öğrenci kaydedildi', ['student', 'department_teachers', 'admin']],
        'teacher_created' => ['Öğretmen kaydedildi', ['teacher', 'department_teachers', 'admin']],
        'internship_assigned' => ['Staj yeri atandı', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
        'internship_transferred' => ['Staj yeri değişti', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
        'attendance_saved' => ['Yoklama kaydı güncellendi', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
        'attendance_absent' => ['Öğrenci gelmedi olarak işaretlendi', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
        'weekly_submit' => ['Haftalık rapor incelemeye gönderildi', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
        'weekly_approve' => ['Haftalık rapor onaylandı', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
        'weekly_correction' => ['Haftalık rapora düzeltme istendi', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
        'evaluation_saved' => ['Staj değerlendirmesi kaydedildi', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
        'visit_created' => ['Öğretmen ziyareti kaydedildi', ['student', 'teacher', 'department_teachers', 'workplace', 'admin']],
    ];

    public const ROLES = [
        'student' => ['İlgili öğrenci', 'Olayın gerçekleştiği öğrenci hesabı.'],
        'teacher' => ['İlgili öğretmen', 'Kaydedilen veya ilgili staja atanmış öğretmen.'],
        'department_teachers' => ['İlgili alanın tüm öğretmenleri', 'Olayın gerçekleştiği alandaki, e-postası kayıtlı etkin öğretmenler.'],
        'workplace' => ['İlgili işletme', 'Stajın işletmesine bağlı etkin yetkili hesapları.'],
        'admin' => ['Okul yöneticileri', 'Sistemdeki etkin yönetici hesapları. Yöneticiler tüm okulları yönetir.'],
    ];
    public const PERSON_ROLES = ['admin' => 'Yönetici', 'teacher' => 'Öğretmen', 'workplace' => 'İşletme yetkilisi'];

    public const STATES = [
        'queued' => ['Sırada', 'info'], 'sending' => ['Gönderiliyor', 'info'], 'sent' => ['Gönderildi', 'success'],
        'failed' => ['Başarısız', 'danger'], 'cancelled' => ['İptal edildi', 'neutral'], 'skipped' => ['Alıcı yok', 'warning'],
        'unknown' => ['Sonuç belirsiz', 'warning'],
    ];
    private const HOURLY_LIMIT = 30;
    private readonly Audit $audit;

    public function __construct(private Database $db, private Clock $clock)
    {
        $this->audit = new Audit($db, $clock);
    }

    public function rules(): array
    {
        $rules = $this->db->all(
            "SELECT r.*, s.name AS school_name,
                (SELECT group_concat(COALESCE(d.name, cd.name || ' / ' || c.name), ', ')
                 FROM automation_rule_groups g
                 LEFT JOIN departments d ON d.id = g.department_id
                 LEFT JOIN school_classes c ON c.id = g.class_id
                 LEFT JOIN departments cd ON cd.id = c.department_id
                 WHERE g.rule_id = r.id) AS group_names,
                (SELECT group_concat(ms.name, ', ') FROM automation_rule_schools rs
                 JOIN schools ms ON ms.id=rs.school_id WHERE rs.rule_id=r.id) AS school_names
             FROM automation_rules r LEFT JOIN schools s ON s.id = r.school_id
             WHERE r.archived_at IS NULL ORDER BY r.id DESC"
        );
        $peopleByRule = [];
        foreach ($this->db->all(
            'SELECT ru.rule_id, COALESCE(t.full_name, o.full_name, u.username) AS name
             FROM automation_rule_users ru JOIN automation_rules r ON r.id=ru.rule_id
             JOIN users u ON u.id=ru.user_id
             LEFT JOIN teachers t ON t.user_id=u.id LEFT JOIN officials o ON o.user_id=u.id
             WHERE r.archived_at IS NULL ORDER BY name, u.id'
        ) as $person) {
            $peopleByRule[$person['rule_id']][] = $person['name'];
        }
        foreach ($rules as &$rule) {
            $rule['recipient_names'] = $peopleByRule[$rule['id']] ?? [];
        }
        return $rules;
    }

    public function rule(int $id): array
    {
        return $this->db->one('SELECT * FROM automation_rules WHERE id = ?', [$id])
            ?? throw new Problem('Kural bulunamadı.', 404);
    }

    public function history(int $limit = 30): array
    {
        return $this->db->all(
            'SELECT q.id, COALESCE(q.delivery_address,q.recipient) AS recipient, q.subject, q.state, q.created_at, q.attempted_at, r.name AS rule_name
             FROM automation_mail_queue q JOIN automation_rules r ON r.id=q.rule_id ORDER BY q.id DESC LIMIT ?',
            [$limit]
        );
    }

    public function logRules(): array
    {
        return $this->db->all('SELECT id,name,archived_at FROM automation_rules ORDER BY name,id');
    }

    public function logs(array $input): array
    {
        $filters = [];
        $conditions = [];
        $args = [];
        foreach (['rule' => 'q.rule_id', 'event' => 'q.event_type', 'state' => 'q.state'] as $key => $column) {
            $value = Validate::text($input[$key] ?? '', 'Günlük filtresi', 64, false);
            if ($value === '') continue;
            if (($key === 'event' && !isset(self::EVENTS[$value])) || ($key === 'state' && !isset(self::STATES[$value]))) {
                throw new Problem('Geçersiz günlük filtresi.');
            }
            $filters[$key] = $value;
            $conditions[] = $column . ' = ?';
            $args[] = $key === 'rule' ? Validate::id($value) : $value;
        }

        $timezone = new \DateTimeZone('Europe/Istanbul');
        foreach (['from' => '>=', 'to' => '<'] as $key => $operator) {
            if (($input[$key] ?? '') === '') continue;
            $filters[$key] = Validate::date($input[$key]);
            $date = new \DateTimeImmutable($filters[$key], $timezone);
            $conditions[] = 'q.created_at ' . $operator . ' ?';
            $args[] = ($key === 'to' ? $date->modify('+1 day') : $date)->getTimestamp();
        }
        if (isset($filters['from'], $filters['to']) && $filters['from'] > $filters['to']) {
            throw new Problem('Başlangıç tarihi bitiş tarihinden sonra olamaz.');
        }
        $search = Validate::text($input['q'] ?? '', 'Arama', 150, false);
        if ($search !== '') {
            $filters['q'] = $search;
            $conditions[] = '(instr(lower(COALESCE(q.delivery_address,q.recipient)), lower(?)) > 0 OR instr(lower(q.subject), lower(?)) > 0)';
            array_push($args, $search, $search);
        }
        $size = $input['per_page'] ?? '50';
        $perPage = in_array($size, ['20', '50', '100'], true) ? (int) $size : 50;
        $filters['per_page'] = $perPage === 50 ? '' : $perPage;
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $counts = $this->db->all('SELECT q.state,COUNT(*) AS n FROM automation_mail_queue q' . $where . ' GROUP BY q.state', $args);
        $summary = array_column($counts, 'n', 'state');
        $total = array_sum($summary);
        $pages = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var($input['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = max(1, min($pages, (int) $requestedPage));
        $rows = $this->db->all(
            "SELECT q.id,COALESCE(q.delivery_address,q.recipient) AS recipient,q.subject,q.state,q.note,q.event_type,q.created_at,q.attempted_at,q.retry_count,r.name AS rule_name,
                (q.state='failed' AND q.retry_safe=1 AND q.recipient_user_id IS NOT NULL AND r.enabled=1 AND r.archived_at IS NULL AND r.version=q.rule_version) AS can_retry
             FROM automation_mail_queue q JOIN automation_rules r ON r.id=q.rule_id" . $where . ' ORDER BY q.id DESC LIMIT ? OFFSET ?',
            [...$args, $perPage, ($page - 1) * $perPage]
        );
        return compact('filters', 'rows', 'summary', 'total', 'pages', 'page', 'perPage')
            + ['hourly' => $this->hourlyAttempts($this->clock->now()), 'quota' => self::HOURLY_LIMIT];
    }

    private function hourlyAttempts(int $now): int
    {
        return (int) $this->db->one('SELECT COUNT(*) AS n FROM automation_mail_attempts WHERE attempted_at > ?', [$now - 3600])['n'];
    }

    public function retry(int $id, int $actor): void
    {
        $this->db->transaction(function () use ($id, $actor): void {
            $job = $this->db->one('SELECT * FROM automation_mail_queue WHERE id=?', [$id])
                ?? throw new Problem('Gönderim kaydı bulunamadı.', 404);
            $rule = $this->rule((int) $job['rule_id']);
            if ($job['state'] !== 'failed' || !$job['retry_safe'] || $this->canDeliver($job, $rule) === null) {
                throw new Problem('Bu kayıt yeniden denenemiyor. Kuralı, alıcıyı ve gönderim sonucunu kontrol edin.', 409);
            }
            $this->db->execute(
                "UPDATE automation_mail_queue SET state='queued',note='',retry_safe=0,retry_count=retry_count+1 WHERE id=?", [$id]
            );
            $this->audit->record($actor, 'automation_retry_queued', 'automation_delivery', $id, ['state' => 'failed'], ['state' => 'queued']);
        });
    }

    public function scopeOptions(?int $school = null): array
    {
        $filter = $school === null ? '' : ' AND d.school_id = ?';
        $args = $school === null ? [] : [$school];
        return [
            'department' => $this->db->all(
                'SELECT d.id, d.school_id, d.name FROM departments d JOIN schools s ON s.id=d.school_id
                 WHERE d.archived_at IS NULL AND s.archived_at IS NULL' . $filter . ' ORDER BY d.name, d.id',
                $args
            ),
            'class' => $this->db->all(
                "SELECT c.id, d.school_id, d.name || ' / ' || c.name AS name
                 FROM school_classes c JOIN departments d ON d.id=c.department_id
                 JOIN schools s ON s.id=d.school_id JOIN class_categories cat ON cat.id=c.category_id
                 WHERE c.archived_at IS NULL AND d.archived_at IS NULL AND s.archived_at IS NULL AND cat.archived_at IS NULL"
                . $filter . ' ORDER BY d.name, c.name, c.id',
                $args
            ),
        ];
    }

    public function schoolIds(int $id): array
    {
        return array_column($this->db->all('SELECT school_id FROM automation_rule_schools WHERE rule_id = ? ORDER BY school_id', [$id]), 'school_id');
    }

    public function scopeIds(int $id): array
    {
        return array_column($this->db->all(
            'SELECT COALESCE(department_id, class_id) AS id FROM automation_rule_groups WHERE rule_id = ?', [$id]
        ), 'id');
    }

    public function selectedUserIds(int $ruleId): array
    {
        return array_column($this->db->all(
            'SELECT user_id FROM automation_rule_users WHERE rule_id=? ORDER BY user_id', [$ruleId]
        ), 'user_id');
    }

    public function recipientPeople(?int $ruleId = null, ?int $userId = null): array
    {
        $args = [];
        $join = '';
        if ($ruleId !== null) {
            $join = ' JOIN automation_rule_users ru ON ru.user_id=u.id AND ru.rule_id=?';
            $args[] = $ruleId;
        }
        $filter = '';
        if ($userId !== null) {
            $filter = ' AND u.id=?';
            $args[] = $userId;
        }

        return $this->db->all(
            "WITH affiliations AS (
                SELECT t.user_id,t.school_id,d.name AS department FROM teachers t
                JOIN schools s ON s.id=t.school_id AND s.archived_at IS NULL
                LEFT JOIN departments d ON d.id=t.department_id AND d.archived_at IS NULL
                UNION
                SELECT wu.user_id,w.school_id,d.name FROM workplace_users wu
                JOIN workplaces w ON w.id=wu.workplace_id AND w.archived_at IS NULL
                JOIN schools s ON s.id=w.school_id AND s.archived_at IS NULL
                LEFT JOIN departments d ON d.id=w.department_id AND d.archived_at IS NULL
             )
             SELECT u.id,u.role,u.email,COALESCE(t.full_name,o.full_name,u.username) AS name,
                group_concat(DISTINCT a.school_id) AS school_ids,group_concat(DISTINCT a.department) AS departments
             FROM users u" . $join . "
             LEFT JOIN teachers t ON t.user_id=u.id LEFT JOIN officials o ON o.user_id=u.id
             LEFT JOIN affiliations a ON a.user_id=u.id
             WHERE u.role IN ('admin','teacher','workplace') AND u.active=1 AND u.archived_at IS NULL"
             . $filter . ' GROUP BY u.id ORDER BY name COLLATE NOCASE,u.id',
            $args
        );
    }

    private function personInSchools(array $person, array $schools): bool
    {
        return $schools === [] || $person['role'] === 'admin'
            || array_intersect($schools, explode(',', (string) $person['school_ids'])) !== [];
    }

    private function ruleSchools(array $rule): array
    {
        return $rule['multiple_schools'] ? $this->schoolIds((int) $rule['id'])
            : ($rule['school_id'] === null ? [] : [(int) $rule['school_id']]);
    }

    public function save(?int $id, array $input, ?int $actor = null): int
    {
        $name = Validate::text($input['name'] ?? '', 'Kural adı', 120);
        $event = Validate::text($input['event'] ?? '', 'Olay', 60);
        if (!isset(self::EVENTS[$event])) {
            throw new Problem('Listeden bir olay seçin.');
        }
        $multiple = ($input['scope_type'] ?? '') === 'schools';
        $school = $multiple || ($input['school_id'] ?? '') === '' ? null : Validate::id($input['school_id']);
        if ($school !== null && $this->db->one('SELECT id FROM schools WHERE id = ? AND archived_at IS NULL', [$school]) === null) {
            throw new Problem('Aktif bir okul seçin.');
        }
        $roles = [];
        foreach (self::EVENTS[$event][1] as $role) {
            if (($input['to_' . $role] ?? '') === '1') $roles[] = $role;
        }
        if (array_key_exists('addresses', $input)) {
            throw new Problem('E-posta alıcılarını kayıtlı kişiler listesinden seçin.');
        }
        $selection = array_key_exists('recipient_user_ids', $input) ? $input['recipient_user_ids'] : [];
        if (!is_array($selection) || !array_is_list($selection)) {
            throw new Problem('Kayıtlı kişi seçimi geçersiz.');
        }
        $userIds = [];
        foreach ($selection as $value) {
            if (!is_int($value) && !is_string($value)) {
                throw new Problem('Kayıtlı kişi seçimi geçersiz.');
            }
            $userIds[Validate::id($value)] = true;
        }
        $userIds = array_keys($userIds);
        if (!$userIds && !$roles) {
            throw new Problem('En az bir otomatik rol veya kayıtlı kişi seçin.');
        }
        $subject = Validate::text($input['subject'] ?? '', 'E-posta konusu', 150, false);
        if (preg_match('/[\r\n]/', $subject)) {
            throw new Problem('E-posta konusu tek satır olmalıdır.');
        }
        $message = Validate::text($input['message'] ?? '', 'E-posta metni', 2000, false);
        $scope = $multiple ? 'school' : ($input['scope_type'] ?? 'school');
        if (!in_array($scope, ['school', 'department', 'class'], true)) {
            throw new Problem('Listeden bir kapsam seçin.');
        }
        $values = [$name, $event, $school, $scope, (int) $multiple, implode(',', $roles), '', $subject, $message, $this->clock->now()];
        return $this->db->transaction(function () use ($id, $values, $scope, $school, $event, $input, $multiple, $actor, $userIds): int {
            $groups = $this->validateGroups($scope, $school, $event, $input);
            $schools = $multiple ? $this->validateSchools($input['school_ids'] ?? null) : [];
            if ($userIds !== []) {
                $recipientSchools = $school === null ? $schools : [$school];
                $people = array_column($this->recipientPeople(), null, 'id');
                foreach ($userIds as $userId) {
                    $person = $people[$userId] ?? null;
                    if ($person === null || !$this->personInSchools($person, $recipientSchools)
                        || !GmailSmtp::acceptsRecipient(trim((string) $person['email']))) {
                        throw new Problem('Seçilen kişiler etkin, e-postası kayıtlı ve kuralın okul kapsamına uygun olmalıdır.');
                    }
                }
            }
            $creating = $id === null;
            if ($id === null) {
                if ((int) $this->db->one('SELECT COUNT(*) AS n FROM automation_rules WHERE archived_at IS NULL')['n'] >= 30) {
                    throw new Problem('En fazla 30 otomasyon kuralı kaydedilebilir.');
                }
                $id = $this->db->insert(
                    'INSERT INTO automation_rules(name,event,school_id,scope_type,multiple_schools,recipient_roles,addresses,subject,message,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?)',
                    $values
                );
            } else {
                $rule = $this->rule($id);
                if ($rule['archived_at'] !== null) throw new Problem('Bu kural arşivlenmiş.', 404);
                $this->db->execute(
                    'UPDATE automation_rules SET name=?,event=?,school_id=?,scope_type=?,multiple_schools=?,recipient_roles=?,addresses=?,subject=?,message=?,updated_at=?,enabled=0,version=version+1 WHERE id=?',
                    [...$values, $id]
                );
                $this->db->execute('DELETE FROM automation_rule_groups WHERE rule_id = ?', [$id]);
                $this->db->execute('DELETE FROM automation_rule_schools WHERE rule_id = ?', [$id]);
                $this->db->execute('DELETE FROM automation_rule_users WHERE rule_id=?', [$id]);
                $this->cancelQueued($id);
            }
            foreach ($userIds as $userId) {
                $this->db->execute('INSERT INTO automation_rule_users(rule_id,user_id) VALUES(?,?)', [$id, $userId]);
            }
            foreach ($groups as $group) {
                $this->db->execute(
                    'INSERT INTO automation_rule_groups(rule_id,department_id,class_id) VALUES(?,?,?)',
                    [$id, $scope === 'department' ? $group : null, $scope === 'class' ? $group : null]
                );
            }
            foreach ($schools as $selectedSchool) {
                $this->db->execute('INSERT INTO automation_rule_schools(rule_id,school_id) VALUES(?,?)', [$id, $selectedSchool]);
            }
            if ($actor !== null) {
                $this->audit->record($actor, 'automation_rule_saved', 'automation_rule', $id, [], ['status' => $creating ? 'created' : 'updated']);
            }
            return $id;
        });
    }

    private function validateSchools(mixed $raw): array
    {
        if (!is_array($raw) || $raw === []) {
            throw new Problem('En az bir okul seçin.');
        }
        $ids = array_values(array_unique(array_map(Validate::id(...), $raw)));
        $available = array_column($this->db->all('SELECT id FROM schools WHERE archived_at IS NULL'), 'id');
        if (array_diff($ids, $available)) {
            throw new Problem('Yalnızca etkin okulları seçin.');
        }
        return $ids;
    }

    private function validateGroups(string $scope, ?int $school, string $event, array $input): array
    {
        if ($scope === 'school') {
            return [];
        }
        if ($school === null) {
            throw new Problem('Alan veya sınıf seçmek için önce okul seçin.');
        }
        if ($scope === 'class' && $event === 'teacher_created') {
            throw new Problem('Öğretmen kaydı için okulun tamamını veya alanları seçin.');
        }
        $raw = $input[$scope . '_ids'] ?? [];
        if (!is_array($raw) || $raw === []) {
            throw new Problem('Kuralın çalışacağı en az bir alan veya sınıf seçin.');
        }
        $ids = array_values(array_unique(array_map(Validate::id(...), $raw)));
        $available = array_column($this->scopeOptions($school)[$scope], 'id');
        if (array_diff($ids, $available) !== []) {
            throw new Problem('Seçtiğiniz gruplar bu okuldaki aktif alan veya sınıflardan olmalıdır.');
        }
        return $ids;
    }

    public function setEnabled(int $id, bool $enabled, ?int $actor = null): void
    {
        $this->db->transaction(function () use ($id, $enabled, $actor): void {
            $rule = $this->rule($id);
            if ($rule['archived_at'] !== null) throw new Problem('Bu kural arşivlenmiş.', 404);
            if ((bool) $rule['enabled'] === $enabled) return;
            if ($enabled && $rule['recipient_roles'] === '' && $this->selectedUserIds($id) === []) {
                throw new Problem('Etkinleştirmeden önce kuralı düzenleyip bir alıcı seçin.');
            }
            $this->db->execute(
                'UPDATE automation_rules SET enabled=?,version=version+1,updated_at=? WHERE id=?',
                [(int) $enabled, $this->clock->now(), $id]
            );
            $this->cancelQueued($id);
            if ($actor !== null) {
                $this->audit->record($actor, $enabled ? 'automation_rule_enabled' : 'automation_rule_paused', 'automation_rule', $id);
            }
        });
    }

    public function archive(int $id, ?int $actor = null): void
    {
        $this->db->transaction(function () use ($id, $actor): void {
            if ($this->rule($id)['archived_at'] !== null) return;
            $this->db->execute(
                'UPDATE automation_rules SET enabled=0, archived_at=?, version=version+1 WHERE id=? AND archived_at IS NULL',
                [$this->clock->now(), $id]
            );
            $this->cancelQueued($id);
            if ($actor !== null) {
                $this->audit->record($actor, 'automation_rule_archived', 'automation_rule', $id);
            }
        });
    }

    private function cancelQueued(int $id): void
    {
        $this->db->execute("UPDATE automation_mail_queue SET state='cancelled',note='Kural durduruldu veya değiştirildi.' WHERE rule_id=? AND state='queued'", [$id]);
    }

    /** Called with a just-written audit event, inside the business transaction. */
    public function capture(int $auditId, string $action, int $entityId, array $before, array $after): void
    {
        if (!isset(self::EVENTS[$action])) return;
        $events = [$action];
        if ($action === 'attendance_saved' && ($after['status'] ?? '') === 'absent' && ($before['status'] ?? '') !== 'absent') {
            $events[] = 'attendance_absent';
        }
        $slots = implode(',', array_fill(0, count($events), '?'));
        $rules = $this->db->all("SELECT * FROM automation_rules WHERE enabled=1 AND event IN ($slots)", $events);
        if (!$rules) return;
        $context = $this->eventContext($action, $entityId);
        if ($context === null) return;

        foreach ($rules as $rule) {
            if ($rule['school_id'] !== null && (int) $rule['school_id'] !== (int) $context['school_id']) continue;
            if ($rule['multiple_schools'] && $this->db->one(
                'SELECT 1 FROM automation_rule_schools WHERE rule_id=? AND school_id=?', [$rule['id'], $context['school_id']]
            ) === null) continue;
            if ($rule['scope_type'] !== 'school' && $this->db->one(
                'SELECT 1 FROM automation_rule_groups WHERE rule_id = ? AND (department_id = ? OR class_id = ?)',
                [$rule['id'], $context['department_id'] ?? null, $context['class_id'] ?? null]
            ) === null) continue;
            $recipients = [];
            $schools = $this->ruleSchools($rule);
            foreach ($this->recipientPeople((int) $rule['id']) as $person) {
                $email = strtolower(trim((string) $person['email']));
                if ($this->personInSchools($person, $schools) && GmailSmtp::acceptsRecipient($email)) {
                    $recipients[$email] = [$person['id'], 'fixed'];
                }
            }
            foreach (explode(',', $rule['recipient_roles']) as $role) {
                foreach ($this->roleRecipients($role, $context) as $user) {
                    $email = strtolower(trim((string) ($user['email'] ?? '')));
                    if (GmailSmtp::acceptsRecipient($email)) {
                        $recipients[$email] ??= [$user['id'], $role];
                    }
                }
            }
            $label = self::EVENTS[$rule['event']][0];
            $subject = $rule['subject'] ?: 'Staj Takip Sistemi · ' . $label;
            // Only the event type, school and time are included. Names, grades and passwords are omitted.
            $body = "Merhaba,\n\nOlay: {$label}\nOkul: {$context['school_name']}\n"
                . 'Zaman: ' . $this->localTime($this->clock->now()) . "\n";
            if ($rule['message'] !== '') $body .= "\n" . $rule['message'] . "\n";
            $body .= "\nStaj Takip Sistemi: " . Config::accountLoginUrl() . "\n"
                . 'Bu e-posta okul yöneticinizin tanımladığı otomasyon kuralıyla gönderildi.';
            $state = $recipients ? 'queued' : 'skipped';
            $note = $recipients ? '' : 'Olaydaki seçili kişilerin geçerli e-posta adresi bulunamadı.';
            foreach ($recipients ?: ['' => [null, null]] as $address => [$userId, $role]) {
                $this->db->execute(
                    'INSERT OR IGNORE INTO automation_mail_queue(rule_id,rule_version,audit_id,recipient,recipient_user_id,subject,body,state,note,created_at,event_type,recipient_role,workplace_id,department_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$rule['id'], $rule['version'], $auditId, $address, $userId, $subject, $body, $state, $note, $this->clock->now(), $rule['event'], $role, $role === 'workplace' ? $context['workplace_id'] : null, $role === 'department_teachers' ? $context['department_id'] : null]
                );
            }
        }
    }

    private function eventContext(string $action, int $id): ?array
    {
        if ($action === 'student_created') {
            return $this->db->one(
                'SELECT s.school_id,s.class_id,c.department_id,s.user_id AS student_user_id,sch.name AS school_name
                 FROM students s JOIN school_classes c ON c.id=s.class_id JOIN schools sch ON sch.id=s.school_id WHERE s.id=?', [$id]
            );
        }
        if ($action === 'teacher_created') {
            return $this->db->one('SELECT t.school_id,t.department_id,t.user_id AS teacher_user_id,sch.name AS school_name FROM teachers t JOIN schools sch ON sch.id=t.school_id WHERE t.id=?', [$id]);
        }
        // Identifiers below are selected from fixed event types, never from form inputs.
        $source = match ($action) {
            'attendance_saved' => 'SELECT internship_id FROM attendance WHERE id=?',
            'weekly_submit', 'weekly_approve', 'weekly_correction' => 'SELECT internship_id FROM weekly_reports WHERE id=?',
            'visit_created' => 'SELECT internship_id FROM teacher_visits WHERE id=?',
            'evaluation_saved' => 'SELECT internship_id FROM evaluations WHERE id=?',
            default => 'SELECT id FROM internships WHERE id=?',
        };
        return $this->db->one(
            'SELECT s.school_id,s.class_id,c.department_id,i.workplace_id,s.user_id AS student_user_id,t.user_id AS teacher_user_id,sch.name AS school_name
             FROM internships i JOIN students s ON s.id=i.student_id JOIN teachers t ON t.id=i.teacher_id
             JOIN school_classes c ON c.id=s.class_id JOIN terms tm ON tm.id=i.term_id JOIN schools sch ON sch.id=tm.school_id
             WHERE i.id=(' . $source . ')',
            [$id]
        );
    }

    private function roleRecipients(string $role, array $context): array
    {
        return match ($role) {
            'admin' => $this->db->all("SELECT id,email FROM users WHERE role='admin' AND active=1 AND archived_at IS NULL ORDER BY id"),
            'department_teachers' => $this->db->all(
                "SELECT u.id,u.email FROM teachers t JOIN users u ON u.id=t.user_id
                 JOIN departments d ON d.id=t.department_id AND d.school_id=t.school_id AND d.archived_at IS NULL
                 WHERE t.department_id=? AND u.role='teacher' AND u.active=1 AND u.archived_at IS NULL ORDER BY u.id",
                [$context['department_id'] ?? null]
            ),
            'workplace' => $this->db->all(
                "SELECT u.id,u.email FROM workplace_users w JOIN users u ON u.id=w.user_id
                 JOIN workplaces wp ON wp.id=w.workplace_id
                 WHERE w.workplace_id=? AND wp.archived_at IS NULL AND u.role='workplace' AND u.active=1 AND u.archived_at IS NULL ORDER BY u.id",
                [$context['workplace_id'] ?? null]
            ),
            'student', 'teacher' => $this->db->all(
                'SELECT id,email FROM users WHERE id=? AND role=? AND active=1 AND archived_at IS NULL',
                [$context[$role . '_user_id'] ?? null, $role]
            ),
            default => [],
        };
    }

    private function canDeliver(array $job, array $rule): ?string
    {
        if (!$rule['enabled'] || $rule['archived_at'] !== null || (int) $rule['version'] !== (int) $job['rule_version']
            || $job['recipient_user_id'] === null) {
            return null;
        }
        $userId = (int) $job['recipient_user_id'];
        $role = $job['recipient_role'];
        if ($role === 'fixed') {
            $person = $this->recipientPeople((int) $rule['id'], $userId)[0] ?? null;
            if ($person === null || !$this->personInSchools($person, $this->ruleSchools($rule))) return null;
        } else {
            if (!in_array($role, explode(',', $rule['recipient_roles']), true)) return null;
            $userRole = $role === 'department_teachers' ? 'teacher' : $role;
            $person = $this->db->one('SELECT email FROM users WHERE id=? AND role=? AND active=1 AND archived_at IS NULL', [$userId, $userRole]);
            if ($role === 'workplace' && $this->db->one(
                'SELECT 1 FROM workplace_users w JOIN workplaces wp ON wp.id=w.workplace_id
                 WHERE w.workplace_id=? AND w.user_id=? AND wp.archived_at IS NULL', [$job['workplace_id'], $userId]
            ) === null) return null;
            if ($role === 'department_teachers' && $this->db->one(
                'SELECT 1 FROM teachers t JOIN departments d ON d.id=t.department_id AND d.school_id=t.school_id
                 WHERE t.user_id=? AND t.department_id=? AND d.archived_at IS NULL', [$userId, $job['department_id']]
            ) === null) return null;
        }
        $email = strtolower(trim((string) ($person['email'] ?? '')));
        return GmailSmtp::acceptsRecipient($email) ? $email : null;
    }

    private function localTime(int $timestamp): string
    {
        return (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone('Europe/Istanbul'))->format('d.m.Y H:i');
    }

    /** No network I/O is performed inside a database write transaction. */
    public function dispatch(callable $send, int $limit = 5): array
    {
        $counts = ['sent' => 0, 'failed' => 0, 'cancelled' => 0];
        $this->db->execute("UPDATE automation_mail_queue SET state='unknown',note='Gönderim sonucu doğrulanamadı.' WHERE state='sending' AND attempted_at<?", [$this->clock->now() - 900]);
        for ($index = 0; $index < $limit; $index++) {
            $job = $this->db->transaction(function (): ?array {
                $now = $this->clock->now();
                if ($this->hourlyAttempts($now) >= self::HOURLY_LIMIT) return null;
                $job = $this->db->one("SELECT * FROM automation_mail_queue WHERE state='queued' ORDER BY id LIMIT 1");
                if ($job === null) return null;
                $address = $this->canDeliver($job, $this->rule((int) $job['rule_id']));
                if ($address === null) {
                    $this->db->execute(
                        "UPDATE automation_mail_queue SET state='cancelled',note='Kural veya alıcı artık geçerli değil.' WHERE id=?",
                        [$job['id']]
                    );
                    return $job + ['cancelled' => true];
                }
                $this->db->execute(
                    "UPDATE automation_mail_queue SET state='sending',attempted_at=?,delivery_address=? WHERE id=?",
                    [$now, $address, $job['id']]
                );
                $this->db->execute('INSERT INTO automation_mail_attempts(queue_id,attempted_at) VALUES(?,?)', [$job['id'], $now]);
                return $job;
            });
            if ($job === null) break;
            if (isset($job['cancelled'])) {
                $counts['cancelled']++;
                continue;
            }
            $address = $this->canDeliver($job, $this->rule((int) $job['rule_id']));
            $state = 'sent';
            $note = '';
            $safe = 0;
            if ($address === null) {
                $state = 'cancelled';
                $note = 'Kural veya alıcı artık geçerli değil.';
            } else {
                $this->db->execute('UPDATE automation_mail_queue SET delivery_address=? WHERE id=?', [$address, $job['id']]);
                try {
                    $send($address, $job['subject'], $job['body']);
                } catch (SmtpDeliveryUncertain) {
                    $state = 'unknown';
                    $note = 'Teslim sonucu belirsiz. Yinelenen e-postayı önlemek için yeniden gönderim kapalı.';
                } catch (\Throwable) {
                    $state = 'failed';
                    $safe = 1;
                    $note = 'SMTP gönderimi başarısız oldu.';
                }
            }
            $this->db->execute("UPDATE automation_mail_queue SET state=?,note=?,retry_safe=? WHERE id=? AND state='sending'", [$state, $note, $safe, $job['id']]);
            $counts[$state === 'unknown' ? 'failed' : $state]++;
        }
        return $counts;
    }
}
