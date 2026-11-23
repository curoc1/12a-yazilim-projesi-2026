<?php
declare(strict_types=1);
namespace STS\Identity;
use STS\Infrastructure\Database;

final class UserRepository
{
    public function __construct(private Database $db) {}
    public function byId(int $id): ?array { return $this->db->one('SELECT * FROM users WHERE id=?',[$id]); }
    public function byIdentifier(string $identifier): ?array { return $this->db->one('SELECT * FROM users WHERE username=? COLLATE NOCASE OR email=? COLLATE NOCASE',[$identifier,$identifier]); }
    public static function safe(array $row): array { unset($row['password_hash']); return $row; }
    public function list(): array
    {
        return array_map(self::safe(...),$this->db->all("SELECT u.*, COALESCE(s.full_name,t.full_name,g.full_name,o.full_name,u.username) AS full_name, COALESCE(s.student_no,'') AS student_no, COALESCE(s.class_name,'') AS class_name, COALESCE(s.department,'') AS department, COALESCE(s.phone,t.phone,g.phone,o.phone,'') AS phone FROM users u LEFT JOIN students s ON s.user_id=u.id LEFT JOIN teachers t ON t.user_id=u.id LEFT JOIN guardians g ON g.user_id=u.id LEFT JOIN officials o ON o.user_id=u.id ORDER BY u.id"));
    }
    public function insert(array $d,int $now): int
    {
        $id=$this->db->insert('INSERT INTO users(role,username,email,password_hash,created_at,updated_at) VALUES(?,?,?,?,?,?)',[$d['role'],$d['username'],$d['email'],password_hash($d['password'],PASSWORD_DEFAULT),$now,$now]);
        $table=$this->profileTable($d['role']);
        if ($table==='students') {
            $this->db->execute('INSERT INTO students(user_id,full_name,student_no,class_name,department,phone) VALUES(?,?,?,?,?,?)',[$id,$d['full_name'],$d['student_no'],$d['class_name'],$d['department'],$d['phone']]);
        } elseif ($table) {
            $this->db->execute("INSERT INTO {$table}(user_id,full_name,phone) VALUES(?,?,?)",[$id,$d['full_name'],$d['phone']]);
        }
        return $id;
    }
    public function update(int $id,array $d,int $now): void
    {
        $row=$this->byId($id);
        $this->db->execute('UPDATE users SET username=?,email=?,updated_at=? WHERE id=?',[$d['username'],$d['email'],$now,$id]);
        $table=$this->profileTable($row['role']);
        if ($table==='students') {
            $this->db->execute('UPDATE students SET full_name=?,student_no=?,class_name=?,department=?,phone=? WHERE user_id=?',[$d['full_name'],$d['student_no'],$d['class_name'],$d['department'],$d['phone'],$id]);
        } elseif ($table) {
            $this->db->execute("UPDATE {$table} SET full_name=?,phone=? WHERE user_id=?",[$d['full_name'],$d['phone'],$id]);
        }
    }
    public function reset(int $id,string $password,int $now): void
    {
        $this->db->execute('UPDATE users SET password_hash=?,auth_version=auth_version+1,failed_attempts=0,locked_until=NULL,updated_at=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$now,$id]);
    }
    public function state(int $id,string $state,int $now): void
    {
        $this->db->execute('UPDATE users SET active=?,archived_at=?,auth_version=auth_version+1,updated_at=? WHERE id=?',[$state==='active'?1:0,$state==='archived'?$now:null,$now,$id]);
    }
    public function unlock(int $id): void { $this->db->execute('UPDATE users SET failed_attempts=0,locked_until=NULL WHERE id=?',[$id]); }
    public function attempts(int $id,int $count,?int $until): void { $this->db->execute('UPDATE users SET failed_attempts=?,locked_until=? WHERE id=?',[$count,$until,$id]); }
    public function loggedIn(int $id,int $now): void
    {
        $this->db->execute('UPDATE users SET failed_attempts=0,locked_until=NULL,first_login_at=COALESCE(first_login_at,?),last_login_at=? WHERE id=?',[$now,$now,$id]);
    }
    public function count(): int { return (int)$this->db->one('SELECT COUNT(*) AS n FROM users')['n']; }
    public function auditLog(): array { return $this->db->all('SELECT a.*,u.username AS actor_name FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.id DESC LIMIT 500'); }
    private function profileTable(string $role): ?string { return match($role) { 'student'=>'students','teacher'=>'teachers','guardian'=>'guardians','workplace'=>'officials',default=>null }; }
}
