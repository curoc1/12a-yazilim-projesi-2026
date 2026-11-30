<?php
declare(strict_types=1);

namespace STS\Identity;

use STS\Domain\Problem;
use STS\Infrastructure\{Audit, Config, Database, GmailSmtp, MailLogRepository};
use STS\School\{AccessPolicy, SchoolRepository};
use STS\Shared\Clock;

final class AccountMailService
{
    private const VALID_KINDS = ['account_created', 'password_reset', 'resend_info', 'resend_with_reset', 'teacher_enrollment'];

    /** @var ?callable */
    private $sender;

    public function __construct(
        private Database $db,
        private UserRepository $users,
        private SchoolRepository $schoolRepo,
        private MailLogRepository $mailLogs,
        private AccessPolicy $access,
        private Audit $audit,
        private Config $config,
        private Clock $clock,
        ?callable $sender = null,
    ) {
        $this->sender = $sender;
    }

    public function resolveUserContext(int $userId): array
    {
        $user = $this->users->byId($userId) ?? throw new Problem('Hesap bulunamadı.', 404);
        $role = (string) $user['role'];

        $fullName = (string) $user['username'];
        $schoolName = '';
        $departmentName = '';
        $workplaceName = '';
        $phone = (string) ($user['phone_login'] ?? '');

        if ($role === 'teacher') {
            $t = $this->db->one(
                'SELECT t.full_name, t.phone, sch.name AS school_name, d.name AS department_name '
                . 'FROM teachers t '
                . 'JOIN schools sch ON sch.id = t.school_id '
                . 'LEFT JOIN departments d ON d.id = t.department_id '
                . 'WHERE t.user_id = ?',
                [$userId]
            );
            if ($t !== null) {
                $fullName = (string) $t['full_name'];
                $phone = (string) $t['phone'];
                $schoolName = (string) $t['school_name'];
                $departmentName = (string) ($t['department_name'] ?? '');
            }
        } elseif ($role === 'student') {
            $s = $this->schoolRepo->studentByUserId($userId);
            if ($s !== null) {
                $fullName = (string) $s['full_name'];
                $phone = (string) $s['phone'];
                $schoolName = (string) $s['school_name'];
                $departmentName = (string) $s['department_name'];
            }
        } elseif ($role === 'workplace') {
            $o = $this->schoolRepo->officialByUserId($userId);
            if ($o !== null) {
                $fullName = (string) $o['full_name'];
                $phone = (string) $o['phone'];
            }
            $wpRows = $this->db->all(
                'SELECT w.name AS workplace_name, sch.name AS school_name, d.name AS department_name '
                . 'FROM workplace_users wu '
                . 'JOIN workplaces w ON w.id = wu.workplace_id '
                . 'JOIN schools sch ON sch.id = w.school_id '
                . 'LEFT JOIN departments d ON d.id = w.department_id '
                . 'WHERE wu.user_id = ? ORDER BY w.id',
                [$userId]
            );
            if ($wpRows !== []) {
                $workplaceName = implode(', ', array_unique(array_filter(array_column($wpRows, 'workplace_name'))));
                $schoolName = (string) ($wpRows[0]['school_name'] ?? '');
                $departmentName = implode(', ', array_unique(array_filter(array_column($wpRows, 'department_name'))));
            }
        } elseif ($role === 'guardian') {
            $g = $this->db->one('SELECT full_name, phone FROM guardians WHERE user_id = ?', [$userId]);
            if ($g !== null) {
                $fullName = (string) $g['full_name'];
                $phone = (string) $g['phone'];
            }
        }

        $statusLabel = ($user['archived_at'] !== null)
            ? 'Arşivli'
            : (!empty($user['active']) ? 'Aktif' : 'Pasif');

        $roleLabel = match ($role) {
            'admin' => 'Okul Yöneticisi',
            'teacher' => 'Koordinatör Öğretmen',
            'workplace' => 'İşletme Yetkilisi',
            'student' => 'Öğrenci',
            'guardian' => 'Veli',
            default => $role,
        };

        return [
            'user_id' => $userId,
            'role' => $role,
            'role_label' => $roleLabel,
            'status_label' => $statusLabel,
            'active' => !empty($user['active']),
            'archived_at' => $user['archived_at'],
            'full_name' => $fullName,
            'username' => (string) $user['username'],
            'email' => (string) ($user['email'] ?? ''),
            'phone' => $phone,
            'school_name' => $schoolName,
            'department_name' => $departmentName,
            'workplace_name' => $workplaceName,
        ];
    }

