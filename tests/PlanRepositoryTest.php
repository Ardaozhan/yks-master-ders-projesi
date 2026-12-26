<?php

declare(strict_types=1);

if (is_file(dirname(__DIR__) . '/config/config.php')) {
    $db = App\Core\Database::connection();
    $db->beginTransaction();
    try {
        $suffix = bin2hex(random_bytes(8));
        $stmt = $db->prepare(
            "INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?, ?, ?, 'student', 'grade12')"
        );
        $stmt->execute(['Test A', "plan-a-$suffix@test.local", password_hash('test-password', PASSWORD_DEFAULT)]);
        $userA = (int) $db->lastInsertId();
        $stmt->execute(['Test B', "plan-b-$suffix@test.local", password_hash('test-password', PASSWORD_DEFAULT)]);
        $userB = (int) $db->lastInsertId();
        $topic = $db->query('SELECT id FROM topics WHERE is_active=1 LIMIT 1')->fetchColumn();
        $repo = new App\Repositories\PlanRepository();
        $data = ['topic_id' => $topic, 'date' => '2026-11-22', 'target_minutes' => 30, 'note' => 'plan note'];
        $rangeIds = [];
        foreach (['2026-11-15', '2026-11-16', '2026-11-22', '2026-11-23'] as $date) {
            $data['date'] = $date;
            $rangeIds[$date] = $repo->create($userA, $data);
        }
        $data['date'] = '2026-11-16';
        $repo->create($userB, $data);
        $range = $repo->forRange($userA, '2026-11-16', '2026-11-22');
        check(array_map('intval', array_column($range, 'id')) === [$rangeIds['2026-11-16'], $rangeIds['2026-11-22']],
            'plan range includes bounds and excludes other dates and users');
        check(isset($range[0]['subject_name'], $range[0]['topic_name'], $range[0]['target_minutes'], $range[0]['status'])
            && array_key_exists('actual_minutes', $range[0]), 'plan range includes display fields');
        $data['date'] = '2026-11-22';
        $planId = $repo->create($userA, $data);
        check($repo->findForUser($planId, $userB) === null, 'plan owner isolation');
        check($repo->update($planId, $userB, $data) === 0, 'plan update owner isolation');
        check($repo->delete($planId, $userB) === 0, 'plan delete owner isolation');
        $repo->changeStatus($planId, $userA, ['status' => 'completed', 'actual_minutes' => '20', 'note' => 'not']);
        $saved = $repo->findForUser($planId, $userA);
        check($saved['note'] === 'plan note' && $saved['record_note'] === 'not', 'status preserves plan note');
        $data['note'] = 'edited plan';
        $repo->update($planId, $userA, $data);
        $saved = $repo->findForUser($planId, $userA);
        check($saved['note'] === 'edited plan' && $saved['record_note'] === 'not', 'plan edit preserves record note');
        $subjectStmt = $db->prepare('INSERT INTO subjects (exam_type, name) VALUES (?, ?)');
        $topicStmt = $db->prepare('INSERT INTO topics (subject_id, name) VALUES (?, ?)');
        foreach (['TYT', 'AYT'] as $examType) {
            $subjectStmt->execute([$examType, 'Same subject ' . $suffix]);
            $topicStmt->execute([(int) $db->lastInsertId(), 'Test topic']);
            $data['topic_id'] = (int) $db->lastInsertId();
            $newPlan = $repo->create($userA, $data);
            $repo->changeStatus($newPlan, $userA, ['status' => 'completed', 'actual_minutes' => '0', 'note' => '']);
        }
        $summary = new App\Repositories\SummaryRepository();
        $matching = array_values(array_filter($summary->bySubject($userA, '2026-11-16', '2026-11-22'),
            fn ($row) => $row['name'] === 'Same subject ' . $suffix));
        $types = array_column($matching, 'exam_type');
        sort($types);
        check($types === ['AYT', 'TYT'], 'weekly subjects remain separate by exam type');
        $completed = $summary->completed($userA, '2026-11-16', '2026-11-22');
        $matching = array_values(array_filter($completed, fn ($row) => $row['subject'] === 'Same subject ' . $suffix));
        $types = array_column($matching, 'exam_type');
        sort($types);
        check($types === ['AYT', 'TYT'], 'weekly completed subjects include exam type');
        $totals = (new App\Repositories\SummaryRepository())->totals($userA, '2026-11-16', '2026-11-22');
        check((int) $totals['actual'] === 20, 'weekly actual total');
        $repo->changeStatus($planId, $userA, ['status' => 'planned', 'actual_minutes' => '', 'note' => 'not']);
        $stmt = $db->prepare('SELECT COUNT(*) FROM study_records WHERE plan_id=?');
        $stmt->execute([$planId]);
        check((int) $stmt->fetchColumn() === 1, 'reset preserves the study record');
        check($repo->findForUser($planId, $userA)['note'] === 'edited plan', 'planned preserves plan note');
        $sessions = new App\Repositories\StudyRepository();
        $data['topic_id'] = $topic;
        $data['date'] = '2026-12-27';
        $data['target_minutes'] = 45;
        $id = $repo->create($userA, $data);
        $item = ['plan_id' => $id, 'date' => $data['date'], 'actual_minutes' => 10, 'note' => 'A'];
        $key = bin2hex(random_bytes(16));
        $first = $sessions->add($userA, $item, $key);
        check($first === $sessions->add($userA, $item, $key), 'duplicate session ignored');
        $sessions->add($userA, $item, bin2hex(random_bytes(16)));
        $total = $summary->totals($userA, $data['date'], $data['date']);
        check((int) $total['target'] === 45 && (int) $total['actual'] === 20, 'two sessions one target');
        $move = bin2hex(random_bytes(16));
        $next = $repo->carry($id, $userA, '2026-12-27', '2026-12-28', $move);
        check($next === $repo->carry($id, $userA, '2026-12-27', '2026-12-28', $move), 'duplicate carry ignored');
        $sunday = $summary->totals($userA, '2026-12-21', '2026-12-27');
        $monday = $summary->totals($userA, '2026-12-28', '2027-01-03');
        check((int) $sunday['target'] === 20 && (int) $sunday['actual'] === 20
            && (int) $monday['target'] === 25 && (int) $monday['actual'] === 0, 'carry across ISO week');
        $repo->delete($id, $userA);
        check(count($sessions->between($userA, $data['date'], $data['date'])) === 2, 'deleting plan keeps sessions');
        check(!$sessions->between($userB, $data['date'], $data['date']), 'session ownership');
        $sessions->add($userA, ['date' => '2026-12-28','actual_minutes' => 15,'title' => 'Okuma','note' => ''], bin2hex(random_bytes(16)));
        check((int) $summary->totals($userA, '2026-12-28', '2026-12-28')['actual'] === 15, 'unplanned session counted');
    } catch (Throwable $error) {
        check(false, 'plan repository transaction: ' . $error->getMessage());
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
}
