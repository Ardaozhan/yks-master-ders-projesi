<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

if ($argc !== 3 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL) || strlen($argv[1]) > 254
    || trim($argv[2]) === '' || mb_strlen(trim($argv[2]), 'UTF-8') > 100) {
    fwrite(STDERR, "Usage: php database/demo_seed.php email \"Full Name\"\n");
    exit(1);
}

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        require dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});

/** Load active topics by subject identity, with stable ordering for reproducibility. */
function loadTopics(PDO $db): array
{
    $subjects = [
        ['TYT', 'Matematik'], ['TYT', 'Türkçe'], ['TYT', 'Fizik'],
        ['AYT', 'Matematik'], ['AYT', 'Kimya'],
    ];
    $query = $db->prepare(
        'SELECT t.id FROM topics t JOIN subjects s ON s.id = t.subject_id '
        . 'WHERE s.exam_type = ? AND s.name = ? AND s.is_active = 1 AND t.is_active = 1 '
        . 'ORDER BY t.sort_order, t.id'
    );
    $topics = [];
    foreach ($subjects as [$exam, $name]) {
        $query->execute([$exam, $name]);
        $ids = $query->fetchAll(PDO::FETCH_COLUMN);
        if (count($ids) < 4) {
            throw new RuntimeException("Not enough active topics for $exam $name.");
        }
        $topics[] = $ids;
    }
    return $topics;
}

/** Insert one plan and its record when study has started. */
function addPlan(PDO $db, int $userId, array $topics, string $date, string $status, int $index): bool
{
    $subjectTopics = $topics[$index % count($topics)];
    $topicId = $subjectTopics[mt_rand(0, count($subjectTopics) - 1)];
    $target = mt_rand(2, 8) * 15;
    $notes = [null, null, null, 'Paragraf sorularında süre yetmedi', 'Konu tekrarı yapıldı',
        'Yanlış sorular tekrar çözülecek'];
    $note = $notes[mt_rand(0, count($notes) - 1)];
    $plan = $db->prepare(
        'INSERT INTO study_plans (user_id, topic_id, plan_date, target_minutes, note, status) '
        . 'VALUES (?, ?, ?, ?, ?, ?)'
    );
    $plan->execute([$userId, $topicId, $date, $target, $note, $status]);
    if ($status === 'planned') {
        return false;
    }
    $actual = $status === 'completed' ? (int) round($target * mt_rand(80, 120) / 100) : mt_rand(10, $target);
    $record = $db->prepare('INSERT INTO study_records (user_id, topic_id, plan_id, actual_minutes, studied_on) VALUES (?, ?, ?, ?, ?)');
    $record->execute([$userId, $topicId, (int) $db->lastInsertId(), $actual, $date]);
    return true;
}

/** Create plans for the current and two previous calendar weeks. */
function seedPlans(PDO $db, int $userId, array $topics, DateTimeImmutable $today): array
{
    [$monday] = App\Core\Week::range($today->format('Y-m-d'));
    $counts = [];
    $records = 0;
    $index = 0;
    for ($week = 2; $week >= 0; $week--) {
        $start = $monday->modify("-$week weeks");
        $counts[$start->format('Y-m-d')] = 0;
        if ($week > 0) {
            $total = mt_rand(8, 12);
            for ($i = 0; $i < $total; $i++) {
                $date = $start->modify('+' . ($i % 7) . ' days')->format('Y-m-d');
                $status = $i < 2 ? 'planned' : 'completed';
                $records += (int) addPlan($db, $userId, $topics, $date, $status, $index++);
                $counts[$start->format('Y-m-d')]++;
            }
            continue;
        }
        for ($day = $start; $day <= $today; $day = $day->modify('+1 day')) {
            $isToday = $day->format('Y-m-d') === $today->format('Y-m-d');
            $statuses = $isToday ? ['completed', 'in_progress', 'planned'] : ['completed', 'completed'];
            if (!$isToday && mt_rand(0, 1)) {
                $statuses[] = mt_rand(0, 2) === 0 ? 'planned' : 'completed';
            }
            foreach ($statuses as $status) {
                $records += (int) addPlan($db, $userId, $topics, $day->format('Y-m-d'), $status, $index++);
                $counts[$start->format('Y-m-d')]++;
            }
        }
    }
    return [$counts, $records];
}

/** Distribute sixteen distinct progress rows across the selected subjects. */
function seedProgress(PDO $db, int $userId, array $topics): int
{
    $selected = [];
    $topicsWithSpare = [];
    foreach ($topics as $subjectTopics) {
        shuffle($subjectTopics);
        $selected = array_merge($selected, array_slice($subjectTopics, 0, 3));
        $topicsWithSpare[] = $subjectTopics[3];
    }
    $selected[] = $topicsWithSpare[mt_rand(0, count($topicsWithSpare) - 1)];
    shuffle($selected);
    $insert = $db->prepare('INSERT INTO student_topic_progress (user_id, topic_id, status) VALUES (?, ?, ?)');
    foreach ($selected as $index => $topicId) {
        $insert->execute([$userId, $topicId, $index < 10 ? 'done' : 'in_progress']);
    }
    return count($selected);
}

fwrite(STDERR, "Password (stdin): ");
$password = rtrim((string) fgets(STDIN), "\r\n");
if ($passwordErrors = (new App\Core\Validator())->password($password)) {
    fwrite(STDERR, $passwordErrors['password'] . "\n");
    exit(1);
}

mt_srand(2026);
$db = null;
try {
    $db = App\Core\Database::connection();
    $db->beginTransaction();
    $check = $db->prepare('SELECT id FROM users WHERE email = ?');
    $check->execute([$argv[1]]);
    if ($check->fetch()) {
        throw new DomainException('Email already exists.');
    }
    $topics = loadTopics($db);
    $insert = $db->prepare(
        "INSERT INTO users (email, full_name, password_hash, role, student_type) "
        . "VALUES (?, ?, ?, 'student', 'graduate')"
    );
    $insert->execute([$argv[1], trim($argv[2]), password_hash($password, PASSWORD_DEFAULT)]);
    $userId = (int) $db->lastInsertId();
    [$weeks, $records] = seedPlans($db, $userId, $topics, new DateTimeImmutable('today'));
    $progress = seedProgress($db, $userId, $topics);
    $db->commit();
    echo "User ID: $userId\n";
    foreach ($weeks as $week => $count) {
        echo "Week starting $week: $count plans\n";
    }
    echo "Records: $records\nProgress rows: $progress\n";
} catch (Throwable $e) {
    if ($db !== null && $db->inTransaction()) {
        $db->rollBack();
    }
    $duplicate = $e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062;
    $message = $duplicate ? 'Email already exists.' : $e->getMessage();
    fwrite(STDERR, "Unable to create demo data: $message\n");
    exit(1);
}
