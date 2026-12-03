-- Student Attendance Risk Monitoring and Early Alert System
-- Import in phpMyAdmin (Import tab). The file creates its own database: attendance_risk
CREATE DATABASE IF NOT EXISTS attendance_risk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE attendance_risk;

CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 username VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','teacher') NOT NULL DEFAULT 'teacher',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE sections(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(60) NOT NULL UNIQUE,
 teacher_id INT NULL,
 FOREIGN KEY(teacher_id) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE students(
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_no VARCHAR(20) NOT NULL UNIQUE,
 full_name VARCHAR(100) NOT NULL,
 section_id INT NOT NULL,
 guardian_name VARCHAR(100),
 guardian_contact VARCHAR(30),
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(section_id) REFERENCES sections(id)
);
CREATE TABLE attendance(
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 att_date DATE NOT NULL,
 status ENUM('Present','Late','Absent','Excused') NOT NULL,
 marked_by INT NULL,
 UNIQUE KEY one_mark_per_day(student_id,att_date),
 INDEX(att_date),
 FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE,
 FOREIGN KEY(marked_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE settings(k VARCHAR(30) PRIMARY KEY, v VARCHAR(30) NOT NULL);
CREATE TABLE alerts(
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 level ENUM('High','Critical') NOT NULL,
 score INT NOT NULL,
 reason VARCHAR(255),
 status ENUM('Open','Acknowledged','Resolved') NOT NULL DEFAULT 'Open',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE
);
CREATE TABLE alert_notes(
 id INT AUTO_INCREMENT PRIMARY KEY,
 alert_id INT NOT NULL,
 user_id INT NULL,
 note TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(alert_id) REFERENCES alerts(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
);
-- Default risk rules (editable by the admin in the system)
INSERT INTO settings(k,v) VALUES('window_days','30'),('absent_pts','8'),('late_pts','3'),('streak_days','3'),('streak_bonus','15'),('mod_at','20'),('high_at','40'),('crit_at','60');
-- Demo accounts, sections, students and attendance are created automatically on the first page visit.
