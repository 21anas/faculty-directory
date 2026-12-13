-- Online Faculty Staff Directory for Multiple Universities
-- Database schema, version 2.0 (Phase 2)
-- MySQL 8 / MariaDB 10.4+  (InnoDB, utf8mb4)

CREATE DATABASE IF NOT EXISTS faculty_directory
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE faculty_directory;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS faculty_interest, faculty_expertise, faculty_course,
  professional_interest, expertise_area, faculty, course, department, university, admin;
SET FOREIGN_KEY_CHECKS = 1;

-- Administrator accounts (resolves TBD-5)
CREATE TABLE admin (
  admin_id      INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(150) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE university (
  university_id INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE department (
  department_id INT AUTO_INCREMENT PRIMARY KEY,
  university_id INT NOT NULL,
  name          VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_department_name (university_id, name),
  CONSTRAINT fk_department_university FOREIGN KEY (university_id)
    REFERENCES university (university_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE course (
  course_id     INT AUTO_INCREMENT PRIMARY KEY,
  university_id INT NOT NULL,
  course_code   VARCHAR(20)  NOT NULL,
  name          VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_course_code (university_id, course_code),
  KEY idx_course_code (course_code),
  CONSTRAINT fk_course_university FOREIGN KEY (university_id)
    REFERENCES university (university_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE faculty (
  faculty_id    INT AUTO_INCREMENT PRIMARY KEY,
  department_id INT NOT NULL,
  name          VARCHAR(150) NOT NULL,
  title         VARCHAR(80)  NULL,
  email         VARCHAR(150) NULL,
  biography     TEXT         NULL,
  published     BOOLEAN      NOT NULL DEFAULT FALSE,
  updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_faculty_name (name),
  KEY idx_faculty_published (published),
  CONSTRAINT fk_faculty_department FOREIGN KEY (department_id)
    REFERENCES department (department_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE expertise_area (
  expertise_id INT AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE professional_interest (
  interest_id INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Junction tables: composite PK keeps every pair unique (BR-9);
-- ON DELETE CASCADE from faculty removes the links with the record (BR-7).
CREATE TABLE faculty_course (
  faculty_id INT NOT NULL,
  course_id  INT NOT NULL,
  PRIMARY KEY (faculty_id, course_id),
  KEY idx_fc_course (course_id),
  CONSTRAINT fk_fc_faculty FOREIGN KEY (faculty_id) REFERENCES faculty (faculty_id) ON DELETE CASCADE,
  CONSTRAINT fk_fc_course  FOREIGN KEY (course_id)  REFERENCES course (course_id)  ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE faculty_expertise (
  faculty_id   INT NOT NULL,
  expertise_id INT NOT NULL,
  PRIMARY KEY (faculty_id, expertise_id),
  KEY idx_fe_expertise (expertise_id),
  CONSTRAINT fk_fe_faculty   FOREIGN KEY (faculty_id)   REFERENCES faculty (faculty_id) ON DELETE CASCADE,
  CONSTRAINT fk_fe_expertise FOREIGN KEY (expertise_id) REFERENCES expertise_area (expertise_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE faculty_interest (
  faculty_id  INT NOT NULL,
  interest_id INT NOT NULL,
  PRIMARY KEY (faculty_id, interest_id),
  KEY idx_fi_interest (interest_id),
  CONSTRAINT fk_fi_faculty  FOREIGN KEY (faculty_id)  REFERENCES faculty (faculty_id) ON DELETE CASCADE,
  CONSTRAINT fk_fi_interest FOREIGN KEY (interest_id) REFERENCES professional_interest (interest_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
