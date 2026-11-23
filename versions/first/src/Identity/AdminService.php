<?php
declare(strict_types=1);
namespace STS\Identity;
use STS\Domain\{Problem,Validate};
use STS\Infrastructure\{Database,Audit};
use STS\School\AccessPolicy;
use STS\Shared\Clock;

final class AdminService
{
    public function __construct(private UserRepository $users,private AccessPolicy $access,private Database $db,private Audit $audit,private Clock $clock) {}
    public function users(array $actor): array { $this->access->requireRole($actor,['admin']); return $this->users->list(); }
    public function auditLog(array $actor): array { $this->access->requireRole($actor,['admin']); return $this->users->auditLog(); }
    public function bootstrapAdmin(string $username,string $email,string $password): int
    {
        return $this->db->transaction(function () use ($username,$email,$password): int {
            if ($this->users->count()!==0) { throw new Problem('İlk yönetici zaten oluşturulmuş.',409); }
            $data=$this->validate(['role'=>'admin','username'=>$username,'email'=>$email,'password'=>$password,'full_name'=>$username]);
            $id=$this->users->insert($data,$this->clock->now());
            $this->audit->record($id,'bootstrap_admin','user',$id,[],['role'=>'admin','username'=>$username]);
            return $id;
        });
    }
    public function createUser(array $actor,array $data): int
    {
        $this->access->requireRole($actor,['admin']);
        $d=$this->validate($data);
        return $this->unique(function () use($actor,$d): int {
            return $this->db->transaction(function () use($actor,$d): int {
                $id=$this->users->insert($d,$this->clock->now());
                $this->audit->record((int)$actor['id'],'user_created','user',$id,[],['username'=>$d['username'],'role'=>$d['role']]);
                return $id;
            });
        });
    }
    public function updateUser(array $actor,int $id,array $data): void
    {
        $this->access->requireRole($actor,['admin']);
        $this->unique(function () use($actor,$id,$data): void {
            $this->db->transaction(function () use($actor,$id,$data): void {
                $old=$this->get($id);
                if (isset($data['role']) && $data['role']!==$old['role']) { throw new Problem('Hesabın rolü değiştirilemez.'); }
                $profile=array_values(array_filter($this->users->list(),fn($r)=>(int)$r['id']===$id))[0];
                $d=$this->validate(array_merge($profile,$data,['role'=>$old['role']]),false);
                $this->users->update($id,$d,$this->clock->now());
                $this->audit->record((int)$actor['id'],'user_updated','user',$id,$profile,$d);
            });
        });
    }
    public function resetPassword(array $actor,int $id,string $password): void
    {
        $this->access->requireRole($actor,['admin']); Validate::password($password);
        $this->db->transaction(function () use($actor,$id,$password): void {
            $this->get($id); $this->users->reset($id,$password,$this->clock->now());
            $this->audit->record((int)$actor['id'],'password_reset','user',$id);
        });
    }
    public function setState(array $actor,int $id,string $state): void
    {
        $this->access->requireRole($actor,['admin']);
        if (!in_array($state,['active','inactive','archived'],true)) { throw new Problem('Geçersiz hesap durumu.'); }
        if ($id===(int)$actor['id'] && $state!=='active') { throw new Problem('Kendi yönetici hesabınızı kapatamazsınız.',409); }
        $this->db->transaction(function () use($actor,$id,$state): void {
            $before=$this->get($id); $this->users->state($id,$state,$this->clock->now());
            $this->audit->record((int)$actor['id'],'user_state','user',$id,['active'=>$before['active'],'archived_at'=>$before['archived_at']],['state'=>$state]);
        });
    }
    public function unlock(array $actor,int $id): void
    {
        $this->access->requireRole($actor,['admin']);
        $this->db->transaction(function () use($actor,$id): void {
            $this->get($id); $this->users->unlock($id); $this->audit->record((int)$actor['id'],'user_unlocked','user',$id);
        });
    }
    private function get(int $id): array { return $this->users->byId($id) ?? throw new Problem('Hesap bulunamadı.',404); }
    private function validate(array $d,bool $password=true): array
    {
        $role=Validate::text($d['role']??'', 'Rol');
        if (!in_array($role,['admin','teacher','workplace','student','guardian'],true)) { throw new Problem('Geçersiz rol.'); }
        $username=strtolower(Validate::text($d['username']??'','Kullanıcı adı',80));
        if (!preg_match('/^[a-z0-9_.-]{3,80}$/D',$username)) { throw new Problem('Kullanıcı adı 3–80 harf, rakam, nokta, tire veya alt çizgi içermelidir.'); }
        $email=strtolower(Validate::text($d['email']??'','E-posta',200));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { throw new Problem('Geçerli bir e-posta giriniz.'); }
        $result=['role'=>$role,'username'=>$username,'email'=>$email,'full_name'=>Validate::text($d['full_name']??$username,'Ad soyad',200), 'phone'=>Validate::text($d['phone']??'','Telefon',40,false)];
        if ($password) {
            if (!is_string($d['password']??'')) { throw new Problem('Parola geçersiz.'); }
            $result['password']=Validate::password((string)($d['password']??''));
        }
        if ($role==='student') {
            $result['student_no']=Validate::text($d['student_no']??'','Öğrenci numarası',50);
            $result['class_name']=Validate::text($d['class_name']??'','Sınıf',80,false);
            $result['department']=Validate::text($d['department']??'','Alan',120,false);
        }
        return $result;
    }
    private function unique(callable $fn): mixed
    {
        try { return $fn(); } catch (\PDOException $e) {
            if ($e->getCode()==='23000') { throw new Problem('Kullanıcı adı, e-posta veya öğrenci numarası zaten kayıtlı.',409); }
            throw $e;
        }
    }
}
