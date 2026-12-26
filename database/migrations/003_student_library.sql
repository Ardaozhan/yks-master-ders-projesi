-- Additive upgrade after 002. Text labels in earlier records stay unchanged.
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
