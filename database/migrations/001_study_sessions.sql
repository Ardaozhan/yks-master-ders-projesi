-- Run once on the F1 schema during maintenance, after a verified backup.
ALTER TABLE study_plans MODIFY topic_id BIGINT UNSIGNED NULL, ADD title VARCHAR(150) NULL AFTER topic_id;
CREATE TABLE new_records (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL, plan_id BIGINT UNSIGNED NULL, topic_id BIGINT UNSIGNED NULL,
 title VARCHAR(150) NULL, actual_minutes INT UNSIGNED NULL, studied_on DATE NOT NULL, note VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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
INSERT INTO new_records (id, user_id, plan_id, topic_id, actual_minutes, studied_on, note, created_at, updated_at)
SELECT r.id,p.user_id,r.plan_id,p.topic_id,r.actual_minutes,r.studied_on,r.note,r.created_at,r.updated_at
FROM study_records r JOIN study_plans p ON p.id=r.plan_id;
RENAME TABLE study_records TO old_records, new_records TO study_records;
DROP TABLE old_records;
