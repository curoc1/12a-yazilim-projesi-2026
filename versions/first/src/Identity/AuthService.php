<?php
declare(strict_types=1);
namespace STS\Identity;
use STS\Domain\Problem;
use STS\Infrastructure\{Database,Config,Audit};
use STS\Shared\Clock;

final class AuthService
{
    public function __construct(private UserRepository $users,private Database $db,private Config $config,private Clock $clock,private Audit $audit) {}
    public function user(int $id): ?array
    {
        $row=$this->users->byId($id);
        return $row?UserRepository::safe($row):null;
    }
    public function login(string $identifier,string $password): array
    {
        // Commit the failed-attempt counter before throwing the public error.
        $result=$this->db->transaction(function () use ($identifier,$password): array|Problem {
            $row=$this->users->byIdentifier(strtolower(trim($identifier)));
            $now=$this->clock->now();
            if (!$row || !$row['active'] || $row['archived_at']!==null) {
                password_verify($password,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
                return new Problem('Giriş bilgileri geçersiz veya hesap kullanıma kapalı.',401);
            }
            if ($row['locked_until']!==null && (int)$row['locked_until']>$now) { return new Problem('Geçici giriş kilidi etkin. Daha sonra yeniden deneyiniz.',423); }
            if (!password_verify($password,$row['password_hash'])) {
                $count=$row['locked_until']!==null?1:(int)$row['failed_attempts']+1;
                $until=$count >= $this->config->lockAttempts?$now+$this->config->lockSeconds:null;
                $this->users->attempts((int)$row['id'],$count,$until);
                if ($until!==null) { $this->audit->record((int)$row['id'],'login_locked','user',(int)$row['id'],[],['locked_until'=>$until]); }
                return new Problem($until!==null?'Geçici giriş kilidi etkin. Daha sonra yeniden deneyiniz.':'Giriş bilgileri geçersiz veya hesap kullanıma kapalı.',$until!==null?423:401);
            }
            $this->users->loggedIn((int)$row['id'],$now);
            return UserRepository::safe($this->users->byId((int)$row['id']));
        });
        if ($result instanceof Problem) { throw $result; }
        return $result;
    }
}
