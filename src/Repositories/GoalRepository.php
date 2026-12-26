<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Database, StudyWrite};
use PDO;

final class GoalRepository
{
    public function profile(int $user): array
    {
        $q = Database::connection()->prepare('SELECT * FROM student_goals WHERE user_id=?');
        $q->execute([$user]);
        return $q->fetch() ?: [];
    }

    public function targets(int $user): array
    {
        $q = Database::connection()->prepare('SELECT g.*, s.name, s.exam_type, s.is_active FROM subject_targets g
            JOIN subjects s ON s.id=g.subject_id WHERE g.user_id=? ORDER BY s.exam_type DESC,s.sort_order,s.id');
        $q->execute([$user]);
        return array_column($q->fetchAll(), null, 'subject_id');
    }

    /** Empty values remove a goal. Subjects absent from the submitted form stay unchanged. */
    public function save(int $user, array $profile, array $targets): void
    {
        StudyWrite::run($user, 'goals', null, static function (PDO $db) use ($user, $profile, $targets) {
            $db->prepare('DELETE FROM student_goals WHERE user_id=?')->execute([$user]);
            if (array_filter($profile, static fn ($value) => $value !== '')) {
                $db->prepare('INSERT INTO student_goals (user_id,exam_year,track,university,department,target_rank)
                    VALUES (?,?,?,?,?,?)')->execute([$user, $profile['exam_year'] ?: null, $profile['track'] ?: null,
                        $profile['university'] ?: null, $profile['department'] ?: null, $profile['target_rank'] ?: null]);
            }
            $clear = $db->prepare('DELETE FROM subject_targets WHERE user_id=? AND subject_id=?');
            $insert = $db->prepare('INSERT INTO subject_targets (user_id,subject_id,weekly_questions,target_net) VALUES (?,?,?,?)');
            foreach ($targets as $id => $goal) {
                $clear->execute([$user,$id]);
                if ($goal['weekly_questions'] !== '' || $goal['target_net'] !== '') {
                    $insert->execute([$user,$id,$goal['weekly_questions'] ?: null,
                        $goal['target_net'] === '' ? null : $goal['target_net']]);
                }
            }
            return $user;
        });
    }
}
