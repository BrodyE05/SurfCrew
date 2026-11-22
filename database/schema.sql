-- Engine=InnoDB is a storage engine for MySQL and MariaDB.
-- SurfCrew schema (MySQL / MariaDB). Re-running this file rebuilds everything.
CREATE DATABASE IF NOT EXISTS surfcrew CHARACTER SET utf8mb4;
USE surfcrew;

-- Drop in reverse dependency order so the file can be re-imported
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS lesson_registrations;
DROP TABLE IF EXISTS lessons;
DROP TABLE IF EXISTS cleanup_signups;
DROP TABLE IF EXISTS cleanups;
DROP TABLE IF EXISTS spots;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  user_id          INT AUTO_INCREMENT PRIMARY KEY,
  username         VARCHAR(30)  NOT NULL UNIQUE,
  display_name     VARCHAR(80)  NOT NULL,
  email            VARCHAR(120) NOT NULL UNIQUE,
  password_hash    VARCHAR(255) NOT NULL,          -- store PHP's password_hash() output
  bio              TEXT,
  is_verified      BOOLEAN      NOT NULL DEFAULT FALSE,
  notifications_on BOOLEAN      NOT NULL DEFAULT TRUE,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP   -- "Member since"
) ENGINE=InnoDB;

CREATE TABLE spots (
  spot_id               INT AUTO_INCREMENT PRIMARY KEY,
  name                  VARCHAR(80) NOT NULL,
  city                  VARCHAR(60) NOT NULL,
  latitude              DECIMAL(9,6) NOT NULL,     -- for the Leaflet marker
  longitude             DECIMAL(9,6) NOT NULL,
  distance_miles        DECIMAL(4,1) NOT NULL,     -- fixed sample value for the demo
  wave_height           VARCHAR(20) NOT NULL,      -- for example '1-2 ft'
  break_type            VARCHAR(30) NOT NULL,      -- for example 'Reef break'
  skill_level           ENUM('Beginner','Intermediate','Advanced') NOT NULL,
  conditions_updated_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE cleanups (
  cleanup_id            INT AUTO_INCREMENT PRIMARY KEY,
  host_id               INT NOT NULL,
  spot_id               INT NOT NULL,
  title                 VARCHAR(120) NOT NULL,
  event_date            DATE NOT NULL,
  start_time            TIME NOT NULL,
  duration_minutes      INT  NOT NULL,
  max_participants      INT  NOT NULL,
  registration_deadline DATE NOT NULL,
  description           TEXT,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (host_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (spot_id) REFERENCES spots(spot_id)
) ENGINE=InnoDB;

CREATE TABLE cleanup_signups (
  signup_id    INT AUTO_INCREMENT PRIMARY KEY,
  cleanup_id   INT NOT NULL,
  user_id      INT NOT NULL,
  signed_up_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (cleanup_id, user_id),                    -- no duplicate sign-ups
  FOREIGN KEY (cleanup_id) REFERENCES cleanups(cleanup_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lessons (
  lesson_id             INT AUTO_INCREMENT PRIMARY KEY,
  host_id               INT NOT NULL,
  spot_id               INT NOT NULL,
  title                 VARCHAR(120) NOT NULL,
  instructor_name       VARCHAR(80)  NOT NULL,
  lesson_date           DATE NOT NULL,
  start_time            TIME NOT NULL,
  duration_minutes      INT  NOT NULL,
  skill_level           ENUM('Beginner','Intermediate','Advanced') NOT NULL,
  max_participants      INT  NOT NULL,
  registration_deadline DATE NOT NULL,
  description           TEXT,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (host_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (spot_id) REFERENCES spots(spot_id)
) ENGINE=InnoDB;

CREATE TABLE lesson_registrations (
  registration_id INT AUTO_INCREMENT PRIMARY KEY,
  lesson_id       INT NOT NULL,
  user_id         INT NOT NULL,
  registered_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (lesson_id, user_id),
  FOREIGN KEY (lesson_id) REFERENCES lessons(lesson_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(user_id)     ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE posts (
  post_id     INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  author_id   INT NOT NULL,
  title       VARCHAR(150) NOT NULL,
  body        TEXT NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(category_id),
  FOREIGN KEY (author_id)   REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE comments (
  comment_id INT AUTO_INCREMENT PRIMARY KEY,
  post_id    INT NOT NULL,
  author_id  INT NOT NULL,
  body       TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id)   REFERENCES posts(post_id)  ON DELETE CASCADE,
  FOREIGN KEY (author_id) REFERENCES users(user_id)  ON DELETE CASCADE
) ENGINE=InnoDB;