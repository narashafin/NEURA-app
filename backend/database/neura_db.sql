
CREATE DATABASE IF NOT EXISTS neura_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE neura_db;

CREATE TABLE IF NOT EXISTS users (
  id          INT(11)      NOT NULL AUTO_INCREMENT,
  full_name   VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,       
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tracker (
  id           INT(11)      NOT NULL AUTO_INCREMENT,
  user_id      INT(11)      NOT NULL,
  activity     VARCHAR(200) NOT NULL,          
  category     ENUM('Work','Study','Exercise','Health','Personal','Other') NOT NULL DEFAULT 'Other',
  duration_min INT(11)      NOT NULL DEFAULT 0,
  notes        TEXT         NULL,          
  mood         ENUM('Happy','Neutral','Tired','Stressed','Focused') NOT NULL DEFAULT 'Neutral',
  activity_date DATE        NOT NULL,          
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_tracker_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS analisis_results (
  id              INT(11)     NOT NULL AUTO_INCREMENT,
  user_id         INT(11)     NOT NULL,
  ml_label        ENUM('Low','Medium','High') NOT NULL,
  ml_score        FLOAT       NOT NULL DEFAULT 0,
  rule_signal     ENUM('low','medium','high','neutral') NOT NULL DEFAULT 'neutral',
  final_label     VARCHAR(50) NOT NULL,
  kuesioner_data  JSON        NOT NULL,
  keystroke_data  JSON        NOT NULL,
  created_at      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_analisis_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (full_name, email, password) VALUES
  ('Demo User', 'demo@neura.id', '$2y$12$gSGNOF4dH/LlhSCmhF9e7.e4A4T0LI3fRoaWA5Lb8KIimUdDMmxZu');

INSERT INTO users (full_name, email, password) VALUES
  ('COCO MELON', 'COCOMELON@neura.id', 'B4hlil:D');

INSERT INTO tracker (user_id, activity, category, duration_min, notes, mood, activity_date) VALUES
  (1, 'Morning Jogging', 'Exercise', 30, 'Lari pagi di taman', 'Happy', CURDATE()),
  (1, 'Belajar PHP Native', 'Study', 90, 'Materi koneksi database dan CRUD', 'Focused', CURDATE()),
  (1, 'Meeting Tim', 'Work', 60, 'Diskusi progress project NEURA', 'Neutral', DATE_SUB(CURDATE(), INTERVAL 1 DAY));
