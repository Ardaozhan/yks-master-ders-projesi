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
