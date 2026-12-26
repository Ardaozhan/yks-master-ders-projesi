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
