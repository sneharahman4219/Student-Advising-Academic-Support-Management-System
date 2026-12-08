-- ============================================================================
-- EWU STUDENT ADVISING MANAGEMENT SYSTEM
-- Complete fresh-install script for MySQL / MariaDB on XAMPP.
-- WARNING: This script drops and recreates the project's tables and demo data.
-- Back up any existing student_advising_db before importing this file.
-- Demo credentials are fictional and must be changed before public deployment.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS student_advising_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_advising_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TRIGGER IF EXISTS trg_appointments_no_overlap_bi;
DROP TRIGGER IF EXISTS trg_appointments_no_overlap_bu;
DROP PROCEDURE IF EXISTS sp_refresh_student_academic_summary;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS course_plan_items;
DROP TABLE IF EXISTS course_plans;
DROP TABLE IF EXISTS course_prerequisites;
DROP TABLE IF EXISTS student_course_records;
DROP TABLE IF EXISTS grade_scales;
DROP TABLE IF EXISTS course_recommendations;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS advisor_assignments;
DROP TABLE IF EXISTS advisors;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS semesters;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS departments;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- 1. MASTER / REFERENCE TABLES
-- ---------------------------------------------------------------------------
CREATE TABLE departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(120) NOT NULL,
    department_code VARCHAR(12) NOT NULL UNIQUE,
    degree_credit_requirement SMALLINT UNSIGNED NOT NULL DEFAULT 140,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_department_name (department_name),
    CONSTRAINT chk_department_credit_requirement CHECK (degree_credit_requirement BETWEEN 1 AND 300)
) ENGINE=InnoDB;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','advisor','student') NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE students (
    user_id INT UNSIGNED PRIMARY KEY,
    student_id VARCHAR(30) NOT NULL UNIQUE,
    department_id INT UNSIGNED NOT NULL,
    batch VARCHAR(30) NULL,
    cgpa DECIMAL(3,2) NULL,
    credits_completed DECIMAL(6,1) UNSIGNED NOT NULL DEFAULT 0.0,
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_students_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    CONSTRAINT chk_student_cgpa CHECK (cgpa IS NULL OR (cgpa >= 0 AND cgpa <= 4.00))
) ENGINE=InnoDB;

CREATE TABLE advisors (
    user_id INT UNSIGNED PRIMARY KEY,
    department_id INT UNSIGNED NOT NULL,
    designation VARCHAR(80) NOT NULL DEFAULT 'Academic Advisor',
    CONSTRAINT fk_advisors_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_advisors_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_title VARCHAR(150) NOT NULL,
    credit_hours DECIMAL(3,1) NOT NULL,
    department_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_courses_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    CONSTRAINT chk_course_credit CHECK (credit_hours > 0 AND credit_hours <= 10)
) ENGINE=InnoDB;

CREATE TABLE semesters (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    semester_name VARCHAR(30) NOT NULL,
    academic_year SMALLINT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    UNIQUE KEY uq_semester_year (semester_name, academic_year),
    CONSTRAINT chk_semester_dates CHECK (end_date >= start_date)
) ENGINE=InnoDB;

