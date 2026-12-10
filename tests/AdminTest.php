<?php

declare(strict_types=1);

$validator = new App\Core\AdminValidator();
check(isset($validator->validate(['name' => 'A', 'exam_type' => 'TYT', 'sort_order' => '0'], true)['name']),
    'admin name minimum');
check(isset($validator->validate(['name' => str_repeat('a', 101), 'sort_order' => '0'], false)['name']),
    'admin name maximum');
check(isset($validator->validate(['name' => 'Test', 'exam_type' => 'invalid', 'sort_order' => '0'], true)['exam_type']),
    'admin exam type');
check(isset($validator->validate(['name' => 'Test', 'sort_order' => '-1'], false)['sort_order']),
    'admin sort order');

if (is_file(dirname(__DIR__) . '/config/config.php')) {
    $db = App\Core\Database::connection();
    $db->beginTransaction();
    try {
        $repo = new App\Repositories\AdminRepository();
        $subject = ['exam_type' => 'TYT', 'name' => 'Test ' . bin2hex(random_bytes(8)), 'sort_order' => '0'];
        $subjectId = $repo->save('subject', $subject, 0);
        check($repo->duplicate('subject', $subject, 0), 'admin duplicate subject');
        check(!$repo->duplicate('subject', $subject, $subjectId), 'admin own subject not duplicate');
        $topic = ['subject_id' => $subjectId, 'name' => 'Test topic', 'sort_order' => '0'];
        $topicId = $repo->save('topic', $topic, 0);
        check($repo->duplicate('topic', $topic, 0), 'admin duplicate topic');
        $stmt = $db->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES (?, ?, ?, 'student')");
        $stmt->execute(['Test User', bin2hex(random_bytes(8)) . '@test.local', 'hash']);
        $userId = (int) $db->lastInsertId();
        $planId = (new App\Repositories\PlanRepository())->create($userId, [
            'topic_id' => $topicId, 'date' => date('Y-m-d'), 'target_minutes' => 30, 'note' => '',
        ]);
        check($repo->toggle('topic', $topicId) && !(int) $repo->find('topic', $topicId)['is_active'],
            'admin toggle inactive');
        check((new App\Repositories\TopicRepository())->forSubject($subjectId) === [], 'inactive topic hidden');
        $history = (new App\Repositories\HistoryRepository())->findForUser($planId, $userId);
        check($history['topic_name'] === $topic['name'],
            'inactive topic remains in history');
        check($repo->toggle('topic', $topicId) && (int) $repo->find('topic', $topicId)['is_active'] === 1,
            'admin toggle active');
    } catch (Throwable $error) {
        check(false, 'admin transaction: ' . $error->getMessage());
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
}
