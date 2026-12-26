<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Read-only projection. Never fetch journal content, private labels or exam names. */
final class ClassReportRepository
{
    private const MEMBERS = " FROM classroom_members m
        JOIN classrooms c ON c.id=m.classroom_id
        JOIN advisors a ON a.user_id=c.advisor_id AND a.active=1
        JOIN users s ON s.id=m.student_id AND s.role='student' ";
    private const RECORDS = "study_records r ON r.user_id=m.student_id AND r.id>m.record_floor
        AND r.studied_on BETWEEN GREATEST(DATE(m.joined_at),?) AND CURDATE() AND r.entry_kind<>'time' ";
    private const EXAMS = 'e.user_id=m.student_id AND e.id>m.exam_floor
        AND e.taken_on BETWEEN GREATEST(DATE(m.joined_at),?) AND CURDATE()';
    private const TOTALS = "COALESCE(SUM(r.question_count),0) questions,
        COALESCE(SUM(r.entry_kind='video'),0) videos,COALESCE(SUM(r.entry_kind='topic'),0) lessons,
        COALESCE(SUM(r.correct_answers),0) correct,COALESCE(SUM(r.wrong_answers),0) wrong,
        COALESCE(SUM(r.blank_answers),0) blanks";

    public function roster(int $advisor, int $class, string $start, ?int $member = null): array
    {
        $sql = 'SELECT m.id,m.joined_at,s.full_name,c.name classroom,c.id classroom_id,'.self::TOTALS.',
            COUNT(DISTINCT r.studied_on) study_days,MAX(r.studied_on) last_study,
            (SELECT COUNT(*) FROM practice_exams e WHERE '.self::EXAMS.') exams,
            (SELECT MAX(e.taken_on) FROM practice_exams e WHERE '.self::EXAMS.') last_exam'
            .self::MEMBERS.' LEFT JOIN '.self::RECORDS.' WHERE c.advisor_id=? AND c.id=?';
        $params = [$start,$start,$start,$advisor,$class];
        if ($member !== null) {
            $sql .= ' AND m.id=?';
            $params[] = $member;
        }
        $sql .= ' GROUP BY m.id,m.joined_at,m.student_id,m.exam_floor,s.full_name,c.name,c.id ORDER BY s.full_name,m.id';
        $q = Database::connection()->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }

    public function topics(int $advisor, int $class, string $start, ?int $member = null): array
    {
        $sql = "SELECT COALESCE(CONCAT(b.exam_type,' ',b.name),'Serbest çalışma') subject,
            COALESCE(t.name,'Özel başlıklar') topic,COUNT(DISTINCT m.id) students,".self::TOTALS
            .self::MEMBERS.' JOIN '.self::RECORDS.' LEFT JOIN topics t ON t.id=r.topic_id
            LEFT JOIN subjects b ON b.id=t.subject_id WHERE c.advisor_id=? AND c.id=?';
        $params = [$start,$advisor,$class];
        if ($member !== null) {
            $sql .= ' AND m.id=?';
            $params[] = $member;
        }
        $q = Database::connection()->prepare($sql.' GROUP BY b.id,b.exam_type,b.name,t.id,t.name
            ORDER BY questions DESC,videos DESC,lessons DESC,subject,topic');
        $q->execute($params);
        return $q->fetchAll();
    }

    public function exams(int $advisor, int $class, string $start, int $member): array
    {
        $q = Database::connection()->prepare('SELECT e.taken_on,e.format_label,e.question_count,
            COUNT(*)-COUNT(p.correct_answers) missing,
            SUM(4*CAST(p.correct_answers AS SIGNED)-CAST(p.wrong_answers AS SIGNED)) quarters'
            .self::MEMBERS.' JOIN practice_exams e ON '.self::EXAMS.'
            JOIN practice_exam_sections p ON p.exam_id=e.id WHERE c.advisor_id=? AND c.id=? AND m.id=?
            GROUP BY e.id,e.taken_on,e.format_label,e.question_count ORDER BY e.taken_on DESC,e.id DESC');
        $q->execute([$start,$advisor,$class,$member]);
        return $q->fetchAll();
    }
}
