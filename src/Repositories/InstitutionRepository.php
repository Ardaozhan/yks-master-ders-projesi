<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use DomainException;
use PDO;
use Throwable;

final class InstitutionRepository
{
    private PDO $db;
    private const CLASSROOM = " JOIN classrooms c ON c.id=%s.classroom_id
        JOIN advisors a ON a.user_id=c.advisor_id AND a.active=1
        JOIN users u ON u.id=a.user_id AND u.role='advisor'
        JOIN institutions i ON i.id=a.institution_id ";
    private const INVITE_ERROR = 'Davet bulunamadı. Kod kullanılmış, iptal edilmiş veya süresi dolmuş olabilir.';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function classrooms(int $advisor): array
    {
        $q = $this->db->prepare('SELECT c.id,c.name,i.name institution,COUNT(m.id) students
            FROM classrooms c JOIN advisors a ON a.user_id=c.advisor_id AND a.active=1
            JOIN institutions i ON i.id=a.institution_id LEFT JOIN classroom_members m ON m.classroom_id=c.id
            WHERE c.advisor_id=? GROUP BY c.id,c.name,i.name ORDER BY c.name,c.id');
        $q->execute([$advisor]);
        return array_column($q->fetchAll(), null, 'id');
    }

    public function createClass(int $advisor, string $name): int
    {
        if ($name==='' || !mb_check_encoding($name,'UTF-8') || mb_strlen($name)>60 || preg_match('/\p{C}/u',$name)) {
            throw new DomainException('1 ile 60 karakter arasında bir sınıf adı girin.');
        }
        $q = $this->db->prepare('INSERT INTO classrooms (advisor_id,name) SELECT user_id,? FROM advisors WHERE user_id=? AND active=1');
        try {
            $q->execute([$name,$advisor]);
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
            throw new DomainException('Bu isimde bir sınıfınız zaten var.');
        }
        if (!$q->rowCount()) throw new DomainException('Danışman hesabı etkin değil.');
        return (int)$this->db->lastInsertId();
    }

    public function invite(int $advisor, int $class): array
    {
        $code = bin2hex(random_bytes(12));
        $q = $this->db->prepare('INSERT INTO classroom_invites (classroom_id,code_hash,expires_at)
            SELECT c.id,?,DATE_ADD(NOW(),INTERVAL 24 HOUR) FROM classrooms c
            JOIN advisors a ON a.user_id=c.advisor_id AND a.active=1 WHERE c.id=? AND c.advisor_id=?');
        $q->execute([hash('sha256',$code),$class,$advisor]);
        if (!$q->rowCount()) throw new DomainException('Sınıf bulunamadı.');
        return ['id'=>(int)$this->db->lastInsertId(),'class'=>$class,'code'=>implode('-',str_split($code,6))];
    }

    public function pending(int $advisor, int $class): array
    {
        $q = $this->db->prepare('SELECT v.id,v.expires_at FROM classroom_invites v
            JOIN classrooms c ON c.id=v.classroom_id WHERE c.advisor_id=? AND c.id=? AND v.expires_at>NOW() ORDER BY v.id DESC');
        $q->execute([$advisor,$class]);
        return $q->fetchAll();
    }

    public function remove(int $advisor, int $class, int $id, bool $invite): void
    {
        $table = $invite ? 'classroom_invites' : 'classroom_members';
        $q = $this->db->prepare("DELETE t FROM $table t JOIN classrooms c ON c.id=t.classroom_id
            JOIN advisors a ON a.user_id=c.advisor_id AND a.active=1 WHERE t.id=? AND c.id=? AND c.advisor_id=?");
        $q->execute([$id,$class,$advisor]);
        if (!$q->rowCount()) throw new DomainException('Bağlantı veya davet bulunamadı.');
    }

    public function membership(int $student): ?array
    {
        $q = $this->db->prepare('SELECT m.id,m.joined_at,c.name classroom,u.full_name advisor,i.name institution
            FROM classroom_members m'.sprintf(self::CLASSROOM,'m').'WHERE m.student_id=?');
        $q->execute([$student]);
        return $q->fetch() ?: null;
    }

    public function preview(string $input): array
    {
        $code = strtolower(str_replace(['-',' '],'',$input));
        if (!preg_match('/^[a-f0-9]{24}$/D',$code)) throw new DomainException(self::INVITE_ERROR);
        $q = $this->db->prepare('SELECT v.id,v.code_hash,c.name classroom,u.full_name advisor,i.name institution
            FROM classroom_invites v'.sprintf(self::CLASSROOM,'v').'WHERE v.code_hash=? AND v.expires_at>NOW()');
        $q->execute([hash('sha256',$code)]);
        return $q->fetch() ?: throw new DomainException(self::INVITE_ERROR);
    }

    public function join(int $student, int $invite, string $digest): void
    {
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare("SELECT id FROM users WHERE id=? AND role='student' FOR UPDATE");
            $q->execute([$student]);
            if (!$q->fetchColumn() || $this->membership($student)) {
                throw new DomainException('Önce mevcut kurum bağlantını sonlandır.');
            }
            $q = $this->db->prepare('SELECT v.classroom_id FROM classroom_invites v'.sprintf(self::CLASSROOM,'v')
                .'WHERE v.id=? AND v.code_hash=? AND v.expires_at>NOW() FOR UPDATE');
            $q->execute([$invite,$digest]);
            $class = $q->fetchColumn();
            if (!$class) throw new DomainException(self::INVITE_ERROR);
            // Same-second entries may precede consent. Keep a per-student boundary for each stream.
            $q = $this->db->prepare('INSERT INTO classroom_members (classroom_id,student_id,record_floor,exam_floor)
                VALUES (?,?,(SELECT COALESCE(MAX(id),0) FROM study_records WHERE user_id=?),
                    (SELECT COALESCE(MAX(id),0) FROM practice_exams WHERE user_id=?))');
            $q->execute([$class,$student,$student,$student]);
            $this->db->prepare('DELETE FROM classroom_invites WHERE id=?')->execute([$invite]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function leave(int $student, int $membership): void
    {
        $q = $this->db->prepare('DELETE FROM classroom_members WHERE id=? AND student_id=?');
        $q->execute([$membership,$student]);
        if (!$q->rowCount()) throw new DomainException('Bağlantı değişti. Sayfayı yenile.');
    }
}
