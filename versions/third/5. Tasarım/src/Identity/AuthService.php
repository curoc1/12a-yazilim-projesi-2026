<?php
declare(strict_types=1);

namespace STS\Identity;

use STS\Domain\Problem;
use STS\Infrastructure\{Audit, Config, Database};
use STS\Shared\Clock;

final class AuthService
{
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

    public function __construct(
        private UserRepository $users,
        private Database $db,
        private Config $config,
        private Clock $clock,
        private Audit $audit,
    ) {}

    public function user(int $id): ?array
    {
        $row = $this->users->byId($id);
        return $row ? UserRepository::safe($row) : null;
    }

    public function login(string $identifier, string $password): array
    {
        // Commit failed-attempt increments & audit logs before throwing the public auth error.
        $result = $this->db->transaction(function () use ($identifier, $password): array|Problem {
            $trimmed = trim($identifier);
            $normalizedPhone = UserRepository::normalizePhoneCandidate($trimmed);
            $lookup = $normalizedPhone ?? strtolower($trimmed);
            $safeIdentifier = substr($trimmed, 0, 120);

            $row = $this->users->byIdentifier($lookup);
            $now = $this->clock->now();

            if (!$row || empty($row['active']) || $row['archived_at'] !== null) {
                password_verify($password, self::DUMMY_HASH);
                $this->audit->record(
                    $row ? (int) $row['id'] : null,
                    'login_failed',
                    'user',
                    $row ? (int) $row['id'] : 0,
                    [],
                    [
                        'identifier' => $safeIdentifier,
                        'reason' => !$row ? 'unknown_account' : 'inactive_or_archived',
                    ]
                );
                return new Problem('Giriş bilgileri geçersiz veya hesap kullanıma kapalı.', 401);
            }

            if ($row['locked_until'] !== null && (int) $row['locked_until'] > $now) {
                $this->audit->record((int) $row['id'], 'login_failed', 'user', (int) $row['id'], [], [
                    'identifier' => $safeIdentifier,
                    'username' => (string) $row['username'],
                    'role' => (string) $row['role'],
                    'reason' => 'locked',
                ]);
                return new Problem('Geçici giriş kilidi etkin. Daha sonra yeniden deneyiniz.', 423);
            }

            if (!password_verify($password, (string) $row['password_hash'])) {
                $count = $row['locked_until'] !== null ? 1 : (int) $row['failed_attempts'] + 1;
                $until = $count >= $this->config->lockAttempts ? $now + $this->config->lockSeconds : null;
                $this->users->attempts((int) $row['id'], $count, $until);
                $this->audit->record((int) $row['id'], 'login_failed', 'user', (int) $row['id'], [], [
                    'identifier' => $safeIdentifier,
                    'username' => (string) $row['username'],
                    'role' => (string) $row['role'],
                    'reason' => 'invalid_password',
                ]);
                if ($until !== null) {
                    $this->audit->record((int) $row['id'], 'login_locked', 'user', (int) $row['id'], [], [
                        'username' => (string) $row['username'],
                        'locked_until' => $until,
                    ]);
                }
                return new Problem(
                    $until !== null
                        ? 'Geçici giriş kilidi etkin. Daha sonra yeniden deneyiniz.'
                        : 'Giriş bilgileri geçersiz veya hesap kullanıma kapalı.',
                    $until !== null ? 423 : 401
                );
            }

            $this->users->loggedIn((int) $row['id'], $now);
            $this->audit->record((int) $row['id'], 'login_succeeded', 'user', (int) $row['id'], [], [
                'role' => (string) $row['role'],
                'username' => (string) $row['username'],
            ]);
            $fresh = $this->users->byId((int) $row['id']);
            return UserRepository::safe($fresh ?? $row);
        });

        if ($result instanceof Problem) {
            throw $result;
        }
        return $result;
    }
}
