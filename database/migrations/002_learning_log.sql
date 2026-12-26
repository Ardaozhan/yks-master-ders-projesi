-- Apply once after 001. Existing sessions retain all fields and default to time.
ALTER TABLE study_records
 ADD COLUMN entry_kind ENUM('time','questions','video','topic') NOT NULL DEFAULT 'time',
 ADD COLUMN question_count SMALLINT UNSIGNED NULL,
 ADD COLUMN correct_answers SMALLINT UNSIGNED NULL,
 ADD COLUMN wrong_answers SMALLINT UNSIGNED NULL,
 ADD COLUMN blank_answers SMALLINT UNSIGNED NULL,
 ADD COLUMN resource VARCHAR(150) NULL,
 ADD COLUMN video_title VARCHAR(200) NULL,
 ADD COLUMN video_url VARCHAR(1000) NULL,
 ADD COLUMN teacher VARCHAR(100) NULL;
