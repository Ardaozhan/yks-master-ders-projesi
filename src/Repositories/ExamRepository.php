<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Database, StudyWrite};
use DomainException;
use PDO;

final class ExamRepository
{
    private const SUMMARY = 'SELECT e.*,
        (SELECT SUM(4*CAST(s.correct_answers AS SIGNED)-CAST(s.wrong_answers AS SIGNED)) FROM practice_exam_sections s WHERE s.exam_id=e.id) AS quarters,
        (SELECT COUNT(*) FROM practice_exam_sections s WHERE s.exam_id=e.id AND s.correct_answers IS NULL) AS missing
        FROM practice_exams e WHERE e.user_id=?';

    public function find(int $user, int $id): ?array
    {
        $db = Database::connection();
        $q = $db->prepare(self::SUMMARY.' AND e.id=?');
        $q->execute([$user,$id]);
        $exam = $q->fetch();
        if (!$exam) return null;
        $q = $db->prepare('SELECT * FROM practice_exam_sections WHERE exam_id=? ORDER BY sort_order');
        $q->execute([$id]);
        $exam['sections'] = array_column($q->fetchAll(), null, 'section_code');
        return $exam;
    }

    public function series(int $user): array
    {
        $q = Database::connection()->prepare('SELECT format_code, rules_year, question_count, MAX(format_label) label,
            MAX(taken_on) recent, MAX(id) last_id, COUNT(*) attempts FROM practice_exams WHERE user_id=?
            GROUP BY format_code,rules_year,question_count ORDER BY recent DESC,last_id DESC');
        $q->execute([$user]);
        return $q->fetchAll();
    }

    /** Limit history to the same rules and length. Chart points must include all expected sections. */
    public function history(int $user, ?array $series, int $offset = 0, bool $complete = false, ?array $before = null): array
    {
        $sql = self::SUMMARY;
        $params = [$user];
        if ($series) {
            $sql .= ' AND e.format_code=? AND e.rules_year=? AND e.question_count=?';
            array_push($params,$series['format_code'],$series['rules_year'],$series['question_count']);
        }
        if ($complete) {
            $sql .= ' AND NOT EXISTS (SELECT 1 FROM practice_exam_sections m WHERE m.exam_id=e.id AND m.correct_answers IS NULL)';
        }
        if ($before) {
            $sql .= ' AND (e.taken_on < ? OR (e.taken_on = ? AND e.id < ?))';
            array_push($params,$before['taken_on'],$before['taken_on'],$before['id']);
        }
        $limit = $before ? 1 : ($complete ? 8 : 13);
        $q = Database::connection()->prepare($sql.' ORDER BY e.taken_on DESC,e.id DESC LIMIT '.$limit.' OFFSET '.max(0,$offset));
        $q->execute($params);
        return $q->fetchAll();
    }

    public function forDates(int $user, string $first, string $last): array
    {
        $q = Database::connection()->prepare(self::SUMMARY.' AND e.taken_on BETWEEN ? AND ? ORDER BY e.taken_on DESC,e.id DESC');
        $q->execute([$user,$first,$last]);
        return $q->fetchAll();
    }

    public function save(int $user, ?int $id, int $revision, array $data, string $key): int
    {
        return StudyWrite::run($user, $id ? 'exam_edit' : 'exam_add', $key,
            static function (PDO $db) use ($user,$id,$revision,$data) {
                $values = [$data['taken_on'],$data['name'],$data['publisher'],$data['note'],$data['question_count']];
                if ($id === null) {
                    $db->prepare('INSERT INTO practice_exams
                        (taken_on,name,publisher,note,question_count,user_id,format_code,rules_year,format_label)
                        VALUES (?,?,?,?,?,?,?,?,?)')->execute([...$values,$user,$data['format_code'],$data['rules_year'],$data['format_label']]);
                    $id = (int)$db->lastInsertId();
                } else {
                    $update = $db->prepare('UPDATE practice_exams SET taken_on=?, name=?, publisher=?, note=?,
                        question_count=?, revision=revision+1 WHERE id=? AND user_id=? AND revision=? AND format_code=? AND rules_year=?');
                    $update->execute([...$values,$id,$user,$revision,$data['format_code'],$data['rules_year']]);
                    if (!$update->rowCount()) throw new DomainException('Bu deneme değişti. Son kaydı açıp tekrar dene.');
                    $db->prepare('DELETE FROM practice_exam_sections WHERE exam_id=?')->execute([$id]);
                }
                $insert = $db->prepare('INSERT INTO practice_exam_sections (exam_id,section_code,section_label,sort_order,
                    question_count,correct_answers,wrong_answers,blank_answers) VALUES (?,?,?,?,?,?,?,?)');
                foreach (array_values($data['sections']) as $order=>$row) {
                    $insert->execute([$id,$row['section_code'],$row['section_label'],$order,$row['question_count'],
                        $row['correct_answers'],$row['wrong_answers'],$row['blank_answers']]);
                }
                return $id;
            });
    }

    public function delete(int $user, int $id, int $revision): void
    {
        StudyWrite::run($user,'exam_delete',null,static function (PDO $db) use ($user,$id,$revision) {
            $q = $db->prepare('DELETE FROM practice_exams WHERE user_id=? AND id=? AND revision=?');
            $q->execute([$user,$id,$revision]);
            if (!$q->rowCount()) throw new DomainException('Deneme güncellendi. Silmeden önce son kaydı kontrol et.');
            return $id;
        });
    }
}
