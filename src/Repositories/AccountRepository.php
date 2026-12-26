<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Auth,Database};
use DomainException;
use PDO;
use Throwable;

final class AccountRepository
{
    public function issue(array $user): string
    {
        $code = strtoupper(bin2hex(random_bytes(16)));
        $q = Database::connection()->prepare("UPDATE users SET recovery_hash=?,recovery_expires=DATE_ADD(CURDATE(),INTERVAL 1 YEAR)
            WHERE id=? AND role='student' AND auth_version=?");
        $q->execute([Auth::hash($code),$user['id'],$user['auth_version']]);
        if (!$q->rowCount()) throw new DomainException('Oturumun değişti. Yeniden giriş yap.');
        return implode('-',str_split($code,4));
    }

    public function recover(string $email, string $code, string $password): bool
    {
        $user = (new UserRepository())->findByEmail($email);
        $code = strtoupper(str_replace(['-',' '],'',$code));
        $hash = $user['recovery_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = Auth::verify($code,$hash);
        if (!$valid || !$user || $user['role']!=='student' || !$user['recovery_hash']
            || $user['recovery_expires']<date('Y-m-d') || !preg_match('/^[A-F0-9]{32}$/D',$code)) return false;
        $q = Database::connection()->prepare("UPDATE users SET password_hash=?, auth_version=auth_version+1,
            recovery_hash=NULL,recovery_expires=NULL WHERE id=? AND role='student' AND auth_version=?
            AND BINARY recovery_hash=? AND recovery_expires>=CURDATE()");
        $q->execute([Auth::hash($password),$user['id'],$user['auth_version'],$hash]);
        return $q->rowCount()===1;
    }

    public function delete(array $user): void
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $id = (int)$user['id'];
            $q = $db->prepare("SELECT id FROM users WHERE id=? AND role='student' AND auth_version=? FOR UPDATE");
            $q->execute([$id,$user['auth_version']]);
            if (!$q->fetchColumn()) throw new DomainException('Oturumun değişti. Yeniden giriş yap.');
            foreach (['study_records','study_plans','student_topic_progress'] as $table) {
                $db->prepare("DELETE FROM $table WHERE user_id=?")->execute([$id]);
            }
            $db->prepare('DELETE FROM login_attempts WHERE email IN (?,?,?,?)')->execute([
                $user['email'],'profile:'.$id,'recover:'.hash('sha256',strtolower($user['email'])),
                'register:'.hash('sha256',$user['email']),
            ]);
            $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** Build a consistent snapshot before sending any bytes. Photos are read one at a time. */
    public function download(array $user): void
    {
        $db = Database::connection();
        $id = (int)$user['id'];
        $stream = fopen('php://temp/maxmemory:2097152','w+b');
        if (!$stream) throw new DomainException('Dosya hazırlanamadı.');
        $write = static function (string $text) use ($stream): void {
            if (fwrite($stream,$text)!==strlen($text)) throw new DomainException('Dosya oluşturulamadı. Tekrar dene.');
        };
        $json = static fn ($row) => json_encode($row,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $db->beginTransaction();
        try {
            $q = $db->prepare("SELECT id,full_name,email,student_type,created_at,updated_at FROM users
                WHERE id=? AND auth_version=? AND role='student'");
            $q->execute([$id,$user['auth_version']]);
            $account = $q->fetch();
            if (!$account) throw new DomainException('Oturumun değişti. Yeniden giriş yap.');
            $write('{"version":1,"exported_at":'.$json(date(DATE_ATOM)).',"profile":'.$json($account));
            $queries = [
                'classroom_membership'=>'SELECT i.name institution,c.name classroom,m.joined_at FROM classroom_members m
                    JOIN classrooms c ON c.id=m.classroom_id JOIN advisors a ON a.user_id=c.advisor_id
                    JOIN institutions i ON i.id=a.institution_id WHERE m.student_id=?',
                'study_plans'=>'SELECT * FROM study_plans WHERE user_id=?',
                'study_records'=>'SELECT * FROM study_records WHERE user_id=?',
                'study_preferences'=>'SELECT * FROM study_preferences WHERE user_id=?',
                'student_topic_progress'=>'SELECT * FROM student_topic_progress WHERE user_id=?',
                'student_goals'=>'SELECT * FROM student_goals WHERE user_id=?',
                'subject_targets'=>'SELECT * FROM subject_targets WHERE user_id=?',
                'learning_resources'=>'SELECT * FROM learning_resources WHERE user_id=?',
                'practice_exams'=>'SELECT * FROM practice_exams WHERE user_id=?',
                'practice_exam_sections'=>'SELECT s.* FROM practice_exam_sections s JOIN practice_exams e ON e.id=s.exam_id WHERE e.user_id=?',
                'mistakes'=>'SELECT * FROM mistakes WHERE user_id=?',
                'mistake_attempts'=>'SELECT a.* FROM mistake_attempts a JOIN mistakes m ON m.id=a.mistake_id WHERE m.user_id=?',
                'suggestion_choices'=>'SELECT * FROM suggestion_choices WHERE user_id=?',
                'mistake_images'=>'SELECT i.mistake_id FROM mistake_images i JOIN mistakes m ON m.id=i.mistake_id WHERE m.user_id=?',
                'catalog'=>'SELECT t.id topic_id,t.name topic,s.id subject_id,s.name subject,s.exam_type
                    FROM subjects s LEFT JOIN topics t ON t.subject_id=s.id',
            ];
            $photo = $db->prepare('SELECT i.jpeg FROM mistake_images i JOIN mistakes m ON m.id=i.mistake_id WHERE m.user_id=? AND i.mistake_id=?');
            foreach ($queries as $name=>$sql) {
                $write(','.$json($name).':[');
                $q = $db->prepare($sql);
                $q->execute($name==='catalog' ? [] : [$id]);
                $separator = '';
                while ($row=$q->fetch(PDO::FETCH_ASSOC)) {
                    if ($name==='mistake_images') {
                        $photo->execute([$id,$row['mistake_id']]);
                        $row['jpeg_base64']=base64_encode($photo->fetchColumn());
                    }
                    $write($separator.$json($row));
                    $separator=',';
                }
                $write(']');
            }
            $write('}');
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            fclose($stream);
            throw $e;
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="yks-master-'.date('Y-m-d').'.json"');
        header('Cache-Control: private, no-store');
        header('Content-Length: '.ftell($stream));
        rewind($stream);
        fpassthru($stream);
        fclose($stream);
    }
}
