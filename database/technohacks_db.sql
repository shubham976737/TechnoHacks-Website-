-- =============================================================================
-- TechnoHacks Solutions Pvt. Ltd. — Complete Platform Database Schema
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `technohacks_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `technohacks_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. ROLES & PERMISSIONS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(60) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(80) NOT NULL UNIQUE,
  `name` VARCHAR(120) NOT NULL,
  `module` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. USERS & PROFILES
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL UNIQUE,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `user_type` ENUM('student','employee','admin') NOT NULL DEFAULT 'student',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `email_verified_at` DATETIME DEFAULT NULL,
  `failed_login_attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_type_active` (`user_type`, `is_active`),
  INDEX `idx_users_name` (`full_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `role_id`),
  CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_profiles` (
  `user_id` INT UNSIGNED PRIMARY KEY,
  `student_code` VARCHAR(30) UNIQUE DEFAULT NULL,
  `dob` DATE DEFAULT NULL,
  `gender` ENUM('male','female','other','prefer_not_to_say') DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `state` VARCHAR(100) DEFAULT NULL,
  `college` VARCHAR(200) DEFAULT NULL,
  `education_level` VARCHAR(100) DEFAULT NULL,
  `skills` VARCHAR(500) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `address` VARCHAR(300) DEFAULT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `resume_original_name` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_sp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_profiles` (
  `user_id` INT UNSIGNED PRIMARY KEY,
  `employee_code` VARCHAR(30) UNIQUE DEFAULT NULL,
  `designation` VARCHAR(120) DEFAULT NULL,
  `department` VARCHAR(120) DEFAULT NULL,
  `specialization` VARCHAR(200) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `joining_date` DATE DEFAULT NULL,
  `show_on_team` TINYINT(1) NOT NULL DEFAULT 0,
  `employment_status` ENUM('active','on_leave','resigned','terminated') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ep_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL UNIQUE,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_prt_user` (`user_id`),
  CONSTRAINT `fk_prt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_verification_tokens` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL UNIQUE,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_evt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. COURSES, BATCHES, LESSONS & MATERIALS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `course_categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `icon` VARCHAR(60) DEFAULT 'bi-code-slash',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(200) NOT NULL UNIQUE,
  `short_description` VARCHAR(350) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `learning_outcomes` TEXT DEFAULT NULL,
  `syllabus` TEXT DEFAULT NULL,
  `duration` VARCHAR(80) DEFAULT NULL,
  `level` ENUM('Beginner','Intermediate','Advanced','All Levels') NOT NULL DEFAULT 'Beginner',
  `fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `max_students` INT UNSIGNED NOT NULL DEFAULT 50,
  `thumbnail` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `certificate_min_attendance` DECIMAL(5,2) NOT NULL DEFAULT 75.00,
  `certificate_min_quiz_avg` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
  `certificate_min_assignments` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_courses_status` (`status`, `is_active`, `is_featured`),
  CONSTRAINT `fk_courses_cat` FOREIGN KEY (`category_id`) REFERENCES `course_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_courses_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_batches` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `batch_name` VARCHAR(120) NOT NULL,
  `batch_code` VARCHAR(40) NOT NULL UNIQUE,
  `instructor_id` INT UNSIGNED DEFAULT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `schedule_info` VARCHAR(200) DEFAULT NULL,
  `capacity` INT UNSIGNED NOT NULL DEFAULT 40,
  `status` ENUM('upcoming','active','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_cb_course` (`course_id`, `status`),
  CONSTRAINT `fk_cb_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cb_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_employee_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `assignment_role` ENUM('instructor','coordinator','assistant') NOT NULL DEFAULT 'instructor',
  `assigned_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_cea_unique` (`course_id`, `employee_id`, `batch_id`),
  CONSTRAINT `fk_cea_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cea_batch` FOREIGN KEY (`batch_id`) REFERENCES `course_batches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cea_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cea_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_lessons` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `content` TEXT DEFAULT NULL,
  `video_url` VARCHAR(500) DEFAULT NULL,
  `lesson_order` INT NOT NULL DEFAULT 1,
  `duration_minutes` INT UNSIGNED DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_cl_course` (`course_id`, `lesson_order`),
  CONSTRAINT `fk_cl_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cl_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_materials` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `material_type` ENUM('note','pdf','presentation','video','link','resource') NOT NULL DEFAULT 'pdf',
  `file_path` VARCHAR(255) DEFAULT NULL,
  `original_name` VARCHAR(255) DEFAULT NULL,
  `file_size` INT UNSIGNED DEFAULT 0,
  `mime_type` VARCHAR(120) DEFAULT NULL,
  `external_url` VARCHAR(500) DEFAULT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_cm_course` (`course_id`, `is_published`),
  CONSTRAINT `fk_cm_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cm_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cm_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. REGISTRATIONS & ENROLLMENTS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `course_registrations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `preferred_batch_id` INT UNSIGNED DEFAULT NULL,
  `motivation` TEXT DEFAULT NULL,
  `status` ENUM('pending','approved','rejected','cancelled','archived') NOT NULL DEFAULT 'pending',
  `remarks` TEXT DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_cr_student_course` (`student_id`, `course_id`, `status`),
  INDEX `idx_cr_status` (`status`),
  CONSTRAINT `fk_cr_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cr_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cr_batch` FOREIGN KEY (`preferred_batch_id`) REFERENCES `course_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cr_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enrollments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `registration_id` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('active','completed','dropped','suspended') NOT NULL DEFAULT 'active',
  `progress_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `enrolled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_enrollment_student_course` (`student_id`, `course_id`),
  INDEX `idx_enroll_course` (`course_id`, `status`),
  CONSTRAINT `fk_en_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_en_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_en_batch` FOREIGN KEY (`batch_id`) REFERENCES `course_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_en_reg` FOREIGN KEY (`registration_id`) REFERENCES `course_registrations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. INTERNSHIPS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `internship_programs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(200) NOT NULL UNIQUE,
  `department` VARCHAR(120) NOT NULL,
  `technology` VARCHAR(180) DEFAULT NULL,
  `duration` VARCHAR(80) NOT NULL,
  `stipend_info` VARCHAR(120) DEFAULT 'Unpaid / Performance Based',
  `mode` ENUM('onsite','remote','hybrid') NOT NULL DEFAULT 'remote',
  `description` TEXT DEFAULT NULL,
  `eligibility` TEXT DEFAULT NULL,
  `skills_required` VARCHAR(500) DEFAULT NULL,
  `max_positions` INT UNSIGNED NOT NULL DEFAULT 25,
  `application_deadline` DATE DEFAULT NULL,
  `status` ENUM('draft','active','closed','archived') NOT NULL DEFAULT 'active',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_ip_status` (`status`, `is_featured`),
  CONSTRAINT `fk_ip_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `internship_applications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `internship_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `resume_original_name` VARCHAR(255) DEFAULT NULL,
  `cover_letter` TEXT DEFAULT NULL,
  `portfolio_url` VARCHAR(500) DEFAULT NULL,
  `status` ENUM('pending','shortlisted','approved','rejected','in_progress','completed','withdrawn') NOT NULL DEFAULT 'pending',
  `remarks` TEXT DEFAULT NULL,
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_ia_student_internship` (`internship_id`, `student_id`),
  INDEX `idx_ia_status` (`status`),
  CONSTRAINT `fk_ia_internship` FOREIGN KEY (`internship_id`) REFERENCES `internship_programs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ia_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ia_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `internship_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT UNSIGNED NOT NULL UNIQUE,
  `mentor_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED DEFAULT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `completion_status` ENUM('assigned','in_progress','completed','terminated') NOT NULL DEFAULT 'assigned',
  `progress_notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ias_app` FOREIGN KEY (`application_id`) REFERENCES `internship_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ias_mentor` FOREIGN KEY (`mentor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ias_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. QUIZZES
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `quizzes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `quiz_date` DATE DEFAULT NULL,
  `available_from` DATETIME DEFAULT NULL,
  `available_until` DATETIME DEFAULT NULL,
  `time_limit_minutes` INT UNSIGNED DEFAULT 0,
  `total_marks` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `passing_marks` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `max_attempts` INT UNSIGNED NOT NULL DEFAULT 1,
  `release_results` TINYINT(1) NOT NULL DEFAULT 1,
  `show_answers_after_release` TINYINT(1) NOT NULL DEFAULT 1,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_q_course` (`course_id`, `is_published`),
  CONSTRAINT `fk_q_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_q_batch` FOREIGN KEY (`batch_id`) REFERENCES `course_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_q_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_questions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT UNSIGNED NOT NULL,
  `question_text` TEXT NOT NULL,
  `question_order` INT NOT NULL DEFAULT 1,
  `marks` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  `explanation` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_qq_quiz` (`quiz_id`, `question_order`),
  CONSTRAINT `fk_qq_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_options` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `question_id` INT UNSIGNED NOT NULL,
  `option_text` VARCHAR(500) NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `option_order` INT NOT NULL DEFAULT 1,
  INDEX `idx_qo_q` (`question_id`),
  CONSTRAINT `fk_qo_question` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `attempt_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `submitted_at` DATETIME DEFAULT NULL,
  `score` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `total_marks` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `passed` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('in_progress','submitted','expired') NOT NULL DEFAULT 'in_progress',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_qa_attempt` (`quiz_id`, `student_id`, `attempt_number`),
  INDEX `idx_qa_student` (`student_id`, `quiz_id`),
  CONSTRAINT `fk_qa_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_qa_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_answers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `attempt_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `selected_option_id` INT UNSIGNED DEFAULT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `marks_awarded` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  UNIQUE KEY `uk_qans_unique` (`attempt_id`, `question_id`),
  CONSTRAINT `fk_qans_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_qans_question` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_qans_option` FOREIGN KEY (`selected_option_id`) REFERENCES `quiz_options` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. ASSIGNMENTS & ATTENDANCE
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `instructions` TEXT NOT NULL,
  `due_date` DATETIME DEFAULT NULL,
  `max_marks` DECIMAL(6,2) NOT NULL DEFAULT 100.00,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `attachment_original_name` VARCHAR(255) DEFAULT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_asg_course` (`course_id`, `is_published`),
  CONSTRAINT `fk_asg_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_asg_batch` FOREIGN KEY (`batch_id`) REFERENCES `course_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_asg_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assignment_submissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `assignment_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `submission_text` TEXT DEFAULT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `original_name` VARCHAR(255) DEFAULT NULL,
  `file_size` INT UNSIGNED DEFAULT 0,
  `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `marks` DECIMAL(6,2) DEFAULT NULL,
  `feedback` TEXT DEFAULT NULL,
  `status` ENUM('submitted','under_review','graded','resubmit_requested') NOT NULL DEFAULT 'submitted',
  `graded_by` INT UNSIGNED DEFAULT NULL,
  `graded_at` DATETIME DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_as_unique` (`assignment_id`, `student_id`),
  CONSTRAINT `fk_as_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_as_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_as_grader` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('present','absent','late','excused') NOT NULL DEFAULT 'present',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `marked_by` INT UNSIGNED DEFAULT NULL,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_att_unique` (`student_id`, `course_id`, `attendance_date`),
  INDEX `idx_att_course_date` (`course_id`, `attendance_date`),
  CONSTRAINT `fk_att_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_batch` FOREIGN KEY (`batch_id`) REFERENCES `course_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_marker` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_att_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance_audit` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `attendance_id` INT UNSIGNED DEFAULT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `old_status` VARCHAR(20) NOT NULL,
  `new_status` VARCHAR(20) NOT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `changed_by` INT UNSIGNED DEFAULT NULL,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_aa_att` FOREIGN KEY (`attendance_id`) REFERENCES `attendance` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_aa_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. CERTIFICATES
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `certificates` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `certificate_code` VARCHAR(50) NOT NULL UNIQUE,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `enrollment_id` INT UNSIGNED DEFAULT NULL,
  `student_name_snapshot` VARCHAR(150) NOT NULL,
  `course_name_snapshot` VARCHAR(180) NOT NULL,
  `issue_date` DATE NOT NULL,
  `authorized_name` VARCHAR(120) DEFAULT 'Director, Academic Operations',
  `authorized_designation` VARCHAR(120) DEFAULT 'TechnoHacks Solutions Pvt. Ltd.',
  `status` ENUM('pending','issued','revoked') NOT NULL DEFAULT 'issued',
  `issued_by` INT UNSIGNED DEFAULT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_cert_student_course` (`student_id`, `course_id`),
  CONSTRAINT `fk_cert_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cert_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cert_enroll` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cert_issuer` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `certificate_verification` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `certificate_id` INT UNSIGNED DEFAULT NULL,
  `certificate_code` VARCHAR(50) NOT NULL,
  `verified_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verifier_ip` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  CONSTRAINT `fk_cv_cert` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. ANNOUNCEMENTS, NOTIFICATIONS & SUPPORT
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `batch_id` INT UNSIGNED DEFAULT NULL,
  `audience` ENUM('all','students','employees','course','public') NOT NULL DEFAULT 'all',
  `title` VARCHAR(180) NOT NULL,
  `content` TEXT NOT NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ann_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ann_batch` FOREIGN KEY (`batch_id`) REFERENCES `course_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ann_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL DEFAULT 'info',
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `link_url` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notif_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'General',
  `message` TEXT NOT NULL,
  `status` ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `admin_reply` TEXT DEFAULT NULL,
  `replied_by` INT UNSIGNED DEFAULT NULL,
  `replied_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_st_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_st_replier` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. SERVICES & CLIENT ENQUIRY CRM
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(170) NOT NULL UNIQUE,
  `icon` VARCHAR(60) DEFAULT 'bi-laptop',
  `short_description` VARCHAR(320) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `features` TEXT DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_enquiries` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `reference_no` VARCHAR(40) NOT NULL UNIQUE,
  `full_name` VARCHAR(150) NOT NULL,
  `company_name` VARCHAR(180) DEFAULT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `service_id` INT UNSIGNED DEFAULT NULL,
  `service_name_other` VARCHAR(150) DEFAULT NULL,
  `project_title` VARCHAR(200) NOT NULL,
  `project_description` TEXT NOT NULL,
  `estimated_budget` VARCHAR(100) DEFAULT NULL,
  `expected_timeline` VARCHAR(100) DEFAULT NULL,
  `preferred_contact_method` ENUM('email','phone','whatsapp','video_call') NOT NULL DEFAULT 'email',
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `attachment_original_name` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('new','under_review','contacted','quotation_sent','converted','on_hold','closed_lost','cancelled') NOT NULL DEFAULT 'new',
  `priority` ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_ce_status` (`status`, `created_at`),
  INDEX `idx_ce_assigned` (`assigned_to`),
  CONSTRAINT `fk_ce_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ce_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enquiry_assignments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED DEFAULT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ea_enq` FOREIGN KEY (`enquiry_id`) REFERENCES `client_enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ea_emp` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ea_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enquiry_notes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `note` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_enq_note_enq` FOREIGN KEY (`enquiry_id`) REFERENCES `client_enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enq_note_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enquiry_status_history` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `old_status` VARCHAR(40) DEFAULT NULL,
  `new_status` VARCHAR(40) NOT NULL,
  `remarks` VARCHAR(255) DEFAULT NULL,
  `changed_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_esh_enq` FOREIGN KEY (`enquiry_id`) REFERENCES `client_enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_esh_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enquiry_followups` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `followup_date` DATETIME NOT NULL,
  `followup_type` ENUM('call','email','meeting','whatsapp','other') NOT NULL DEFAULT 'call',
  `summary` VARCHAR(500) NOT NULL,
  `status` ENUM('pending','completed','missed','cancelled') NOT NULL DEFAULT 'pending',
  `completed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ef_emp_date` (`employee_id`, `followup_date`, `status`),
  CONSTRAINT `fk_ef_enq` FOREIGN KEY (`enquiry_id`) REFERENCES `client_enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ef_emp` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quotations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `quotation_no` VARCHAR(40) NOT NULL UNIQUE,
  `title` VARCHAR(180) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `valid_until` DATE DEFAULT NULL,
  `scope_summary` TEXT DEFAULT NULL,
  `status` ENUM('draft','sent','accepted','rejected','expired') NOT NULL DEFAULT 'draft',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `sent_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_qt_enq` FOREIGN KEY (`enquiry_id`) REFERENCES `client_enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_qt_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. PUBLIC CONTENT, CONTACT, SETTINGS & AUDIT LOGS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `reply_notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cm_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `faqs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category` VARCHAR(80) NOT NULL DEFAULT 'General',
  `question` VARCHAR(300) NOT NULL,
  `answer` TEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED DEFAULT NULL,
  `author_name` VARCHAR(120) NOT NULL,
  `author_role` VARCHAR(120) DEFAULT 'Student',
  `company_or_college` VARCHAR(160) DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `content` TEXT NOT NULL,
  `is_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_test_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `website_settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(80) DEFAULT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `metadata_json` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_al_action_date` (`action`, `created_at`),
  INDEX `idx_al_user` (`user_id`),
  CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- SEED DATA (Roles, Permissions, Settings, Public Catalog & CMS Content)
-- NOTE: No Super Admin user is seeded here for security.
--       Create the first Super Admin via /setup/create-admin.php
-- =============================================================================

INSERT IGNORE INTO `roles` (`slug`, `name`, `description`, `is_system`) VALUES
('super_admin', 'Super Admin', 'Full unrestricted system control and administration.', 1),
('admin', 'Administrator', 'Operational administration across portals and CRM.', 1),
('student_coordinator', 'Student Coordinator', 'Manages student records, course registrations, and enrollments.', 1),
('internship_coordinator', 'Internship Coordinator', 'Manages internship programs, applications, and mentor assignments.', 1),
('course_instructor', 'Course Instructor', 'Employee responsible for teaching, materials, quizzes, assignments, and attendance.', 1),
('client_enquiry_manager', 'Client Enquiry Manager', 'Manages client enquiries, follow-ups, quotations, and conversions.', 1),
('employee', 'Employee', 'General company employee account with assigned permissions.', 1),
('student', 'Student', 'Registered student with access to registration and enrolled LMS.', 1);

INSERT IGNORE INTO `permissions` (`slug`, `name`, `module`, `description`) VALUES
('manage_students', 'Manage Students', 'Students', 'View, search, edit, and manage student accounts and profiles.'),
('approve_registrations', 'Approve Registrations', 'Students', 'Review, approve, or reject course registrations and assign batches.'),
('manage_internships', 'Manage Internships', 'Internships', 'Manage internship programs, applications, mentors, and completions.'),
('manage_courses', 'Manage Courses', 'Courses', 'Create, edit, publish, archive courses, categories, and batches.'),
('manage_materials', 'Manage Course Materials', 'LMS', 'Upload and manage lessons and learning materials.'),
('manage_quizzes', 'Manage Quizzes', 'LMS', 'Create, publish quizzes, manage MCQ questions, and view results.'),
('manage_attendance', 'Manage Attendance', 'LMS', 'Mark and update daily attendance with audit logging.'),
('manage_assignments', 'Manage Assignments', 'LMS', 'Create assignments, review submissions, grade, and give feedback.'),
('manage_certificates', 'Manage Certificates', 'LMS', 'View eligible students, issue, and revoke certificates.'),
('manage_enquiries', 'Manage Client Enquiries', 'CRM', 'View, assign, note, follow up, quote, and convert client enquiries.'),
('manage_employees', 'Manage Employees', 'Admin', 'Create, edit, activate/deactivate employees and assign courses.'),
('manage_roles', 'Manage Roles & Permissions', 'Admin', 'Configure roles and role-permission mappings.'),
('manage_content', 'Manage Website Content', 'CMS', 'Edit homepage, about, services, FAQs, testimonials, and announcements.'),
('view_reports', 'View & Export Reports', 'Reports', 'Generate and export operational and academic reports.'),
('manage_settings', 'Manage System Settings', 'System', 'Update company info, SMTP, upload limits, and maintenance settings.'),
('view_activity_logs', 'View Audit Logs', 'System', 'Inspect security and operational audit logs.');

-- Super Admin gets all permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p WHERE r.slug = 'super_admin';

-- Administrator gets all except manage_roles and manage_settings
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r CROSS JOIN `permissions` p
WHERE r.slug = 'admin' AND p.slug NOT IN ('manage_roles', 'manage_settings');

-- Student Coordinator
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN ('manage_students','approve_registrations','view_reports')
WHERE r.slug = 'student_coordinator';

-- Internship Coordinator
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN ('manage_students','manage_internships','view_reports')
WHERE r.slug = 'internship_coordinator';

-- Course Instructor (strictly assigned subjects: syllabus/materials, daily quizzes, assignments, attendance)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN ('manage_materials','manage_quizzes','manage_attendance','manage_assignments')
WHERE r.slug = 'course_instructor';

-- General Employee (strictly assigned subjects: syllabus/materials, daily quizzes, assignments, attendance; Super Admin retains unrestricted access)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN ('manage_materials','manage_quizzes','manage_attendance','manage_assignments')
WHERE r.slug = 'employee';

-- Client Enquiry Manager
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r JOIN `permissions` p ON p.slug IN ('manage_enquiries','view_reports')
WHERE r.slug = 'client_enquiry_manager';

-- Default Website Settings
INSERT IGNORE INTO `website_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('company_name', 'TechnoHacks Solutions Pvt. Ltd.', 'general'),
('company_brand', 'TechnoHacks EduTech', 'general'),
('company_industry', 'IT Services, Software Development & Technology Training', 'general'),
('company_founded', '2021', 'general'),
('company_founder', 'Sandip Gavit', 'general'),
('company_founder_role', 'Founder & CEO', 'general'),
('company_tagline', 'Let''s Grow Together', 'general'),
('company_email', 'info@technohacks.co.in', 'contact'),
('internship_email', 'internships@technohacks.co.in', 'contact'),
('company_phone', '+91 82089 37014', 'contact'),
('company_address', '10, 2nd Floor, Devikrupa Apartment, Vidya Vikas Circle, Gangapur Road, Nashik, Maharashtra 422005, India', 'contact'),
('company_cin', 'U62099MH2024PTC424756', 'general'),
('company_official_website', 'https://technohacks.co.in/', 'general'),
('company_website', 'http://localhost/technohacks/', 'general'),
('hero_badge', 'TechnoHacks EduTech · Est. 2021 · Let''s Grow Together', 'homepage'),
('hero_title', 'Let''s Grow Together — Tech Training, Internships & Digital Solutions', 'homepage'),
('hero_subtitle', 'TechnoHacks Solutions Pvt. Ltd. (TechnoHacks EduTech), headquartered in Nashik, Maharashtra, delivers IT services, software development, and practical technology training.', 'homepage'),
('about_intro', 'Founded in 2021 and headquartered in Nashik, Maharashtra, India, TechnoHacks Solutions Pvt. Ltd. (operating under the brand TechnoHacks EduTech) operates at the intersection of IT Services, Software Development, and Technology Training — delivering practical, project-based learning, mentored internships, and reliable digital solutions.', 'about'),
('about_mission', 'Empower students and businesses through technology education, practical experience, and innovative digital solutions.', 'about'),
('about_vision', 'Become a trusted technology partner for career development and business digital transformation.', 'about'),
('footer_about', 'TechnoHacks Solutions Pvt. Ltd. (TechnoHacks EduTech) — IT Services, Software Development & Technology Training. Founded 2021 · Nashik, Maharashtra, India.', 'footer'),
('social_linkedin', 'https://linkedin.com', 'social'),
('social_github', 'https://github.com', 'social'),
('social_twitter', 'https://x.com', 'social'),
('social_instagram', 'https://instagram.com', 'social'),
('certificate_authority_name', 'Sandip Gavit', 'certificate'),
('certificate_authority_designation', 'Founder & CEO, TechnoHacks Solutions Pvt. Ltd.', 'certificate'),
('certificate_prefix', 'TH-CERT', 'certificate'),
('max_upload_mb', '10', 'uploads'),
('timezone', 'Asia/Kolkata', 'general'),
('maintenance_mode', '0', 'general'),
('smtp_enabled', '0', 'email'),
('smtp_host', '', 'email'),
('smtp_port', '587', 'email'),
('smtp_user', '', 'email'),
('smtp_pass', '', 'email'),
('smtp_from_email', 'noreply@technohacks.local', 'email'),
('smtp_from_name', 'TechnoHacks Solutions Pvt. Ltd.', 'email'),
('email_verification_required', '0', 'email');

-- Course Categories (8 Internship & Training Domains)
INSERT IGNORE INTO `course_categories` (`id`, `name`, `slug`, `description`, `icon`, `is_active`, `sort_order`) VALUES
(1, 'Web Development', 'web-development', 'Responsive websites, frontend standards, and dynamic backend web applications.', 'bi-globe2', 1, 1),
(2, 'Python & Java Programming', 'python-java-programming', 'Core and advanced programming foundations in Python and Java.', 'bi-filetype-py', 1, 2),
(3, 'Full Stack Development', 'full-stack-development', 'End-to-end frontend, backend, database, and deployment engineering.', 'bi-layers', 1, 3),
(4, 'Data Science & Analytics', 'data-science-analytics', 'Data wrangling, SQL analytics, visualization, and business intelligence.', 'bi-bar-chart-line', 1, 4),
(5, 'Cybersecurity', 'cybersecurity', 'Ethical hacking fundamentals, secure coding, and defensive security.', 'bi-shield-lock', 1, 5),
(6, 'AI & Machine Learning', 'ai-machine-learning', 'Machine learning workflows, predictive modeling, and applied AI.', 'bi-robot', 1, 6),
(7, 'UI/UX & Graphic Design', 'ui-ux-graphic-design', 'User research, wireframing, visual branding, and design systems.', 'bi-palette', 1, 7),
(8, 'Digital Marketing', 'digital-marketing', 'SEO, social media strategy, performance marketing, and brand growth.', 'bi-megaphone', 1, 8);

-- Sample Courses (Published & Active)
INSERT IGNORE INTO `courses` (`id`, `category_id`, `title`, `slug`, `short_description`, `description`, `learning_outcomes`, `syllabus`, `duration`, `level`, `fee`, `max_students`, `status`, `is_featured`, `is_active`, `certificate_min_attendance`, `certificate_min_quiz_avg`, `certificate_min_assignments`) VALUES
(1, 3, 'Full-Stack PHP & MySQL Web Engineering', 'full-stack-php-mysql-web-engineering',
 'Master secure, database-driven web application development using Core PHP, MySQL, Bootstrap 5, and JavaScript.',
 'Build complete production-style web platforms from scratch. You will design normalized MySQL schemas, write secure prepared-statement PHP backends, implement role-based authentication, CSRF protection, file uploads, and responsive Bootstrap 5 interfaces.',
 'Design normalized relational databases in MySQL\nBuild secure Core PHP backends with PDO and prepared statements\nImplement authentication, RBAC, and CSRF protection\nDeliver responsive mobile-first frontends using HTML5, CSS3, JS, and Bootstrap 5',
 'Module 1: Web Architecture, HTML5, CSS3 & Bootstrap 5\nModule 2: JavaScript DOM, Forms & Asynchronous Requests\nModule 3: Core PHP Foundations & Modular Architecture\nModule 4: MySQL Database Design & Normalization\nModule 5: Security Hardening (XSS, SQLi, CSRF, Uploads)\nModule 6: Capstone Web Platform Deployment',
 '12 Weeks', 'Beginner', 4999.00, 60, 'published', 1, 1, 75.00, 50.00, 1),
(2, 4, 'Python Programming & Data Analytics', 'python-programming-data-analytics',
 'Learn Python from fundamentals through real-world data wrangling, exploratory analysis, and dashboard reporting.',
 'Gain hands-on fluency in Python, NumPy, Pandas, SQL integration, and data visualization. Finish with portfolio-ready analytics case studies guided by industry practitioners.',
 'Write clean, modular Python programs\nClean, transform, and analyze datasets using Pandas\nBuild clear analytical charts and executive reports\nQuery relational databases directly from Python',
 'Module 1: Python Syntax, Functions & OOP\nModule 2: File Handling, APIs & Automation\nModule 3: NumPy & Pandas Data Manipulation\nModule 4: Data Visualization & Storytelling\nModule 5: SQL for Analytics\nModule 6: End-to-End Analytics Capstone',
 '10 Weeks', 'Beginner', 5499.00, 50, 'published', 1, 1, 75.00, 50.00, 1),
(3, 5, 'Cybersecurity & Secure Coding Essentials', 'cybersecurity-secure-coding-essentials',
 'Understand OWASP Top 10 vulnerabilities, threat modeling, network security, and defensive engineering practices.',
 'Designed for developers and aspiring security analysts, this practical course walks through real vulnerability classes, secure authentication flows, HTTP security headers, and incident triage.',
 'Identify and remediate OWASP Top 10 web risks\nPerform structured secure code reviews\nConfigure HTTP security headers and session protections\nApply threat modeling to web architectures',
 'Module 1: Security Fundamentals & Threat Landscape\nModule 2: Network & Web Protocols\nModule 3: OWASP Top 10 Deep Dive\nModule 4: Secure Authentication & Authorization\nModule 5: File Upload, API & Database Hardening\nModule 6: Defensive Audit Capstone',
 '8 Weeks', 'Intermediate', 6999.00, 40, 'published', 1, 1, 75.00, 55.00, 1),
(4, 7, 'Modern UI/UX Design Systems', 'modern-ui-ux-design-systems',
 'Craft intuitive digital products through user research, wireframing, prototyping, and responsive design systems.',
 'Learn how product teams translate business goals into clear, accessible, and visually compelling web and mobile interfaces backed by usability testing.',
 'Conduct structured user research and journey mapping\nBuild scalable color, typography, and component tokens\nDesign responsive interfaces for desktop and mobile\nValidate designs through usability testing',
 'Module 1: Foundations of UX & Human-Centered Design\nModule 2: Information Architecture & Wireframing\nModule 3: Visual Hierarchy & Color Systems\nModule 4: Interactive Prototyping & Micro-interactions\nModule 5: Accessibility & Responsive Handoff\nModule 6: Portfolio Case Study',
 '8 Weeks', 'All Levels', 4499.00, 45, 'published', 0, 1, 75.00, 50.00, 1);

-- Default Batches
INSERT IGNORE INTO `course_batches` (`id`, `course_id`, `batch_name`, `batch_code`, `start_date`, `end_date`, `schedule_info`, `capacity`, `status`) VALUES
(1, 1, 'PHP Full-Stack Morning Batch', 'TH-PHP-2027-A', '2027-01-10', '2027-04-04', 'Mon - Fri, 09:30 AM - 11:00 AM', 40, 'upcoming'),
(2, 2, 'Python Analytics Weekend Batch', 'TH-PY-2027-A', '2027-01-16', '2027-03-27', 'Sat - Sun, 10:00 AM - 01:00 PM', 35, 'upcoming'),
(3, 3, 'Cybersecurity Evening Batch', 'TH-SEC-2027-A', '2027-01-18', '2027-03-15', 'Mon, Wed, Fri, 06:30 PM - 08:30 PM', 30, 'upcoming');

-- Sample Active Internships (8 Official TechnoHacks Domains)
INSERT IGNORE INTO `internship_programs` (`id`, `title`, `slug`, `department`, `technology`, `duration`, `stipend_info`, `mode`, `description`, `eligibility`, `skills_required`, `max_positions`, `application_deadline`, `status`, `is_featured`) VALUES
(1, 'Web Development Internship', 'web-development-internship', 'Web Development', 'HTML5, CSS3, JavaScript, Bootstrap 5, PHP, MySQL', '2 Months', 'Performance-Based Certificate', 'remote',
 'Build responsive corporate websites and dynamic database-driven web applications with weekly mentorship and code reviews.',
 'Pursuing or completed B.E./B.Tech, BCA, MCA, B.Sc IT/CS, or equivalent practical portfolio.',
 'HTML5, CSS3, JavaScript, PHP, MySQL, Git', 30, '2027-06-30', 'active', 1),
(2, 'Python & Java Programming Internship', 'python-java-programming-internship', 'Software Engineering', 'Python, Java, OOP, Data Structures, SQL', '2 Months', 'Performance-Based Certificate', 'remote',
 'Strengthen core software engineering skills by solving real programming problems and building modular Python and Java applications.',
 'Open to students and graduates with basic programming familiarity in Python or Java.',
 'Python, Java, OOP, Problem Solving, SQL', 25, '2027-06-30', 'active', 1),
(3, 'Full Stack Development Internship', 'full-stack-development-internship', 'Full Stack', 'Frontend, Core PHP / APIs, MySQL, Responsive UI', '3 Months', 'Performance-Based Certificate & PPO Track', 'remote',
 'Work end-to-end across UI design, backend architecture, relational databases, security hardening, and deployment.',
 'Students or early-career developers with foundational web programming skills.',
 'HTML, CSS, JavaScript, Backend Dev, SQL, Git', 25, '2027-06-30', 'active', 1),
(4, 'Data Science & Analytics Internship', 'data-science-analytics-internship', 'Data Science', 'Python, Pandas, SQL, Data Visualization', '2 Months', 'Performance-Based Certificate', 'remote',
 'Assist in dataset cleaning, exploratory analysis, KPI dashboard development, and actionable business reporting.',
 'Open to students and recent graduates with foundational Python and SQL knowledge.',
 'Python, SQL, Pandas, Excel, Data Visualization', 20, '2027-06-30', 'active', 1),
(5, 'Cybersecurity Internship', 'cybersecurity-internship', 'Cybersecurity', 'OWASP Top 10, Secure Coding, Vulnerability Assessment', '3 Months', 'Performance-Based Certificate', 'hybrid',
 'Support defensive application security testing, audit checklists, HTTP hardening reviews, and security documentation.',
 'Familiarity with web fundamentals, networking concepts, and Linux basics.',
 'Web Security, OWASP Top 10, Networking, Linux', 15, '2027-06-30', 'active', 0),
(6, 'AI & Machine Learning Internship', 'ai-machine-learning-internship', 'AI & ML', 'Python, Scikit-learn, Data Modeling, Applied AI', '3 Months', 'Performance-Based Certificate', 'remote',
 'Explore supervised and unsupervised ML workflows, feature engineering, model evaluation, and applied AI prototypes.',
 'Students with basic Python, mathematics, and data handling skills.',
 'Python, Statistics, Machine Learning, NumPy, Pandas', 20, '2027-06-30', 'active', 0),
(7, 'UI/UX & Graphic Design Internship', 'ui-ux-graphic-design-internship', 'Design', 'Figma, Wireframing, Design Systems, Brand Graphics', '2 Months', 'Performance-Based Certificate', 'hybrid',
 'Collaborate with developers to craft wireframes, clickable prototypes, component libraries, and engaging visual assets.',
 'Students or early-career designers eager to build a real design portfolio.',
 'UI Design, UX Research, Graphic Design, Figma, Accessibility', 15, '2027-06-30', 'active', 0),
(8, 'Digital Marketing Internship', 'digital-marketing-internship', 'Marketing', 'SEO, Social Media, Content Strategy, Analytics', '2 Months', 'Performance-Based Certificate', 'remote',
 'Plan campaigns, optimize content for search visibility, analyze audience engagement, and support real brand growth initiatives.',
 'Open to students and graduates passionate about digital branding and communication.',
 'SEO, Social Media Marketing, Content Writing, Analytics', 20, '2027-06-30', 'active', 0);

-- Sample Services (6 Official Core Services — Managed via Super Admin CMS)
INSERT IGNORE INTO `services` (`id`, `title`, `slug`, `icon`, `short_description`, `description`, `features`, `sort_order`, `is_active`) VALUES
(1, 'Website & Software Development', 'website-software-development', 'bi-code-slash',
 'Responsive corporate websites, custom web platforms, ERP/CRM portals, and scalable business software.',
 'We engineer modern websites and custom software applications with clean relational databases, role-based security, responsive Bootstrap UI, and maintainable backend architectures.',
 'Responsive corporate websites & portals\nCustom CRM, LMS & management systems\nSecure database & RBAC architecture\nDeployment, QA & ongoing support', 1, 1),
(2, 'Cybersecurity', 'cybersecurity', 'bi-shield-lock',
 'Defensive security reviews, vulnerability assessments, secure coding audits, and web hardening.',
 'Protect your digital assets with proactive security audits, OWASP-aligned remediation guidance, authentication hardening, and security awareness best practices.',
 'Web application security reviews\nOWASP Top 10 risk remediation\nAuthentication & access control audits\nSecurity documentation & guidance', 2, 1),
(3, 'Digital Marketing', 'digital-marketing', 'bi-megaphone',
 'Results-focused SEO, social media marketing, content strategy, and online brand growth.',
 'Expand your digital reach and turn visibility into measurable enquiries with structured search optimization, compelling content, and data-backed campaign tracking.',
 'Search Engine Optimization (SEO)\nSocial media & content strategy\nLead generation campaigns\nPerformance tracking & reporting', 3, 1),
(4, 'Corporate Training', 'corporate-training', 'bi-easel',
 'Practical upskilling workshops and industry-focused technical training for teams and institutions.',
 'Equip students, faculty, and corporate teams with hands-on skills across web engineering, Python, Java, cybersecurity, data analytics, AI, UI/UX, and digital marketing.',
 'Hands-on project-based bootcamps\nCustomized institutional & team tracks\nAssessment, quizzes & certificates\nMentorship from practicing engineers', 4, 1),
(5, 'IT Consulting', 'it-consulting', 'bi-diagram-3',
 'Architecture reviews, technology roadmaps, codebase audits, and strategic digital advisory.',
 'Partner with experienced TechnoHacks consultants to evaluate technology choices, reduce technical risk, improve system performance, and plan scalable growth.',
 'Software architecture & DB audits\nTechnology stack & roadmap planning\nPerformance & security advisory\nProject discovery & estimation', 5, 1),
(6, 'Digital Transformation', 'digital-transformation', 'bi-lightning-charge',
 'Modernize manual workflows with centralized portals, automation, analytics, and integrated systems.',
 'Replace fragmented spreadsheets and manual approvals with unified digital platforms that streamline operations and give leadership clear real-time visibility.',
 'Workflow & approval automation\nCentralized management portals\nKPI dashboards & reporting exports\nTeam onboarding & change support', 6, 1);

-- Sample FAQs
INSERT IGNORE INTO `faqs` (`id`, `category`, `question`, `answer`, `sort_order`, `is_active`) VALUES
(1, 'Courses', 'How do I enroll in a TechnoHacks course?', 'Create a free student account through the Register page, browse available courses, and submit a registration request. Once our coordinator approves your registration, you immediately gain access to the Student LMS portal.', 1, 1),
(2, 'Courses', 'Do I receive a verifiable certificate after completing a course?', 'Yes. Certificates are generated once you satisfy the configured eligibility criteria (attendance percentage, quiz average, and required assignments). Every certificate includes a unique Certificate ID verifiable publicly on our website.', 2, 1),
(3, 'Internships', 'How does the internship application process work?', 'Register as a student, open the Internships section, upload your latest resume, and submit your application. Authorized coordinators review your profile, shortlist candidates, approve selected applicants, and assign a mentor.', 3, 1),
(4, 'LMS', 'Can I attempt daily quizzes more than once?', 'Each quiz displays its configured attempt limit, availability window, and optional timer. Once submitted, results and answer explanations appear according to your instructor''s release settings.', 4, 1),
(5, 'Services', 'How can my business request a software or website development quote?', 'Visit our Services page and submit the Client Enquiry form with your project goals, preferred timeline, and optional reference file. You will immediately receive a unique enquiry reference number and our team will follow up.', 5, 1),
(6, 'General', 'Are TechnoHacks courses and internships beginner friendly?', 'Most foundational programs are designed for beginners and include structured lessons, study notes, assignments, daily quizzes, and mentor feedback to help you build confidence step by step.', 6, 1);

-- Sample Approved Testimonials
INSERT IGNORE INTO `testimonials` (`id`, `author_name`, `author_role`, `company_or_college`, `rating`, `content`, `is_approved`, `is_featured`) VALUES
(1, 'Aarav Deshmukh', 'Full-Stack Web Graduate', 'MIT Academy of Engineering', 5, 'The structured PHP and MySQL curriculum, daily quizzes, and mentor feedback transformed how I build secure web applications. Having attendance, assignments, and materials inside one LMS kept me consistent every week.', 1, 1),
(2, 'Sneha Kulkarni', 'Data Analytics Intern', 'Savitribai Phule Pune University', 5, 'Applying for the internship and tracking my mentor review right inside the portal felt effortless. The hands-on reporting project directly helped me crack my first technical interview.', 1, 1),
(3, 'Rohan Mehta', 'Operations Manager', 'Apex Logistics India', 5, 'TechnoHacks delivered our custom client enquiry and tracking portal on schedule with clean UI and dependable role-based controls. Their communication from quotation to launch was outstanding.', 1, 1);
