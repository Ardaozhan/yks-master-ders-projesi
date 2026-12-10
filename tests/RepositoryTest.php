<?php

declare(strict_types=1);

if (is_file(dirname(__DIR__) . '/config/config.php')) {
    try {
        $subjects = (new App\Repositories\SubjectRepository())->search('TYT', 'Türkçe');
        check(count($subjects) > 0, 'database subject search');
        $topics = (new App\Repositories\TopicRepository())->forSubject((int) $subjects[0]['id']);
        check(count($topics) > 0, 'database topic lookup');
    } catch (Throwable $error) {
        check(false, 'database repository: ' . $error->getMessage());
    }
}