    public function sendAccountMail(
        array $actor,
        int $targetUserId,
        string $kind = 'resend_info',
        ?string $plainPassword = null,
        bool $enforceRateLimit = true,
    ): array {
        $this->access->requireRole($actor, ['admin']);
        if (!in_array($kind, self::VALID_KINDS, true)) {
            throw new Problem('Geçersiz e-posta bildirim türü.');
        }

        $ctx = $this->mailableContext($targetUserId);
        $message = $this->buildMessage($ctx, $kind, $plainPassword);
        $now = $this->clock->now();
        $reservation = $enforceRateLimit
            ? $this->reserve($actor, $ctx, $kind, $message['subject'], $plainPassword !== null && $plainPassword !== '', $now)
            : null;

        return $this->deliver($actor, $ctx, $kind, $message, $plainPassword, $now, $reservation);
    }

    private function mailableContext(int $targetUserId): array
    {
        $ctx = $this->resolveUserContext($targetUserId);
        if (!$ctx['active'] || $ctx['archived_at'] !== null) {
            throw new Problem('Pasif veya arşivlenmiş kullanıcıya e-posta gönderilemez.', 409);
        }
        $ctx['email'] = trim($ctx['email']);
        if (!GmailSmtp::acceptsRecipient($ctx['email'])) {
            throw new Problem('Kullanıcının geçerli bir kayıtlı e-posta adresi bulunmamaktadır.', 422);
        }

        return $ctx;
    }

    private function buildMessage(array $ctx, string $kind, ?string $plainPassword): array
    {
        return GmailSmtp::buildAccountMessage([
            'kind' => $kind,
            'full_name' => $ctx['full_name'],
            'role_label' => $ctx['role_label'],
            'status_label' => $ctx['status_label'],
            'school_name' => $ctx['school_name'],
            'department_name' => $ctx['department_name'],
            'workplace_name' => $ctx['workplace_name'],
            'username' => $ctx['username'],
            'email' => $ctx['email'],
            'phone' => $ctx['phone'],
            'plain_password' => $plainPassword,
            'site_url' => $this->accountLoginUrl(),
        ]);

    }

    private function reserve(array $actor, array $ctx, string $kind, string $subject, bool $includedPassword, int $now): int
    {
        $sameOperationKinds = match ($kind) {
            'resend_info', 'teacher_enrollment' => ['resend_info', 'teacher_enrollment'],
            'resend_with_reset', 'password_reset' => ['resend_with_reset', 'password_reset'],
            default => [$kind],
        };
        $reservation = $this->mailLogs->reserveAttempt($ctx['user_id'], $kind, $sameOperationKinds, $now);
        if (is_int($reservation)) {
            return $reservation;
        }
        $retryAt = $reservation['retry_at'];
        $message = $retryAt !== null
            ? 'Bu hesaba aynı türde e-posta göndermek için son denemeden sonra 2 dakika bekleyin.'
            : 'Saatlik e-posta gönderim sınırına ulaşıldı. Daha sonra yeniden deneyin.';
        $this->recordOutcome($actor, $ctx['user_id'], $ctx['role'], $ctx['email'], $kind, $subject, $includedPassword, 'blocked', $message, $now);
        throw new Problem($message, 429, $retryAt);
    }

    private function deliver(array $actor, array $ctx, string $kind, array $msg, ?string $plainPassword, int $now, ?int $reservation): array
    {
        $targetUserId = $ctx['user_id'];
        $recipient = $ctx['email'];
        $includedPassword = $plainPassword !== null && $plainPassword !== '';

        try {
            if ($this->sender !== null) {
                ($this->sender)($recipient, $msg['subject'], $msg['body'], $ctx, $kind, $plainPassword);
            } else {
                $smtp = GmailSmtp::fromPasswordFile($this->resolvePasswordFilePath(), $this->config->root . '/public');
                $smtp->sendFormattedMessage($recipient, $msg['subject'], $msg['body']);
            }
        } catch (Problem $e) {
            $this->recordOutcome($actor, $targetUserId, $ctx['role'], $recipient, $kind, $msg['subject'], $includedPassword, 'failed', $e->getMessage(), $now, $reservation);
            throw $e;
        } catch (\Throwable $e) {
            error_log('[STS-V3] Account mail send failed: ' . $e->getMessage());
            $safeSummary = 'SMTP gönderimi başarısız oldu.';
            $this->recordOutcome($actor, $targetUserId, $ctx['role'], $recipient, $kind, $msg['subject'], $includedPassword, 'failed', $safeSummary, $now, $reservation);
            throw new Problem('E-posta gönderimi doğrulanamadı. Lütfen daha sonra yeniden deneyin.', 502);
        }

        $stats = $this->recordOutcome($actor, $targetUserId, $ctx['role'], $recipient, $kind, $msg['subject'], $includedPassword, 'sent', '', $now, $reservation);
        return [
            'ok' => true,
            'recipient_email' => $recipient,
            'kind' => $kind,
            'subject' => $msg['subject'],
            'stats' => $stats,
        ];
    }

