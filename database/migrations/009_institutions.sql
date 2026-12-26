-- Apply once after 008. Existing accounts retain their role.
ALTER TABLE users MODIFY role ENUM('student','admin','advisor') NOT NULL;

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
