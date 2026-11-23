<?php
declare(strict_types=1);
namespace STS\School;
use STS\Domain\{Validate,Problem};
use STS\Infrastructure\{Database,Audit,Notifications};
use STS\Shared\Clock;

final class SchoolService
{
    public function __construct(private SchoolRepository $repository,private AccessPolicy $access,private Database $db,private Audit $audit,private Notifications $notifications,private Clock $clock) {}
    public function catalog(array $actor): array { $this->access->requireRole($actor,['admin']);return $this->repository->catalog(); }
    public function createWorkplace(array $actor,array $data): int
    {
        return $this->mutate($actor,function() use($actor,$data): int {
            $d=$this->workplaceData($data); $id=$this->repository->createWorkplace($d); $this->audit->record((int)$actor['id'],'workplace_created','workplace',$id,[],$d);return $id;
        });
    }
    public function updateWorkplace(array $actor,int $id,array $data): void
    {
        $this->mutate($actor,function() use($actor,$id,$data): void {
            $before=$this->repository->workplace($id)??throw new Problem('İşletme bulunamadı.',404);
            $d=$this->workplaceData(array_merge($before,$data));$this->repository->updateWorkplace($id,$d);$this->audit->record((int)$actor['id'],'workplace_updated','workplace',$id,$before,$d);
        });
    }
    public function createTerm(array $actor,array $data): int
    {
        return $this->mutate($actor,function() use($actor,$data): int {
            $d=['name'=>Validate::text($data['name']??'','Dönem adı',100),'start_date'=>Validate::date($data['start_date']??''),'end_date'=>Validate::date($data['end_date']??'')];
            if ($d['start_date']>$d['end_date']) { throw new Problem('Dönem başlangıcı bitişten sonra olamaz.'); }
            $id=$this->repository->createTerm($d);$this->audit->record((int)$actor['id'],'term_created','term',$id,[],$d);return $id;
        });
    }
    public function linkGuardian(array $actor,int $guardianId,int $studentId): void { $this->guardian($actor,$guardianId,$studentId,false); }
    public function unlinkGuardian(array $actor,int $guardianId,int $studentId): void { $this->guardian($actor,$guardianId,$studentId,true); }
    private function guardian(array $actor,int $guardianId,int $studentId,bool $remove): void
    {
        $this->mutate($actor,function() use($actor,$guardianId,$studentId,$remove): void {
            $this->activeProfile('guardians',$guardianId,!$remove);$this->activeProfile('students',$studentId,!$remove);
            $this->repository->guardianLink($guardianId,$studentId,$remove);
            $this->audit->record((int)$actor['id'],$remove?'guardian_unlinked':'guardian_linked','student',$studentId,[],['guardian_id'=>$guardianId]);
        });
    }
    public function linkOfficial(array $actor,int $workplaceId,int $userId): void { $this->official($actor,$workplaceId,$userId,false); }
    public function unlinkOfficial(array $actor,int $workplaceId,int $userId): void { $this->official($actor,$workplaceId,$userId,true); }
    private function official(array $actor,int $workplaceId,int $userId,bool $remove): void
    {
        $this->mutate($actor,function() use($actor,$workplaceId,$userId,$remove): void {
            $w=$this->repository->workplace($workplaceId)??throw new Problem('İşletme bulunamadı.',404);
            $u=$this->repository->official($userId)??throw new Problem('İşletme yetkilisi hesabı bulunamadı.',422);
            if (!$remove && ($w['archived_at']!==null || $u['archived_at']!==null || !$u['active'])) { throw new Problem('Pasif/arşivlenmiş kayıt bağlanamaz.',409); }
            $this->repository->officialLink($workplaceId,$userId,$remove);
            $this->audit->record((int)$actor['id'],$remove?'official_unlinked':'official_linked','workplace',$workplaceId,[],['user_id'=>$userId]);
        });
    }
    public function assign(array $actor,array $data): int
    {
        return $this->mutate($actor,function() use($actor,$data): int {
            $d=$this->assignmentData($data);$id=$this->repository->createAssignment($d);$this->audit->record((int)$actor['id'],'internship_created','internship',$id,[],$d);
            $this->notifications->forInternship($id,'assignment','Staj eşleştirmesi oluşturuldu.',['teacher','student','workplace']);return $id;
        });
    }
    public function updateAssignment(array $actor,int $id,array $data): void
    {
        $this->mutate($actor,function() use($actor,$id,$data): void {
            $before=$this->access->internship($actor,$id,true);
            $version=array_key_exists('version',$data)?Validate::id($data['version']):(int)$before['version'];
            if ($version!==(int)$before['version']) { throw new Problem('Kayıt değişmiş veya arşivlenmiş. Sayfayı yenileyiniz.',409); }
            if ($this->repository->hasHistory($id)) { throw new Problem('İşlem geçmişi olan eşleştirme değiştirilemez. Yeni dönem kaydı oluşturunuz.',409); }
            $d=$this->assignmentData(array_merge($before,$data));
            if (!$this->repository->updateAssignment($id,$version,$d)) { throw new Problem('Kayıt değişmiş veya arşivlenmiş. Sayfayı yenileyiniz.',409); }
            $this->audit->record((int)$actor['id'],'internship_updated','internship',$id,$before,$d);
            $this->notifications->forInternship($id,'assignment','Staj eşleştirmesi güncellendi.',['teacher','student','workplace']);
        });
    }
    public function archive(array $actor,string $entity,int $id,bool $archived): void
    {
        $this->mutate($actor,function() use($actor,$entity,$id,$archived): void {
            $table=match($entity) {'internship'=>'internships','workplace'=>'workplaces','term'=>'terms',default=>throw new Problem('Geçersiz arşiv türü.')};
            $before=match($entity) {'internship'=>$this->repository->internship($id),'workplace'=>$this->repository->workplace($id),'term'=>$this->repository->term($id)};
            if (!$before) { throw new Problem('Kayıt bulunamadı.',404); }
            $this->repository->archive($table,$id,$archived?$this->clock->now():null);
            $this->audit->record((int)$actor['id'],$archived?'archived':'restored',$entity,$id,['archived_at'=>$before['archived_at']],['archived'=>$archived]);
        });
    }
    private function activeProfile(string $table,int $id,bool $active=true): array
    {
        $p=$this->repository->profile($table,$id)??throw new Problem('Profil bulunamadı.',422);
        if ($active && (!$p['active'] || $p['archived_at']!==null)) { throw new Problem('Pasif profil eşleştirilemez.',409); }return $p;
    }
    private function workplaceData(array $d): array
    {
        return ['name'=>Validate::text($d['name']??'','İşletme adı',200),'address'=>Validate::text($d['address']??'','Adres',500,false),'phone'=>Validate::text($d['phone']??'','Telefon',40,false),'sector'=>Validate::text($d['sector']??'','Sektör',120,false)];
    }
    private function assignmentData(array $data): array
    {
        $d=[];foreach (['student_id','teacher_id','workplace_id','term_id'] as $key) {$d[$key]=Validate::id($data[$key]??null);}
        $this->activeProfile('students',$d['student_id']);$this->activeProfile('teachers',$d['teacher_id']);
        $w=$this->repository->workplace($d['workplace_id'])??throw new Problem('İşletme bulunamadı.');
        $term=$this->repository->term($d['term_id'])??throw new Problem('Dönem bulunamadı.');
        if ($w['archived_at']!==null || $term['archived_at']!==null) { throw new Problem('Arşivlenmiş kayıt eşleştirilemez.',409); }
        $d['start_date']=Validate::date($data['start_date']??'');$d['end_date']=Validate::date($data['end_date']??'');
        if ($d['start_date']>$d['end_date'] || $d['start_date']<$term['start_date'] || $d['end_date']>$term['end_date']) { throw new Problem('Staj tarihleri dönem içinde olmalıdır.'); }return $d;
    }
    private function mutate(array $actor,callable $fn): mixed
    {
        $this->access->requireRole($actor,['admin']);
        try { return $this->db->transaction($fn); } catch (\PDOException $e) {
            if ($e->getCode()==='23000') { throw new Problem('Bu kayıt veya bağlantı zaten var; ilişkileri kontrol ediniz.',409); }throw $e;
        }
    }
}
