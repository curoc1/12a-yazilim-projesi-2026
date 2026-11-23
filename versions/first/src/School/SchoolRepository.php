<?php
declare(strict_types=1);
namespace STS\School;
use STS\Infrastructure\Database;

final class SchoolRepository
{
    private const SELECT = 'SELECT i.*,s.full_name AS student_name,s.class_name,s.department,s.student_no,s.user_id AS student_user_id,t.full_name AS teacher_name,t.user_id AS teacher_user_id,w.name AS workplace_name,tr.name AS term_name,su.active AS student_active,su.archived_at AS student_archived_at,tu.active AS teacher_active,tu.archived_at AS teacher_archived_at,w.archived_at AS workplace_archived_at,tr.archived_at AS term_archived_at FROM internships i JOIN students s ON s.id=i.student_id JOIN users su ON su.id=s.user_id JOIN teachers t ON t.id=i.teacher_id JOIN users tu ON tu.id=t.user_id JOIN workplaces w ON w.id=i.workplace_id JOIN terms tr ON tr.id=i.term_id';
    public function __construct(private Database $db) {}
    public function internship(int $id): ?array { return $this->db->one(self::SELECT.' WHERE i.id=?',[$id]); }
    public function scoped(array $actor): array
    {
        [$where,$args]=$this->scope($actor);
        return $this->db->all(self::SELECT.' WHERE '.$where.' ORDER BY i.id DESC',$args);
    }
    public function owns(array $actor,array $row): bool
    {
        return match($actor['role']) {
            'admin'=>true,
            'teacher'=>(int)$row['teacher_user_id']===(int)$actor['id'],
            'student'=>(int)$row['student_user_id']===(int)$actor['id'],
            'workplace'=>$this->db->one('SELECT 1 FROM workplace_users WHERE workplace_id=? AND user_id=?',[$row['workplace_id'],$actor['id']])!==null,
            'guardian'=>$this->db->one('SELECT 1 FROM guardian_students gs JOIN guardians g ON g.id=gs.guardian_id WHERE gs.student_id=? AND g.user_id=?',[$row['student_id'],$actor['id']])!==null,
            default=>false
        };
    }
    public function counts(int $id): array
    {
        $counts=['present'=>0,'absent'=>0,'excused'=>0,'late'=>0];
        foreach ($this->db->all('SELECT status,COUNT(*) AS n FROM attendance WHERE internship_id=? AND archived_at IS NULL GROUP BY status',[$id]) as $row) { $counts[$row['status']]=(int)$row['n']; }
        return $counts;
    }
    public function catalog(): array
    {
        $result=[];
        foreach (['students','teachers','guardians','officials'] as $table) {
            $result[$table]=$this->db->all("SELECT p.*,u.username,u.active,u.archived_at FROM {$table} p JOIN users u ON u.id=p.user_id ORDER BY p.id");
        }
        foreach (['workplaces','terms','guardian_students','workplace_users'] as $table) { $result[$table]=$this->db->all("SELECT * FROM {$table}"); }
        $result['guardian_links']=$this->db->all('SELECT g.full_name AS guardian_name,s.full_name AS student_name FROM guardian_students gs JOIN guardians g ON g.id=gs.guardian_id JOIN students s ON s.id=gs.student_id');
        $result['official_links']=$this->db->all('SELECT w.name AS workplace_name,o.full_name AS official_name FROM workplace_users wu JOIN workplaces w ON w.id=wu.workplace_id JOIN officials o ON o.user_id=wu.user_id');
        $result['internships']=$this->db->all(self::SELECT.' ORDER BY i.id DESC');
        return $result;
    }
    public function profile(string $table,int $id): ?array
    {
        if (!in_array($table,['students','teachers','guardians'],true)) { throw new \LogicException('Unknown profile'); }
        return $this->db->one("SELECT p.*,u.active,u.archived_at FROM {$table} p JOIN users u ON u.id=p.user_id WHERE p.id=?",[$id]);
    }
    public function workplace(int $id): ?array { return $this->db->one('SELECT * FROM workplaces WHERE id=?',[$id]); }
    public function term(int $id): ?array { return $this->db->one('SELECT * FROM terms WHERE id=?',[$id]); }
    public function official(int $id): ?array { return $this->db->one("SELECT * FROM users WHERE id=? AND role='workplace'",[$id]); }
    public function createWorkplace(array $d): int { return $this->db->insert('INSERT INTO workplaces(name,address,phone,sector) VALUES(?,?,?,?)',array_values($d)); }
    public function updateWorkplace(int $id,array $d): void { $this->db->execute('UPDATE workplaces SET name=?,address=?,phone=?,sector=? WHERE id=?',[...array_values($d),$id]); }
    public function createTerm(array $d): int { return $this->db->insert('INSERT INTO terms(name,start_date,end_date) VALUES(?,?,?)',array_values($d)); }
    public function guardianLink(int $guardian,int $student,bool $remove): void
    {
        $this->db->execute($remove?'DELETE FROM guardian_students WHERE guardian_id=? AND student_id=?':'INSERT INTO guardian_students(guardian_id,student_id) VALUES(?,?)',[$guardian,$student]);
    }
    public function officialLink(int $workplace,int $user,bool $remove): void
    {
        $this->db->execute($remove?'DELETE FROM workplace_users WHERE workplace_id=? AND user_id=?':'INSERT INTO workplace_users(workplace_id,user_id) VALUES(?,?)',[$workplace,$user]);
    }
    public function createAssignment(array $d): int { return $this->db->insert('INSERT INTO internships(student_id,teacher_id,workplace_id,term_id,start_date,end_date) VALUES(?,?,?,?,?,?)',array_values($d)); }
    public function updateAssignment(int $id,int $version,array $d): bool { return $this->db->execute('UPDATE internships SET student_id=?,teacher_id=?,workplace_id=?,term_id=?,start_date=?,end_date=?,version=version+1 WHERE id=? AND version=?',[...array_values($d),$id,$version])===1; }
    public function hasHistory(int $id): bool
    {
        foreach (['attendance','weekly_reports','teacher_visits','evaluations','risk_reviews'] as $table) {
            if ($this->db->one("SELECT 1 FROM {$table} WHERE internship_id=? LIMIT 1",[$id])) { return true; }
        }
        return false;
    }
    public function archive(string $table,int $id,?int $time): void
    {
        if (!in_array($table,['internships','workplaces','terms'],true)) { throw new \LogicException('Invalid entity'); }
        $this->db->execute("UPDATE {$table} SET archived_at=? WHERE id=?",[$time,$id]);
    }
    private function scope(array $actor): array
    {
        return match($actor['role']) {
            'admin'=>['1=1',[]],
            'teacher'=>['t.user_id=?',[$actor['id']]],
            'student'=>['s.user_id=?',[$actor['id']]],
            'workplace'=>['EXISTS(SELECT 1 FROM workplace_users wu WHERE wu.workplace_id=i.workplace_id AND wu.user_id=?)',[$actor['id']]],
            'guardian'=>['EXISTS(SELECT 1 FROM guardian_students gs JOIN guardians g ON g.id=gs.guardian_id WHERE gs.student_id=i.student_id AND g.user_id=?)',[$actor['id']]],
            default=>['1=0',[]]
        };
    }
}