    public function trySendAccountMail(
        array $actor,
        int $targetUserId,
        string $kind,
        ?string $plainPassword = null,
        bool $enforceRateLimit = false,
    ): array {
        try {
            return $this->sendAccountMail($actor, $targetUserId, $kind, $plainPassword, $enforceRateLimit);
        } catch (Problem $e) {
            return $this->failedResult($targetUserId, $e);
        }
    }

    public function resetPasswordAndSendMail(array $actor, int $targetUserId, AdminService $admin): array
    {
        $this->access->requireRole($actor, ['admin']);
        $ctx = $this->mailableContext($targetUserId);
        $kind = 'resend_with_reset';
        $now = $this->clock->now();
        $reservation = $this->reserve($actor, $ctx, $kind, 'Parola sıfırlama e-postası', true, $now);

        try {
            if ($this->sender === null) {
                // An unavailable credential file should not cause a password reset.
                GmailSmtp::fromPasswordFile($this->resolvePasswordFilePath(), $this->config->root . '/public');
            }
            $plain = $admin->resetPassword($actor, $targetUserId);
            $message = $this->buildMessage($ctx, $kind, $plain);
        } catch (\Throwable $e) {
            $this->mailLogs->releaseAttempt($reservation);
            throw $e;
        }
        try {
            $mail = $this->deliver($actor, $ctx, $kind, $message, $plain, $now, $reservation);
        } catch (Problem $e) {
            $mail = $this->failedResult($targetUserId, $e);
        }

        return [
            'password' => $plain,
            'context' => $ctx,
            'mail' => $mail,
        ];
    }

    private function failedResult(int $targetUserId, Problem $e): array
    {
        return [
            'ok' => false,
            'error' => $e->getMessage(),
            'status' => $e->status,
            'stats' => $this->mailLogs->statsForUser($targetUserId),
        ];
    }

    private function accountLoginUrl(): string
    {
        $url = getenv('STS_ACCOUNT_LOGIN_URL', true);
        if (is_string($url) && preg_match('#^https://(?:[a-z0-9-]+\.)*stajtakipsistemi\.com/login$#D', $url) === 1) {
            return $url;
        }

        return 'https://stajtakipsistemi.com/login';
    }

    private function resolvePasswordFilePath(): string
    {
        $envPath = getenv('STS_SMTP_APP_PASSWORD_FILE', true);
        if (is_string($envPath) && $envPath !== '') {
            return $envPath;
        }
        if ($this->config->runtime === $this->config->root . '/runtime/production') {
            return ''; // Set STS_SMTP_APP_PASSWORD_FILE in your private environment.
        }
        return '';
    }

    private function recordOutcome(
        array $actor,
        int $targetUserId,
        string $targetRole,
        string $recipient,
        string $kind,
        string $subject,
        bool $includedPassword,
        string $status,
        string $errorSummary,
        int $now,
        ?int $reservation = null,
    ): array {
        $entry = [
            'actor_id' => (int) $actor['id'],
            'target_user_id' => $targetUserId,
            'target_role' => $targetRole,
            'recipient_email' => $recipient,
            'kind' => $kind,
            'subject' => $subject,
            'included_password' => $includedPassword,
            'status' => $status,
            'error_summary' => $errorSummary,
            'created_at' => $now,
        ];

        return $this->db->transaction(function () use ($entry, $reservation): array {
            $mailLogId = $this->mailLogs->record($entry);
            if ($reservation !== null) {
                $this->mailLogs->releaseAttempt($reservation);
            }
            $stats = $this->mailLogs->statsForUser($entry['target_user_id']);
            $auditAction = match ($entry['status']) {
                'sent' => 'mail_sent',
                'blocked' => 'mail_blocked',
                default => 'mail_failed',
            };
            $this->audit->record($entry['actor_id'], $auditAction, 'mail', $mailLogId, [], [
                'target_user_id' => $entry['target_user_id'],
                'target_role' => $entry['target_role'],
                'recipient_email' => $entry['recipient_email'],
                'mail_kind' => $entry['kind'],
                'mail_status' => $entry['status'],
                'mail_sent_count' => $stats['sent_count'],
                'with_temp_credential' => $entry['included_password'] ? 1 : 0,
                'error_summary' => $entry['error_summary'],
            ]);

            return $stats;
        });
    }
}