CREATE TABLE grade_scales (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grade_letter VARCHAR(4) NOT NULL UNIQUE,
    min_marks DECIMAL(5,2) NOT NULL,
    max_marks DECIMAL(5,2) NOT NULL,
    grade_point DECIMAL(3,2) NOT NULL,
    is_passing TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_grade_marks CHECK (min_marks >= 0 AND max_marks <= 100 AND max_marks >= min_marks),
    CONSTRAINT chk_grade_point CHECK (grade_point >= 0 AND grade_point <= 4.00),
    CONSTRAINT chk_grade_passing CHECK (is_passing IN (0,1))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------
-- 2. ADVISING AND ACADEMIC TRANSACTION TABLES
-- ---------------------------------------------------------------------------
CREATE TABLE advisor_assignments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT UNSIGNED NOT NULL UNIQUE,
    advisor_user_id INT UNSIGNED NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assignment_student FOREIGN KEY (student_user_id) REFERENCES students(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_assignment_advisor FOREIGN KEY (advisor_user_id) REFERENCES advisors(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT UNSIGNED NOT NULL,
    advisor_user_id INT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    purpose VARCHAR(500) NOT NULL,
    status ENUM('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
    advisor_notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_appointments_advisor_date (advisor_user_id, appointment_date, status),
    INDEX idx_appointments_student (student_user_id, appointment_date),
    CONSTRAINT fk_appointment_student FOREIGN KEY (student_user_id) REFERENCES students(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_appointment_advisor FOREIGN KEY (advisor_user_id) REFERENCES advisors(user_id) ON DELETE CASCADE,
    CONSTRAINT chk_appointment_time CHECK (end_time > start_time)
) ENGINE=InnoDB;

CREATE TABLE course_recommendations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT UNSIGNED NOT NULL,
    advisor_user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    semester_id INT UNSIGNED NOT NULL,
    recommendation_note TEXT NULL,
    status ENUM('recommended','accepted','declined') NOT NULL DEFAULT 'recommended',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_student_course_semester (student_user_id, course_id, semester_id),
    INDEX idx_recommendation_advisor (advisor_user_id, created_at),
    CONSTRAINT fk_recommendation_student FOREIGN KEY (student_user_id) REFERENCES students(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_recommendation_advisor FOREIGN KEY (advisor_user_id) REFERENCES advisors(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_recommendation_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    CONSTRAINT fk_recommendation_semester FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE student_course_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    semester_id INT UNSIGNED NOT NULL,
    marks DECIMAL(5,2) NULL,
    grade_letter VARCHAR(4) NULL,
    grade_point DECIMAL(3,2) NULL,
    grade_scale_id INT UNSIGNED NULL,
    result_status ENUM('in_progress','passed','failed','withdrawn') NOT NULL DEFAULT 'in_progress',
    remarks VARCHAR(500) NULL,
    recorded_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_student_course_result (student_user_id, course_id, semester_id),
    INDEX idx_records_student_semester (student_user_id, semester_id),
    CONSTRAINT fk_record_student FOREIGN KEY (student_user_id) REFERENCES students(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_record_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    CONSTRAINT fk_record_semester FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE RESTRICT,
    CONSTRAINT fk_record_recorder FOREIGN KEY (recorded_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_record_grade_scale FOREIGN KEY (grade_scale_id) REFERENCES grade_scales(id) ON DELETE RESTRICT,
    CONSTRAINT chk_record_marks CHECK (marks IS NULL OR (marks >= 0 AND marks <= 100)),
    CONSTRAINT chk_record_grade_point CHECK (grade_point IS NULL OR (grade_point >= 0 AND grade_point <= 4.00)),
    CONSTRAINT chk_record_grade_snapshot CHECK (
        (result_status IN ('in_progress','withdrawn') AND marks IS NULL AND grade_letter IS NULL AND grade_point IS NULL AND grade_scale_id IS NULL)
        OR
        (result_status IN ('passed','failed') AND marks IS NOT NULL AND grade_letter IS NOT NULL AND grade_point IS NOT NULL AND grade_scale_id IS NOT NULL)
    )
) ENGINE=InnoDB;

CREATE TABLE course_prerequisites (
    course_id INT UNSIGNED NOT NULL,
    prerequisite_course_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (course_id, prerequisite_course_id),
    CONSTRAINT fk_prereq_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_prereq_required_course FOREIGN KEY (prerequisite_course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    CONSTRAINT chk_course_not_own_prerequisite CHECK (course_id <> prerequisite_course_id)
) ENGINE=InnoDB;

CREATE TABLE course_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT UNSIGNED NOT NULL,
    advisor_user_id INT UNSIGNED NOT NULL,
    semester_id INT UNSIGNED NOT NULL,
    plan_title VARCHAR(150) NOT NULL,
    advisor_note TEXT NULL,
    status ENUM('published','accepted','declined') NOT NULL DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plan_student_semester (student_user_id, semester_id),
    INDEX idx_plans_advisor (advisor_user_id, created_at),
    CONSTRAINT fk_plan_student FOREIGN KEY (student_user_id) REFERENCES students(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_plan_advisor FOREIGN KEY (advisor_user_id) REFERENCES advisors(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_plan_semester FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Associative entity for the M:N CoursePlan <-> Course relationship.
-- sequence_no and item_note are descriptive attributes of the relationship.
CREATE TABLE course_plan_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    sequence_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    item_note VARCHAR(300) NULL,
    UNIQUE KEY uq_plan_course (plan_id, course_id),
    UNIQUE KEY uq_plan_sequence (plan_id, sequence_no),
    CONSTRAINT fk_plan_item_plan FOREIGN KEY (plan_id) REFERENCES course_plans(id) ON DELETE CASCADE,
    CONSTRAINT fk_plan_item_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT,
    CONSTRAINT chk_plan_sequence CHECK (sequence_no >= 1)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT UNSIGNED NULL,
    action_type VARCHAR(40) NOT NULL,
    entity_type VARCHAR(60) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    description VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_created (created_at),
    INDEX idx_audit_entity (entity_type, entity_id),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------
-- 3. STORED PROCEDURE: RECALCULATE CGPA AND COMPLETED CREDITS
-- ---------------------------------------------------------------------------
DELIMITER $$
CREATE PROCEDURE sp_refresh_student_academic_summary(IN p_student_user_id INT UNSIGNED)
BEGIN
    DECLARE v_earned_credits DECIMAL(8,2) DEFAULT 0;
    DECLARE v_quality_points DECIMAL(10,2) DEFAULT 0;
    DECLARE v_graded_credits DECIMAL(8,2) DEFAULT 0;
    DECLARE v_cgpa DECIMAL(3,2) DEFAULT NULL;

    SELECT COALESCE(SUM(c.credit_hours), 0)
      INTO v_earned_credits
      FROM courses c
     WHERE EXISTS (
           SELECT 1
             FROM student_course_records r
            WHERE r.student_user_id = p_student_user_id
              AND r.course_id = c.id
              AND r.result_status = 'passed'
     );

    SELECT
        COALESCE(SUM(r.grade_point * c.credit_hours), 0),
        COALESCE(SUM(c.credit_hours), 0)
      INTO v_quality_points, v_graded_credits
      FROM student_course_records r
      JOIN courses c ON c.id = r.course_id
     WHERE r.student_user_id = p_student_user_id
       AND r.result_status IN ('passed','failed')
       AND r.grade_point IS NOT NULL;

    IF v_graded_credits > 0 THEN
        SET v_cgpa = ROUND(v_quality_points / v_graded_credits, 2);
    ELSE
        SET v_cgpa = NULL;
    END IF;

    UPDATE students
       SET credits_completed = v_earned_credits,
           cgpa = v_cgpa
     WHERE user_id = p_student_user_id;
END$$

-- ---------------------------------------------------------------------------
-- 4. TRIGGERS: PREVENT OVERLAPPING ACTIVE APPOINTMENTS
-- Active appointments are pending or approved. Adjacent intervals are allowed.
-- ---------------------------------------------------------------------------
CREATE TRIGGER trg_appointments_no_overlap_bi
BEFORE INSERT ON appointments
FOR EACH ROW
BEGIN
    IF NEW.status IN ('pending','approved') AND EXISTS (
        SELECT 1
          FROM appointments a
         WHERE a.appointment_date = NEW.appointment_date
           AND a.status IN ('pending','approved')
           AND (a.student_user_id = NEW.student_user_id OR a.advisor_user_id = NEW.advisor_user_id)
           AND a.start_time < NEW.end_time
           AND a.end_time > NEW.start_time
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Appointment overlap: student or advisor already has an active appointment.';
    END IF;
END$$

CREATE TRIGGER trg_appointments_no_overlap_bu
BEFORE UPDATE ON appointments
FOR EACH ROW
BEGIN
    IF NEW.status IN ('pending','approved') AND EXISTS (
        SELECT 1
          FROM appointments a
         WHERE a.id <> NEW.id
           AND a.appointment_date = NEW.appointment_date
           AND a.status IN ('pending','approved')
           AND (a.student_user_id = NEW.student_user_id OR a.advisor_user_id = NEW.advisor_user_id)
           AND a.start_time < NEW.end_time
           AND a.end_time > NEW.start_time
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Appointment overlap: student or advisor already has an active appointment.';
    END IF;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------------
-- 5. FICTIONAL DEMONSTRATION DATA
-- All demo accounts use DemoPass@123. Change these passwords for any sharing.
-- The grade ranges and credit targets below are illustrative, NOT official EWU policy.
-- ---------------------------------------------------------------------------
INSERT INTO departments (id, department_name, department_code, degree_credit_requirement) VALUES
(1, 'Computer Science and Engineering', 'CSE', 140),
(2, 'Business Administration', 'BBA', 130),
(3, 'Electrical and Electronic Engineering', 'EEE', 140),
(4, 'English', 'ENG', 120),
(5, 'Economics', 'ECO', 120);

-- Password hash for the fictional demo password: DemoPass@123
INSERT INTO users (id, full_name, email, password_hash, role, status) VALUES
(1, 'System Administrator', 'admin@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'admin', 'active'),
(2, 'Dr. Ayesha Karim', 'advisor01@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'advisor', 'active'),
(3, 'Dr. Rahman Ahmed', 'advisor02@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'advisor', 'active'),
(4, 'Dr. Farhana Islam', 'advisor03@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'advisor', 'active'),
(5, 'Dr. Imran Hossain', 'advisor04@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'advisor', 'active'),
(6, 'Dr. Nusrat Jahan', 'advisor05@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'advisor', 'active'),
(7, 'Demo Student 01', 'student01@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(8, 'Demo Student 02', 'student02@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(9, 'Demo Student 03', 'student03@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(10, 'Demo Student 04', 'student04@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(11, 'Demo Student 05', 'student05@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(12, 'Demo Student 06', 'student06@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(13, 'Demo Student 07', 'student07@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(14, 'Demo Student 08', 'student08@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(15, 'Demo Student 09', 'student09@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active'),
(16, 'Demo Student 10', 'student10@example.test', '$2y$12$f3rtwyfOz84/TXMtxZEaguen6/N8WfVQmq36AKaDVQFg9q1ADUU6q', 'student', 'active');

INSERT INTO advisors (user_id, department_id, designation) VALUES
(2, 1, 'Senior Lecturer'),
(3, 1, 'Associate Professor'),
(4, 1, 'Assistant Professor'),
(5, 1, 'Lecturer'),
(6, 1, 'Lecturer');

INSERT INTO students (user_id, student_id, department_id, batch, cgpa, credits_completed) VALUES
(7, 'DEMO-CSE-001', 1, 'Demo Batch 2024', NULL, 0),
(8, 'DEMO-CSE-002', 1, 'Demo Batch 2024', NULL, 0),
(9, 'DEMO-CSE-003', 1, 'Demo Batch 2024', NULL, 0),
(10, 'DEMO-CSE-004', 1, 'Demo Batch 2024', NULL, 0),
(11, 'DEMO-CSE-005', 1, 'Demo Batch 2024', NULL, 0),
(12, 'DEMO-CSE-006', 1, 'Demo Batch 2024', NULL, 0),
(13, 'DEMO-CSE-007', 1, 'Demo Batch 2024', NULL, 0),
(14, 'DEMO-CSE-008', 1, 'Demo Batch 2024', NULL, 0),
(15, 'DEMO-CSE-009', 1, 'Demo Batch 2024', NULL, 0),
(16, 'DEMO-CSE-010', 1, 'Demo Batch 2024', NULL, 0);

INSERT INTO courses (id, course_code, course_title, credit_hours, department_id) VALUES
(1, 'CSE103', 'Structured Programming', 4.5, 1),
(2, 'CSE110', 'Object Oriented Programming', 4.5, 1),
(3, 'CSE207', 'Data Structures', 4.0, 1),
(4, 'CSE302', 'Database Systems', 4.5, 1),
(5, 'CSE325', 'Computer Networks', 3.0, 1),
(6, 'CSE345', 'Artificial Intelligence', 3.0, 1),
(7, 'CSE360', 'Software Engineering', 3.0, 1),
(8, 'CSE475', 'Machine Learning', 3.0, 1),
(9, 'CSE487', 'Information Security', 3.0, 1),
(10, 'DEMO100', 'Academic Planning Demonstration Course', 1.0, 1);

INSERT INTO semesters (id, semester_name, academic_year, start_date, end_date) VALUES
(1, 'Spring', 2025, '2025-01-05', '2025-04-30'),
(2, 'Summer', 2025, '2025-05-10', '2025-08-25'),
(3, 'Fall', 2025, '2025-09-01', '2025-12-25'),
(4, 'Spring', 2026, '2026-01-05', '2026-04-30'),
(5, 'Fall', 2026, '2026-09-01', '2026-12-25'),
(6, 'Spring', 2027, '2027-01-05', '2027-04-30');

-- Demonstration-only grading scale. Verify the approved programme policy before real use.
INSERT INTO grade_scales (id, grade_letter, min_marks, max_marks, grade_point, is_passing) VALUES
(1, 'A', 85.00, 100.00, 4.00, 1),
(2, 'A-', 80.00, 84.99, 3.75, 1),
(3, 'B+', 75.00, 79.99, 3.50, 1),
(4, 'B', 70.00, 74.99, 3.25, 1),
(5, 'B-', 65.00, 69.99, 3.00, 1),
(6, 'C+', 60.00, 64.99, 2.75, 1),
(7, 'C', 55.00, 59.99, 2.50, 1),
(8, 'C-', 50.00, 54.99, 2.25, 1),
(9, 'D', 45.00, 49.99, 2.00, 1),
(10, 'F', 0.00, 44.99, 0.00, 0);

INSERT INTO advisor_assignments (student_user_id, advisor_user_id, assigned_at) VALUES
(7, 2, '2026-11-20 09:00:00'), (8, 2, '2026-11-20 09:05:00'),
(9, 3, '2026-11-20 09:10:00'), (10, 3, '2026-11-20 09:15:00'),
(11, 4, '2026-11-20 09:20:00'), (12, 4, '2026-11-20 09:25:00'),
(13, 5, '2026-11-20 09:30:00'), (14, 5, '2026-11-20 09:35:00'),
(15, 6, '2026-11-20 09:40:00'), (16, 6, '2026-11-20 09:45:00');

INSERT INTO course_prerequisites (course_id, prerequisite_course_id) VALUES
(2, 1),
(3, 2),
(4, 3),
(5, 3),
(8, 6);

-- Ten appointment transactions; active time intervals do not overlap.
INSERT INTO appointments (id, student_user_id, advisor_user_id, appointment_date, start_time, end_time, purpose, status, advisor_notes) VALUES
(1, 7, 2, '2026-12-05', '10:00:00', '10:30:00', 'Discuss next semester courses', 'pending', NULL),
(2, 8, 2, '2026-12-05', '11:00:00', '11:30:00', 'Review academic progress', 'approved', 'Please bring your course history.'),
(3, 9, 3, '2026-12-06', '10:00:00', '10:30:00', 'Discuss prerequisite planning', 'pending', NULL),
(4, 10, 3, '2026-11-25', '11:00:00', '11:30:00', 'Course selection guidance', 'completed', 'We reviewed the course sequence.'),
(5, 11, 4, '2026-11-26', '10:00:00', '10:30:00', 'Academic support', 'rejected', 'Please request another time next week.'),
(6, 12, 4, '2026-12-07', '11:00:00', '11:30:00', 'Discuss academic goals', 'pending', NULL),
(7, 13, 5, '2026-12-08', '10:00:00', '10:30:00', 'Review course plan', 'approved', 'Your request is approved. See you then.'),
(8, 14, 5, '2026-11-27', '11:00:00', '11:30:00', 'Review completed courses', 'completed', 'Continue with the suggested study plan.'),
(9, 15, 6, '2026-12-09', '10:00:00', '10:30:00', 'Discuss study load', 'pending', NULL),
(10, 16, 6, '2026-12-09', '11:00:00', '11:30:00', 'Academic progress review', 'approved', 'Approved. Please prepare your questions.');

INSERT INTO course_recommendations (id, student_user_id, advisor_user_id, course_id, semester_id, recommendation_note, status) VALUES
(1, 7, 2, 2, 6, 'Build on the programming foundation.', 'recommended'),
(2, 8, 2, 3, 6, 'Review data structure fundamentals.', 'accepted'),
(3, 9, 3, 4, 6, 'Complete the database course after prerequisites.', 'declined'),
(4, 10, 3, 5, 6, 'Strengthen networking knowledge.', 'recommended'),
(5, 11, 4, 6, 6, 'Consider the introductory AI course.', 'accepted'),
(6, 12, 4, 7, 6, 'Review software development practices.', 'accepted'),
(7, 13, 5, 8, 6, 'Take this after the required foundation.', 'declined'),
(8, 14, 5, 9, 6, 'Consider the information security elective.', 'recommended'),
(9, 15, 6, 10, 6, 'Optional demonstration course for planning.', 'accepted'),
(10, 16, 6, 1, 6, 'Refresh core programming knowledge.', 'recommended');

-- Ten academic-result transactions, one per fictional student.
INSERT INTO student_course_records
(id, student_user_id, course_id, semester_id, marks, grade_letter, grade_point, grade_scale_id, result_status, remarks, recorded_by_user_id)
SELECT seed.record_id, seed.student_user_id, 1, 4, seed.marks,
       gs.grade_letter, gs.grade_point, gs.id,
       IF(gs.is_passing = 1, 'passed', 'failed'),
       'Fictional sample result for database demonstration.', 1
  FROM (
      SELECT 1 record_id, 7 student_user_id, 92.00 marks UNION ALL
      SELECT 2, 8, 82.00 UNION ALL
      SELECT 3, 9, 78.00 UNION ALL
      SELECT 4, 10, 72.00 UNION ALL
      SELECT 5, 11, 68.00 UNION ALL
      SELECT 6, 12, 63.00 UNION ALL
      SELECT 7, 13, 58.00 UNION ALL
      SELECT 8, 14, 52.00 UNION ALL
      SELECT 9, 15, 47.00 UNION ALL
      SELECT 10, 16, 40.00
  ) AS seed
  JOIN grade_scales gs ON seed.marks BETWEEN gs.min_marks AND gs.max_marks;

-- Five semester plans and ten plan-course relationship rows.
INSERT INTO course_plans (id, student_user_id, advisor_user_id, semester_id, plan_title, advisor_note, status) VALUES
(1, 7, 2, 6, 'Spring 2027 Study Plan', 'Continue with the next programming course and review the weekly workload.', 'published'),
(2, 9, 3, 6, 'Spring 2027 Study Plan', 'Follow the prerequisite sequence and keep time for practice.', 'published'),
(3, 11, 4, 6, 'Spring 2027 Study Plan', 'Balance technical courses with regular revision.', 'published'),
(4, 13, 5, 6, 'Spring 2027 Study Plan', 'Focus on foundational topics before advanced electives.', 'published'),
(5, 15, 6, 6, 'Spring 2027 Study Plan', 'Discuss the course load with your advisor before registration.', 'published');

INSERT INTO course_plan_items (plan_id, course_id, sequence_no, item_note) VALUES
(1, 2, 1, 'Next course after CSE103'), (1, 10, 2, 'Optional planning demonstration'),
(2, 2, 1, 'Next course after CSE103'), (2, 10, 2, 'Optional planning demonstration'),
(3, 2, 1, 'Next course after CSE103'), (3, 10, 2, 'Optional planning demonstration'),
(4, 2, 1, 'Next course after CSE103'), (4, 10, 2, 'Optional planning demonstration'),
(5, 2, 1, 'Next course after CSE103'), (5, 10, 2, 'Optional planning demonstration');

INSERT INTO audit_logs (actor_user_id, action_type, entity_type, entity_id, description) VALUES
(1, 'CREATE', 'department', 1, 'Created the CSE demonstration department.'),
(1, 'CREATE', 'course', 1, 'Added the CSE103 demonstration course.'),
(1, 'CREATE', 'semester', 6, 'Added Spring 2027 demonstration semester.'),
(1, 'UPSERT', 'advisor_assignment', 7, 'Assigned the first demo student to an advisor.'),
(2, 'CREATE', 'appointment', 1, 'A demo student submitted an appointment request.'),
(2, 'UPDATE', 'appointment', 2, 'Advisor approved a demo appointment and added a note.'),
(3, 'CREATE', 'course_recommendation', 3, 'Advisor created a demo course recommendation.'),
(1, 'CREATE', 'academic_record', 1, 'Added a fictional academic result.'),
(2, 'CREATE', 'course_plan', 1, 'Published a fictional semester study plan.'),
(7, 'UPDATE', 'course_recommendation', 1, 'Student response example is available for testing.');

-- Recalculate the cached CGPA and completed-credit summaries for all demo students.
CALL sp_refresh_student_academic_summary(7);
CALL sp_refresh_student_academic_summary(8);
CALL sp_refresh_student_academic_summary(9);
CALL sp_refresh_student_academic_summary(10);
CALL sp_refresh_student_academic_summary(11);
CALL sp_refresh_student_academic_summary(12);
CALL sp_refresh_student_academic_summary(13);
CALL sp_refresh_student_academic_summary(14);
CALL sp_refresh_student_academic_summary(15);
CALL sp_refresh_student_academic_summary(16);

-- End of fresh-install script.
