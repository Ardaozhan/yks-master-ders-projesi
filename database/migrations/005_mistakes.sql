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
