<?php

declare(strict_types=1);

$validator = new App\Core\Validator();
check(isset($validator->profile(['full_name' => 'A', 'student_type' => 'bad'])['full_name']), 'profile name');
$errors = $validator->profile(['full_name' => 'Test User', 'student_type' => 'bad']);
check(isset($errors['student_type']), 'profile type');
$errors = $validator->profile(['full_name' => 'Test User', 'student_type' => 'grade12'], 'short');
check(isset($errors['password']), 'profile password');
check(isset($validator->profile(['full_name' => 'Test User', 'student_type' => 'grade12'], '0')['password']),
    'profile numeric password');

if (is_file(dirname(__DIR__) . '/config/config.php')) {
    $db = App\Core\Database::connection();
    $db->beginTransaction();
    try {
        $suffix = bin2hex(random_bytes(8));
        $sql = 'INSERT INTO users (full_name,email,password_hash,role,student_type) '
            . "VALUES (?, ?, ?, 'student', 'grade12')";
        $stmt = $db->prepare($sql);
        $stmt->execute(['Test User', "feature-$suffix@test.local", 'hash']);
        $user = (int) $db->lastInsertId();
        $stmt->execute(['Test Other', "feature-other-$suffix@test.local", 'hash']);
        $other = (int) $db->lastInsertId();
        $topic = $db->query('SELECT t.id, t.subject_id FROM topics t JOIN subjects s ON s.id=t.subject_id '
            . 'WHERE t.is_active=1 AND s.is_active=1 ORDER BY t.sort_order,t.id LIMIT 1')->fetch();
        $progress = new App\Repositories\ProgressRepository();
        $progress->set($user, (int) $topic['id'], 'done');
        check($progress->forSubject($user, (int) $topic['subject_id'])[0]['status'] === 'done', 'progress upsert');
        $progress->set($user, (int) $topic['id'], 'not_started');
        check($progress->forSubject($user, (int) $topic['subject_id'])[0]['status'] === 'not_started', 'progress undo');
        $plan = (new App\Repositories\PlanRepository())->create($user, [
            'topic_id' => $topic['id'], 'date' => date('Y-m-d'), 'target_minutes' => 30, 'note' => '',
        ]);
        $history = new App\Repositories\HistoryRepository();
        check($history->findForUser($plan, $other) === null, 'history ownership');
        check($history->count($user, ['ders' => (string) $topic['subject_id']]) === 1, 'history subject filter');
        check($history->count($user, ['ders' => '999999999']) === 0, 'history subject exclusion');
    } catch (Throwable $error) {
        check(false, 'student features transaction: ' . $error->getMessage());
    } finally {
        $db->rollBack();
    }
}
