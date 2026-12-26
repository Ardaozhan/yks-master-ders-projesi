<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Database,GrowthReport,StudyWrite};
use DateTimeImmutable;
use DomainException;
use PDO;

final class GrowthRepository
{
    public function report(int $user, array $range): array
    {
        $db = Database::connection();
        $q = $db->prepare("SELECT r.id,r.entry_kind,r.studied_on,r.topic_id,r.video_title,r.question_count,
            r.correct_answers,r.wrong_answers,r.blank_answers,t.name AS topic_name,s.id AS subject_id,
            s.name AS subject_name,s.exam_type,c.source_version,c.hidden_until
            FROM study_records r
            LEFT JOIN topics t ON t.id=r.topic_id
            LEFT JOIN subjects s ON s.id=t.subject_id
            LEFT JOIN suggestion_choices c ON c.user_id=r.user_id AND c.video_id=r.id
            WHERE r.user_id=? AND r.studied_on BETWEEN ? AND ? AND r.entry_kind IN ('questions','video','topic')
            ORDER BY r.studied_on DESC,r.id DESC");
        $q->execute([$user,$range['previousStart'],$range['end']]);
        $activity = GrowthReport::activity($range,$q->fetchAll());

        // A pending review is still relevant when its original deadline predates the chart.
        $q = $db->prepare('SELECT m.id,m.question,m.topic_label,m.review_on,m.revision,c.source_version,c.hidden_until
            FROM mistakes m LEFT JOIN suggestion_choices c ON c.user_id=m.user_id AND c.mistake_id=m.id
            WHERE m.user_id=? AND m.review_on<? ORDER BY m.review_on,m.id');
        $q->execute([$user,$range['end']]);
        $overdue = $q->fetchAll();
        $suggestions = GrowthReport::suggestions($activity['videos'],$overdue,$range['end']);
        return $activity + compact('suggestions','overdue');
    }

    /** Resolve the submitted key against the student's current report, including the source version. */
    public function decide(int $user, array $range, string $key, string $version, string $decision): void
    {
        StudyWrite::run($user,'suggestion',null,function (PDO $db) use ($user,$range,$key,$version,$decision) {
            $groups = $this->report($user,$range)['suggestions'];
            $item = $groups[$decision==='restore' ? 'hidden' : 'active'][$key] ?? null;
            if (!$item || $version!==$item['version'] || !in_array($decision,['tomorrow','dismiss','restore'],true)) {
                throw new DomainException('Öneri değişmiş olabilir. Sayfayı yenile ve tekrar dene.');
            }
            $video = $item['type']==='video';
            if ($decision==='restore') {
                $field = $video ? 'video_id' : 'mistake_id';
                $db->prepare("DELETE FROM suggestion_choices WHERE user_id=? AND $field=?")->execute([$user,$item['id']]);
            } else {
                $until = $decision==='tomorrow'
                    ? (new DateTimeImmutable($range['end']))->modify('+1 day')->format('Y-m-d') : null;
                $db->prepare('INSERT INTO suggestion_choices (user_id,video_id,mistake_id,source_version,hidden_until)
                    VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE source_version=?,hidden_until=?')
                    ->execute([$user,$video ? $item['id'] : null,$video ? null : $item['id'],$version,$until,$version,$until]);
            }
            return (int)$item['id'];
        });
    }
}
