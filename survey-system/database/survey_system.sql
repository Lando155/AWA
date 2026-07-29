-- =========================================================
-- IT 305 - ADVANCE WEB DEVELOPMENT
-- Web-Based Survey Management System for a Multipurpose Cooperative
-- Database: survey_system
-- =========================================================

DROP DATABASE IF EXISTS survey_system;
CREATE DATABASE survey_system;
USE survey_system;

-- ---------------------------------------------------------
-- 1. MEMBERS TABLE
-- Cooperative members who answer surveys
-- ---------------------------------------------------------
CREATE TABLE members (
    member_id INT AUTO_INCREMENT PRIMARY KEY,
    account_number VARCHAR(20) NOT NULL UNIQUE,   -- also used as username
    password VARCHAR(255) NOT NULL,               -- hashed password
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    contact_number VARCHAR(20),
    address VARCHAR(255),
    is_first_login TINYINT(1) NOT NULL DEFAULT 1, -- forces password change
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- 2. STAFF/ADMIN TABLE
-- Cooperative staff who manage surveys
-- ---------------------------------------------------------
CREATE TABLE staff (
    staff_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,                -- hashed password
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- 3. SURVEYS TABLE
-- ---------------------------------------------------------
CREATE TABLE surveys (
    survey_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    created_by INT NOT NULL,                       -- FK to staff
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('active','inactive','closed') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES staff(staff_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- 4. SURVEY QUESTIONS TABLE
-- ---------------------------------------------------------
CREATE TABLE survey_questions (
    question_id INT AUTO_INCREMENT PRIMARY KEY,
    survey_id INT NOT NULL,
    question_text VARCHAR(255) NOT NULL,
    question_type ENUM('multiple_choice','yes_no','rating','short_answer') NOT NULL,
    is_required TINYINT(1) NOT NULL DEFAULT 1,
    question_order INT NOT NULL DEFAULT 1,
    FOREIGN KEY (survey_id) REFERENCES surveys(survey_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- 5. SURVEY CHOICES TABLE
-- Used for multiple_choice questions (yes_no can be generated in code)
-- ---------------------------------------------------------
CREATE TABLE survey_choices (
    choice_id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    choice_text VARCHAR(150) NOT NULL,
    choice_order INT NOT NULL DEFAULT 1,
    FOREIGN KEY (question_id) REFERENCES survey_questions(question_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- 6. RESPONSES TABLE
-- One row per member per survey (the "header" record).
-- The UNIQUE key is what prevents a member from answering twice.
-- ---------------------------------------------------------
CREATE TABLE responses (
    response_id INT AUTO_INCREMENT PRIMARY KEY,
    survey_id INT NOT NULL,
    member_id INT NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_response (survey_id, member_id),  -- prevents duplicates
    FOREIGN KEY (survey_id) REFERENCES surveys(survey_id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- 7. RESPONSE ANSWERS TABLE
-- One row per question answered within a response
-- ---------------------------------------------------------
CREATE TABLE response_answers (
    answer_id INT AUTO_INCREMENT PRIMARY KEY,
    response_id INT NOT NULL,
    question_id INT NOT NULL,
    choice_id INT NULL,             -- used for multiple_choice / yes_no
    rating_value INT NULL,          -- used for rating (1-5)
    answer_text VARCHAR(500) NULL,  -- used for short_answer
    FOREIGN KEY (response_id) REFERENCES responses(response_id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES survey_questions(question_id) ON DELETE CASCADE,
    FOREIGN KEY (choice_id) REFERENCES survey_choices(choice_id) ON DELETE SET NULL
);

-- ---------------------------------------------------------
-- 8. SURVEY RESULTS TABLE
-- Cached/aggregated tally per choice, recomputed after each submission.
-- This makes the statistics dashboard fast (no need to recount every time).
-- ---------------------------------------------------------
CREATE TABLE survey_results (
    result_id INT AUTO_INCREMENT PRIMARY KEY,
    survey_id INT NOT NULL,
    question_id INT NOT NULL,
    choice_id INT NULL,             -- NULL for short_answer questions
    response_count INT NOT NULL DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (survey_id) REFERENCES surveys(survey_id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES survey_questions(question_id) ON DELETE CASCADE,
    FOREIGN KEY (choice_id) REFERENCES survey_choices(choice_id) ON DELETE CASCADE,
    UNIQUE KEY unique_result (question_id, choice_id)
);

-- ---------------------------------------------------------
-- 9. LOGIN HISTORY TABLE (optional, per requirements)
-- ---------------------------------------------------------
CREATE TABLE login_history (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('member','staff') NOT NULL,
    user_id INT NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45)
);

-- =========================================================
-- SAMPLE DATA FOR TESTING
-- =========================================================

-- Staff account (username: admin, password: admin123)
-- Hash was generated with bcrypt (works with PHP's password_verify)
INSERT INTO staff (username, password, full_name, role) VALUES
('admin', '$2b$10$Jg4ZPHCe54iEfibrMK9g5OXfmsF/eAV7QV1abzIZwBOcE0MvxIS3S', 'Cooperative Administrator', 'admin');

-- Member accounts (username = account_number, default password = same account_number)
-- e.g. account COOP-0001 logs in with password "COOP-0001"
INSERT INTO members (account_number, password, full_name, email, contact_number, address, is_first_login) VALUES
('COOP-0001', '$2b$10$ZMG3HFYG9dGukro5U3fU4u0XRqVhReH/Erg336oLEzct4/U3nV7YW', 'Juan Dela Cruz', 'juan@example.com', '09171234567', 'Hagonoy, Bulacan', 1),
('COOP-0002', '$2b$10$JD0B4fwQp/R.Zdy7TbF2q.yRVVadLH.chDF9.udgPw8UpJP4578iO', 'Maria Santos', 'maria@example.com', '09181234567', 'Malolos, Bulacan', 1),
('COOP-0003', '$2b$10$NjzVaEi8pdfh9Fg6x6bpOO53PVoR81vsOfQXDVz8WO1xTZixZoQS.', 'Pedro Reyes', 'pedro@example.com', '09191234567', 'Calumpit, Bulacan', 1);

-- Sample survey
INSERT INTO surveys (title, description, created_by, start_date, end_date, status) VALUES
('Cooperative Member Satisfaction Survey 2026',
 'Help us improve our services by answering this short survey.',
 1, '2026-07-01 00:00:00', '2026-08-31 23:59:59', 'active');

-- Sample questions for survey_id = 1
INSERT INTO survey_questions (survey_id, question_text, question_type, is_required, question_order) VALUES
(1, 'How satisfied are you with the cooperative services?', 'rating', 1, 1),
(1, 'Have you attended a cooperative seminar this year?', 'yes_no', 1, 2),
(1, 'Which service do you use the most?', 'multiple_choice', 1, 3),
(1, 'Any suggestions for improvement?', 'short_answer', 0, 4);

-- Choices for question_id = 3 (multiple choice)
INSERT INTO survey_choices (question_id, choice_text, choice_order) VALUES
(3, 'Savings and Loans', 1),
(3, 'Consumer Store', 2),
(3, 'Insurance Services', 3),
(3, 'Training and Seminars', 4);

-- Note: For 'yes_no' questions, the app generates Yes/No choices in code
-- (see includes/helpers.php in the next module) instead of storing them here,
-- but you may also choose to insert them as choices if you prefer a
-- fully data-driven approach. Both are acceptable for this activity.
