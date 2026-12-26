CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(100) NOT NULL, email VARCHAR(254) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, role ENUM('student','admin','advisor') NOT NULL, student_type ENUM('grade12','graduate') NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE IF NOT EXISTS login_attempts (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, email VARCHAR(255) NOT NULL, ip_address VARCHAR(45) NOT NULL,
 attempted_at DATETIME NOT NULL, INDEX (email, attempted_at), INDEX (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE subjects (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, exam_type ENUM('TYT','AYT') NOT NULL, name VARCHAR(100) NOT NULL,
 is_active BOOLEAN NOT NULL DEFAULT TRUE, sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE topics (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, subject_id BIGINT UNSIGNED NOT NULL, name VARCHAR(150) NOT NULL,
 sort_order INT NOT NULL DEFAULT 0, is_active BOOLEAN NOT NULL DEFAULT TRUE, INDEX (subject_id),
 FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE study_plans (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, topic_id BIGINT UNSIGNED NULL, title VARCHAR(150) NULL,
 plan_date DATE NOT NULL, target_minutes INT UNSIGNED NOT NULL, note VARCHAR(255) NULL,
 status ENUM('planned','in_progress','completed') NOT NULL DEFAULT 'planned',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX (user_id, plan_date), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE RESTRICT,
 FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE study_records (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL, plan_id BIGINT UNSIGNED NULL, topic_id BIGINT UNSIGNED NULL,
 title VARCHAR(150) NULL, actual_minutes INT UNSIGNED NULL, studied_on DATE NOT NULL, note VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 entry_kind ENUM('time','questions','video','topic') NOT NULL DEFAULT 'time',
 question_count SMALLINT UNSIGNED NULL,
 correct_answers SMALLINT UNSIGNED NULL,
 wrong_answers SMALLINT UNSIGNED NULL,
 blank_answers SMALLINT UNSIGNED NULL,
 resource VARCHAR(150) NULL,
 video_title VARCHAR(200) NULL,
 video_url VARCHAR(1000) NULL,
 teacher VARCHAR(100) NULL,
 INDEX (user_id, studied_on), INDEX (plan_id, studied_on),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (plan_id) REFERENCES study_plans(id) ON DELETE SET NULL,
 FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE study_preferences (
 user_id BIGINT UNSIGNED PRIMARY KEY, subjects VARCHAR(255) NOT NULL, days VARCHAR(13) NOT NULL,
 minutes SMALLINT UNSIGNED NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE study_requests (
 user_id BIGINT UNSIGNED NOT NULL, request_key CHAR(32) CHARACTER SET ascii NOT NULL,
 action_name VARCHAR(24) NOT NULL, result_id BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id, request_key), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE student_topic_progress (
 user_id BIGINT UNSIGNED NOT NULL, topic_id BIGINT UNSIGNED NOT NULL,
 status ENUM('not_started','in_progress','done') NOT NULL DEFAULT 'not_started',
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY (user_id, topic_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE RESTRICT,
 FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE student_goals (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 exam_year SMALLINT UNSIGNED NULL, track VARCHAR(12) NULL,
 university VARCHAR(120) NULL, department VARCHAR(120) NULL, target_rank INT UNSIGNED NULL,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE subject_targets (
 user_id BIGINT UNSIGNED NOT NULL, subject_id BIGINT UNSIGNED NOT NULL,
 weekly_questions INT UNSIGNED NULL, target_net DECIMAL(5,2) NULL,
 PRIMARY KEY (user_id, subject_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE learning_resources (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL, topic_id BIGINT UNSIGNED NULL,
 kind ENUM('book','tests','videos') NOT NULL,
 name VARCHAR(140) NOT NULL, edition VARCHAR(40) NOT NULL DEFAULT '',
 unit ENUM('page','test','video') NOT NULL, total_units INT UNSIGNED NULL,
 completed_units INT UNSIGNED NOT NULL DEFAULT 0,
 link VARCHAR(1000) NULL, private_note VARCHAR(1000) NULL,
 archived BOOLEAN NOT NULL DEFAULT FALSE,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY unique_resource (user_id, kind, name, edition),
 INDEX (user_id,archived,updated_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
ALTER TABLE study_records
 ADD COLUMN resource_id BIGINT UNSIGNED NULL,
 ADD INDEX resource_entries (user_id,resource_id,studied_on),
 ADD FOREIGN KEY (resource_id) REFERENCES learning_resources(id) ON DELETE SET NULL;

CREATE TABLE practice_exams (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 format_code VARCHAR(40) NOT NULL, rules_year SMALLINT UNSIGNED NOT NULL,
 format_label VARCHAR(100) NOT NULL, question_count SMALLINT UNSIGNED NOT NULL,
 taken_on DATE NOT NULL, name VARCHAR(140) NOT NULL, publisher VARCHAR(120) NULL, note VARCHAR(500) NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX exam_chronology (user_id,taken_on,id),
 INDEX exam_series (user_id,rules_year,format_code,question_count,taken_on,id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE practice_exam_sections (
 exam_id BIGINT UNSIGNED NOT NULL,
 section_code VARCHAR(40) NOT NULL, section_label VARCHAR(100) NOT NULL, sort_order TINYINT UNSIGNED NOT NULL,
 question_count SMALLINT UNSIGNED NOT NULL,
 correct_answers SMALLINT UNSIGNED NULL, wrong_answers SMALLINT UNSIGNED NULL, blank_answers SMALLINT UNSIGNED NULL,
 PRIMARY KEY (exam_id,section_code),
 FOREIGN KEY (exam_id) REFERENCES practice_exams(id) ON DELETE CASCADE,
 CHECK (question_count BETWEEN 1 AND 999),
 CHECK ((correct_answers IS NULL AND wrong_answers IS NULL AND blank_answers IS NULL)
    OR (correct_answers IS NOT NULL AND wrong_answers IS NOT NULL AND blank_answers IS NOT NULL
        AND correct_answers + wrong_answers + blank_answers = question_count))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE mistakes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL, topic_id BIGINT UNSIGNED NULL, topic_label VARCHAR(300) NOT NULL,
 exam_id BIGINT UNSIGNED NULL, section_code VARCHAR(40) NULL, source_label VARCHAR(300) NULL,
 question VARCHAR(180) NOT NULL, original_result ENUM('wrong','blank') NOT NULL,
 reason ENUM('knowledge','attention','calculation','time','other') NOT NULL,
 note VARCHAR(1000) NOT NULL, review_on DATE NULL,
 last_result ENUM('right','wrong','blank') NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX mistake_review (user_id,review_on,id),
 INDEX mistake_subject (user_id,topic_id,id),
 INDEX mistake_exam (user_id,exam_id,id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE RESTRICT,
 FOREIGN KEY (exam_id) REFERENCES practice_exams(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE mistake_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 mistake_id BIGINT UNSIGNED NOT NULL,
 result ENUM('right','wrong','blank') NOT NULL, note VARCHAR(500) NOT NULL,
 scheduled_for DATE NULL, next_review DATE NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX attempt_history (mistake_id,id),
 FOREIGN KEY (mistake_id) REFERENCES mistakes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE mistake_images (
 mistake_id BIGINT UNSIGNED PRIMARY KEY,
 jpeg MEDIUMBLOB NOT NULL,
 FOREIGN KEY (mistake_id) REFERENCES mistakes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE suggestion_choices (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 video_id BIGINT UNSIGNED NULL,
 mistake_id BIGINT UNSIGNED NULL,
 source_version VARCHAR(40) NOT NULL,
 hidden_until DATE NULL,
 UNIQUE KEY video_choice (user_id,video_id),
 UNIQUE KEY review_choice (user_id,mistake_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (video_id) REFERENCES study_records(id) ON DELETE CASCADE,
 FOREIGN KEY (mistake_id) REFERENCES mistakes(id) ON DELETE CASCADE,
 CHECK ((video_id IS NULL) <> (mistake_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

ALTER TABLE users
 ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 1,
 ADD COLUMN recovery_hash VARCHAR(255) CHARACTER SET ascii NULL,
 ADD COLUMN recovery_expires DATE NULL;
ALTER TABLE study_records ADD COLUMN revision INT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE study_requests ADD COLUMN payload_hash CHAR(64) CHARACTER SET ascii NULL;

CREATE TABLE institutions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(140) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE advisors (
 user_id BIGINT UNSIGNED PRIMARY KEY,
 institution_id BIGINT UNSIGNED NOT NULL,
 active BOOLEAN NOT NULL DEFAULT TRUE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (institution_id) REFERENCES institutions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE classrooms (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 advisor_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(60) NOT NULL,
 UNIQUE KEY advisor_class (advisor_id,name),
 FOREIGN KEY (advisor_id) REFERENCES advisors(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE classroom_invites (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 classroom_id BIGINT UNSIGNED NOT NULL,
 code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 INDEX classroom_expiry (classroom_id,expires_at),
 FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE classroom_members (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 classroom_id BIGINT UNSIGNED NOT NULL,
 student_id BIGINT UNSIGNED NOT NULL UNIQUE,
 joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 record_floor BIGINT UNSIGNED NOT NULL,
 exam_floor BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE,
 FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
