CREATE DATABASE IF NOT EXISTS unipulse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE unipulse;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS audit_logs, notifications, email_messages, email_connections, lost_item_claims, lost_items, event_saves, events, tasks, timetable_classes, courses, users, universities, system_settings;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE universities (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(180) NOT NULL,
 slug VARCHAR(180) NOT NULL UNIQUE,
 email_domain VARCHAR(190) NULL,
 website VARCHAR(255) NULL,
 verification_mode ENUM('email_domain','manual','open') NOT NULL DEFAULT 'manual',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 university_id BIGINT UNSIGNED NOT NULL,
 full_name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('student','moderator','admin') NOT NULL DEFAULT 'student',
 student_id VARCHAR(80) NULL,
 department VARCHAR(150) NULL,
 interests JSON NULL,
 is_verified TINYINT(1) NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 last_login_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_users_university FOREIGN KEY (university_id) REFERENCES universities(id)
) ENGINE=InnoDB;

CREATE TABLE courses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 university_id BIGINT UNSIGNED NOT NULL,
 course_code VARCHAR(40) NOT NULL,
 course_name VARCHAR(180) NOT NULL,
 department VARCHAR(150) NULL,
 UNIQUE KEY uq_course (university_id,course_code),
 FOREIGN KEY (university_id) REFERENCES universities(id)
) ENGINE=InnoDB;

CREATE TABLE timetable_classes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 course_id BIGINT UNSIGNED NULL,
 course_code VARCHAR(40) NOT NULL,
 course_name VARCHAR(180) NOT NULL,
 day_of_week TINYINT UNSIGNED NOT NULL COMMENT '1 Monday through 7 Sunday',
 start_time TIME NOT NULL,
 end_time TIME NOT NULL,
 venue VARCHAR(180) NULL,
 lecturer VARCHAR(180) NULL,
 source ENUM('manual','ai_import') NOT NULL DEFAULT 'manual',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_timetable_user_day (user_id,day_of_week,start_time),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE tasks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 university_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(220) NOT NULL,
 description TEXT NULL,
 category ENUM('assignment','quiz','exam','project','event','personal','other') NOT NULL DEFAULT 'other',
 due_at DATETIME NULL,
 priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
 status ENUM('pending','completed') NOT NULL DEFAULT 'pending',
 source ENUM('manual','email','ai') NOT NULL DEFAULT 'manual',
 source_reference VARCHAR(255) NULL,
 reminder_24h_sent TINYINT(1) NOT NULL DEFAULT 0,
 reminder_1h_sent TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_tasks_user_due (user_id,status,due_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 university_id BIGINT UNSIGNED NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 title VARCHAR(220) NOT NULL,
 description TEXT NULL,
 category VARCHAR(80) NOT NULL DEFAULT 'General',
 venue VARCHAR(180) NULL,
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NULL,
 poster_path VARCHAR(255) NULL,
 registration_url VARCHAR(500) NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_events_uni_date (university_id,status,starts_at),
 FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE,
 FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE event_saves (
 user_id BIGINT UNSIGNED NOT NULL,
 event_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id,event_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lost_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 university_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 item_type ENUM('lost','found') NOT NULL,
 title VARCHAR(180) NOT NULL,
 category VARCHAR(80) NOT NULL,
 description TEXT NULL,
 colour VARCHAR(80) NULL,
 brand VARCHAR(100) NULL,
 location VARCHAR(180) NOT NULL,
 incident_date DATE NOT NULL,
 image_path VARCHAR(255) NULL,
 contact_preference VARCHAR(180) NULL,
 status ENUM('open','matched','resolved','closed') NOT NULL DEFAULT 'open',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_lost_uni_type (university_id,item_type,status),
 FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lost_item_claims (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 lost_item_id BIGINT UNSIGNED NOT NULL,
 claimant_id BIGINT UNSIGNED NOT NULL,
 message TEXT NOT NULL,
 status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (lost_item_id) REFERENCES lost_items(id) ON DELETE CASCADE,
 FOREIGN KEY (claimant_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE email_connections (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 provider ENUM('microsoft','google') NOT NULL,
 access_token TEXT NOT NULL,
 refresh_token TEXT NULL,
 token_expires_at DATETIME NOT NULL,
 connected_email VARCHAR(190) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_email_connection (user_id,provider),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE email_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 provider_message_id VARCHAR(255) NOT NULL,
 subject VARCHAR(500) NULL,
 sender VARCHAR(255) NULL,
 received_at DATETIME NULL,
 body_preview TEXT NULL,
 category ENUM('academic','event','opportunity','announcement','action_required','other') NOT NULL DEFAULT 'other',
 extracted_data JSON NULL,
 processed_at DATETIME NULL,
 UNIQUE KEY uq_email_message (user_id,provider_message_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(180) NOT NULL,
 body TEXT NOT NULL,
 type VARCHAR(50) NOT NULL DEFAULT 'general',
 action_url VARCHAR(500) NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_notifications_user (user_id,is_read,created_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 action VARCHAR(120) NOT NULL,
 entity_type VARCHAR(80) NULL,
 entity_id BIGINT UNSIGNED NULL,
 ip_address VARCHAR(45) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_user_date (user_id,created_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE system_settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value TEXT NULL
) ENGINE=InnoDB;

INSERT INTO universities (name,slug,email_domain,verification_mode) VALUES
('Ashesi University','ashesi-university','ashesi.edu.gh','email_domain'),
('University of Ghana','university-of-ghana','ug.edu.gh','email_domain'),
('Kwame Nkrumah University of Science and Technology','knust','knust.edu.gh','email_domain');
