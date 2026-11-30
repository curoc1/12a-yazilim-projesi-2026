<?php
declare(strict_types=1);

namespace STS\Identity;

use STS\Domain\{PasswordGenerator, Problem, Validate};
use STS\Infrastructure\{Audit, Database};
use STS\School\AccessPolicy;
use STS\Shared\Clock;

final class AdminService
{
    public function __construct(
        private UserRepository $users,
        private AccessPolicy $access,
        private Database $db,
        private Audit $audit,
        private Clock $clock,
    ) {}

    public function bootstrapAdmin(string $username, string $email, string $password): int
    {
        $cleanUsername = Validate::username($username);
        $cleanEmail = Validate::email($email, true);
        $cleanPassword = Validate::password($password);

        return $this->db->transaction(function () use ($cleanUsername, $cleanEmail, $cleanPassword): int {
            if ($this->users->count() !== 0) {
                throw new Problem('İlk yönetici zaten oluşturulmuş.', 409);
            }
            $id = $this->users->insert([
                'role' => 'admin',
                'username' => $cleanUsername,
                'email' => $cleanEmail,
                'phone_login' => null,
                'password' => $cleanPassword,
            ], $this->clock->now());
            $this->audit->record($id, 'bootstrap_admin', 'user', $id, [], [
                'role' => 'admin',
                'username' => $cleanUsername,
                'email' => $cleanEmail,
            ]);
            return $id;
        });
    }

    public function users(array $actor): array
    {
        $this->access->requireRole($actor, ['admin']);
        return $this->users->list();
    }

    public function auditLog(array $actor): array
    {
        $this->access->requireRole($actor, ['admin']);
        return $this->users->auditLog();
    }

    public function auditLogFiltered(array $actor, array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $this->access->requireRole($actor, ['admin']);
        $clean = [
            'category' => Validate::text($filters['category'] ?? '', 'Kategori', 40, false),
            'action' => Validate::text($filters['action'] ?? '', 'İşlem', 60, false),
            'actor' => Validate::text($filters['actor'] ?? '', 'Kullanıcı', 80, false),
            'from' => ($filters['from'] ?? '') !== '' ? Validate::date($filters['from']) : '',
            'to' => ($filters['to'] ?? '') !== '' ? Validate::date($filters['to']) : '',
            'q' => Validate::text($filters['q'] ?? '', 'Arama', 120, false),
        ];
        if ($clean['from'] !== '' && $clean['to'] !== '' && $clean['from'] > $clean['to']) {
            throw new Problem('Başlangıç tarihi bitiş tarihinden sonra olamaz.');
        }
        return $this->users->auditLogQuery($clean, $page, $perPage);
    }

    public function resetPassword(array $actor, int $id, ?string $password = null): string
    {
        $this->access->requireRole($actor, ['admin']);
        $plain = ($password === null || trim($password) === '')
            ? PasswordGenerator::generate()
            : Validate::password($password);

        $this->db->transaction(function () use ($actor, $id, $plain): void {
            $this->get($id);
            $this->users->reset($id, $plain, $this->clock->now());
            $this->audit->record((int) $actor['id'], 'password_reset', 'user', $id);
        });

        return $plain;
    }

    public function setState(array $actor, int $id, string $state): void
    {
        $this->access->requireRole($actor, ['admin']);
        if (!in_array($state, ['active', 'inactive', 'archived'], true)) {
            throw new Problem('Geçersiz hesap durumu.');
        }
        if ($id === (int) $actor['id'] && $state !== 'active') {
            throw new Problem('Kendi yönetici hesabınızı kapatamazsınız.', 409);
        }
        $this->db->transaction(function () use ($actor, $id, $state): void {
            $before = $this->get($id);
            $this->users->state($id, $state, $this->clock->now());
            $this->audit->record(
                (int) $actor['id'],
                'user_state',
                'user',
                $id,
                ['active' => $before['active'], 'archived_at' => $before['archived_at']],
                ['state' => $state]
            );
        });
    }

    public function unlock(array $actor, int $id): void
    {
        $this->access->requireRole($actor, ['admin']);
        $this->db->transaction(function () use ($actor, $id): void {
            $this->get($id);
            $this->users->unlock($id);
            $this->audit->record((int) $actor['id'], 'user_unlocked', 'user', $id);
        });
    }

    private function get(int $id): array
    {
        return $this->users->byId($id) ?? throw new Problem('Hesap bulunamadı.', 404);
    }
}
