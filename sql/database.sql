-- =====================================================================
-- COMPASS ICT WITH KAMRAN SIR — Database Schema (Phase 2)
-- Engine: MySQL 8+ / MariaDB 10.4+   |  Charset: utf8mb4 (Bangla-safe)
-- Import via phpMyAdmin or:  mysql -u root -p < database.sql
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `compass_ict`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `compass_ict`;

-- =====================================================================
-- 1. USERS & ROLES
-- =====================================================================

CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student','admin') NOT NULL DEFAULT 'student',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive','banned') NOT NULL DEFAULT 'active',
  `email_verified_at` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_users_email` (`email`),
  UNIQUE KEY `uk_users_phone` (`phone`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `students` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `academic_level` ENUM('hsc','degree','honours') NOT NULL,
  `institution` VARCHAR(200) DEFAULT NULL,
  `roll_no` VARCHAR(50) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_students_user` (`user_id`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admins` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `designation` VARCHAR(150) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `is_instructor` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_admins_user` (`user_id`),
  CONSTRAINT `fk_admins_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 2. ACADEMIC STRUCTURE
-- =====================================================================

CREATE TABLE `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,        -- HSC / Degree / Honours
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `order_no` INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY `uk_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subjects` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,        -- ICT / English / Bangla
  `slug` VARCHAR(100) NOT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  UNIQUE KEY `uk_subjects_slug` (`slug`),
  KEY `idx_subjects_category` (`category_id`),
  CONSTRAINT `fk_subjects_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 3. COURSES
-- =====================================================================

CREATE TABLE `courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `instructor_id` INT UNSIGNED DEFAULT NULL,   -- FK to admins.id
  `short_description` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `thumbnail` VARCHAR(255) DEFAULT NULL,
  `course_type` ENUM('single','subject_package','academic_package','monthly_subscription') NOT NULL DEFAULT 'single',
  `duration_text` VARCHAR(50) DEFAULT NULL,     -- e.g. "৬ মাস"
  `total_classes` INT UNSIGNED NOT NULL DEFAULT 0,
  `live_classes` INT UNSIGNED NOT NULL DEFAULT 0,
  `recorded_classes` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_exams` INT UNSIGNED NOT NULL DEFAULT 0,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `discount_price` DECIMAL(10,2) DEFAULT NULL,
  `has_live` TINYINT(1) NOT NULL DEFAULT 0,
  `has_recorded` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('draft','published','unpublished') NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_courses_slug` (`slug`),
  KEY `idx_courses_category` (`category_id`),
  KEY `idx_courses_subject` (`subject_id`),
  KEY `idx_courses_instructor` (`instructor_id`),
  KEY `idx_courses_status` (`status`),
  CONSTRAINT `fk_courses_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_courses_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_courses_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- extra academic levels a single course/package also applies to (many-to-many)
CREATE TABLE `course_categories` (
  `course_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`course_id`,`category_id`),
  CONSTRAINT `fk_cc_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cc_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `chapters` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED DEFAULT NULL,   -- lets chapters be reused for the question bank too
  `title` VARCHAR(200) NOT NULL,
  `order_no` INT UNSIGNED NOT NULL DEFAULT 0,
  KEY `idx_chapters_course` (`course_id`),
  KEY `idx_chapters_subject` (`subject_id`),
  CONSTRAINT `fk_chapters_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_chapters_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `topics` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `chapter_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `order_no` INT UNSIGNED NOT NULL DEFAULT 0,
  KEY `idx_topics_chapter` (`chapter_id`),
  CONSTRAINT `fk_topics_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lessons` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `chapter_id` INT UNSIGNED DEFAULT NULL,
  `topic_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(200) NOT NULL,
  `type` ENUM('live','recorded') NOT NULL DEFAULT 'recorded',
  `video_url` VARCHAR(255) DEFAULT NULL,
  `duration_minutes` INT UNSIGNED DEFAULT NULL,
  `is_free_preview` TINYINT(1) NOT NULL DEFAULT 0,
  `order_no` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_lessons_course` (`course_id`),
  KEY `idx_lessons_chapter` (`chapter_id`),
  KEY `idx_lessons_topic` (`topic_id`),
  CONSTRAINT `fk_lessons_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lessons_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lessons_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `materials` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(200) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `file_type` VARCHAR(20) DEFAULT NULL,        -- pdf, image, doc...
  `file_size_kb` INT UNSIGNED DEFAULT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_materials_course` (`course_id`),
  KEY `idx_materials_lesson` (`lesson_id`),
  CONSTRAINT `fk_materials_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_materials_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `lessons`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 4. PACKAGES, SUBSCRIPTIONS & ENROLLMENT
-- =====================================================================

CREATE TABLE `packages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `type` ENUM('subject_package','academic_package','monthly_subscription') NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `discount_price` DECIMAL(10,2) DEFAULT NULL,
  `duration_text` VARCHAR(50) DEFAULT NULL,     -- "/৬ মাস", "/মাস"
  `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `package_courses` (
  `package_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`package_id`,`course_id`),
  CONSTRAINT `fk_pc_package` FOREIGN KEY (`package_id`) REFERENCES `packages`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pc_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `subscriptions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `package_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
  `auto_renew` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_subscriptions_student` (`student_id`),
  KEY `idx_subscriptions_package` (`package_id`),
  CONSTRAINT `fk_subscriptions_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_subscriptions_package` FOREIGN KEY (`package_id`) REFERENCES `packages`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enrollments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `package_id` INT UNSIGNED DEFAULT NULL,
  `enrolled_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expiry_date` DATE DEFAULT NULL,
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `last_activity_at` DATETIME DEFAULT NULL,
  `status` ENUM('active','completed','expired') NOT NULL DEFAULT 'active',
  KEY `idx_enrollments_student` (`student_id`),
  KEY `idx_enrollments_course` (`course_id`),
  CONSTRAINT `fk_enrollments_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollments_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollments_package` FOREIGN KEY (`package_id`) REFERENCES `packages`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lesson_progress` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED NOT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `completed_at` DATETIME DEFAULT NULL,
  `last_viewed_at` DATETIME DEFAULT NULL,
  UNIQUE KEY `uk_progress_student_lesson` (`student_id`,`lesson_id`),
  KEY `idx_progress_lesson` (`lesson_id`),
  CONSTRAINT `fk_progress_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_progress_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `lessons`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 5. QUESTION BANK
-- =====================================================================

CREATE TABLE `questions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `subject_id` INT UNSIGNED NOT NULL,
  `chapter_id` INT UNSIGNED DEFAULT NULL,
  `topic_id` INT UNSIGNED DEFAULT NULL,
  `question_type` ENUM('mcq','cq') NOT NULL DEFAULT 'mcq',
  `question_text` TEXT NOT NULL,
  `explanation` TEXT DEFAULT NULL,
  `difficulty` ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
  `marks` DECIMAL(4,2) NOT NULL DEFAULT 1.00,
  `created_by` INT UNSIGNED DEFAULT NULL,     -- FK to admins.id
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_questions_subject` (`subject_id`),
  KEY `idx_questions_chapter` (`chapter_id`),
  KEY `idx_questions_topic` (`topic_id`),
  KEY `idx_questions_type_diff` (`question_type`,`difficulty`),
  CONSTRAINT `fk_questions_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_questions_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_questions_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_questions_admin` FOREIGN KEY (`created_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- MCQ options (A/B/C/D...) live here so a question can carry 2-6 options
CREATE TABLE `question_options` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `question_id` INT UNSIGNED NOT NULL,
  `option_label` CHAR(1) NOT NULL,          -- A, B, C, D
  `option_text` VARCHAR(500) NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `order_no` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  KEY `idx_options_question` (`question_id`),
  CONSTRAINT `fk_options_question` FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 6. EXAM SYSTEM
-- =====================================================================

CREATE TABLE `exams` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `subject_id` INT UNSIGNED DEFAULT NULL,
  `exam_type` ENUM('topic','chapter','weekly','monthly','model','full_syllabus') NOT NULL,
  `total_marks` DECIMAL(6,2) NOT NULL DEFAULT 0,
  `pass_marks` DECIMAL(6,2) NOT NULL DEFAULT 0,
  `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 30,
  `randomize_questions` TINYINT(1) NOT NULL DEFAULT 1,
  `randomize_options` TINYINT(1) NOT NULL DEFAULT 1,
  `start_time` DATETIME DEFAULT NULL,
  `end_time` DATETIME DEFAULT NULL,
  `is_free` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('draft','published','unpublished') NOT NULL DEFAULT 'draft',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_exams_course` (`course_id`),
  KEY `idx_exams_subject` (`subject_id`),
  KEY `idx_exams_status` (`status`),
  CONSTRAINT `fk_exams_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exams_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_exams_admin` FOREIGN KEY (`created_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exam_questions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `exam_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `marks` DECIMAL(4,2) NOT NULL DEFAULT 1.00,
  `order_no` INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY `uk_examq_exam_question` (`exam_id`,`question_id`),
  KEY `idx_examq_question` (`question_id`),
  CONSTRAINT `fk_examq_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_examq_question` FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `exam_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `started_at` DATETIME NOT NULL,
  `submitted_at` DATETIME DEFAULT NULL,
  `time_taken_seconds` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('in_progress','submitted','auto_submitted') NOT NULL DEFAULT 'in_progress',
  KEY `idx_attempts_exam` (`exam_id`),
  KEY `idx_attempts_student` (`student_id`),
  CONSTRAINT `fk_attempts_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attempts_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `answers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `attempt_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `selected_option_id` INT UNSIGNED DEFAULT NULL,   -- MCQ
  `answer_text` TEXT DEFAULT NULL,                  -- CQ/written
  `is_marked_for_review` TINYINT(1) NOT NULL DEFAULT 0,
  `is_correct` TINYINT(1) DEFAULT NULL,
  `marks_obtained` DECIMAL(4,2) NOT NULL DEFAULT 0,
  `answered_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_answers_attempt_question` (`attempt_id`,`question_id`),
  KEY `idx_answers_question` (`question_id`),
  CONSTRAINT `fk_answers_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `attempts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_answers_question` FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_answers_option` FOREIGN KEY (`selected_option_id`) REFERENCES `question_options`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `results` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `attempt_id` INT UNSIGNED NOT NULL,
  `exam_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `total_marks` DECIMAL(6,2) NOT NULL,
  `obtained_marks` DECIMAL(6,2) NOT NULL,
  `correct_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `wrong_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `skipped_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `accuracy_percent` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `rank_position` INT UNSIGNED DEFAULT NULL,
  `pass_status` ENUM('pass','fail') NOT NULL DEFAULT 'fail',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_results_attempt` (`attempt_id`),
  KEY `idx_results_exam` (`exam_id`),
  KEY `idx_results_student` (`student_id`),
  CONSTRAINT `fk_results_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `attempts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_results_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_results_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 7. PAYMENTS
-- =====================================================================

CREATE TABLE `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,         -- set for single-course purchases
  `enrollment_id` INT UNSIGNED DEFAULT NULL,
  `package_id` INT UNSIGNED DEFAULT NULL,
  `subscription_id` INT UNSIGNED DEFAULT NULL,
  `amount` DECIMAL(10,2) NOT NULL,               -- always computed server-side from the DB price
  `method` ENUM('bkash','nagad','card') NOT NULL,
  `transaction_id` VARCHAR(100) NOT NULL,        -- the TrxID the student reports; verified by an admin
  `status` ENUM('pending','verified','failed') NOT NULL DEFAULT 'pending',
  `rejection_note` VARCHAR(255) DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `paid_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_payments_txn` (`transaction_id`),
  KEY `idx_payments_student` (`student_id`),
  KEY `idx_payments_status` (`status`),
  KEY `idx_payments_course` (`course_id`),
  CONSTRAINT `fk_payments_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_package` FOREIGN KEY (`package_id`) REFERENCES `packages`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 8. REVIEWS, NOTICES, FAQ, CERTIFICATES, NOTIFICATIONS, SETTINGS
-- =====================================================================

CREATE TABLE `reviews` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,        -- 1-5
  `review_text` TEXT DEFAULT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_reviews_course` (`course_id`),
  KEY `idx_reviews_status` (`status`),
  CONSTRAINT `fk_reviews_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `category` ENUM('admission','exam','course','routine','result','general') NOT NULL DEFAULT 'general',
  `publish_date` DATE NOT NULL,
  `status` ENUM('published','draft') NOT NULL DEFAULT 'published',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_notices_status_date` (`status`,`publish_date`),
  CONSTRAINT `fk_notices_admin` FOREIGN KEY (`created_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `faqs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `question` VARCHAR(255) NOT NULL,
  `answer` TEXT NOT NULL,
  `order_no` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `certificates` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `certificate_code` VARCHAR(40) NOT NULL,
  `issued_date` DATE NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_certificates_code` (`certificate_code`),
  KEY `idx_certificates_student` (`student_id`),
  KEY `idx_certificates_course` (`course_id`),
  CONSTRAINT `fk_certificates_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_certificates_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- public /certificate/verify.php?id=XXXX lookup log
CREATE TABLE `certificate_verifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `certificate_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `verified_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_cv_certificate` (`certificate_id`),
  CONSTRAINT `fk_cv_certificate` FOREIGN KEY (`certificate_id`) REFERENCES `certificates`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `message` VARCHAR(500) DEFAULT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_notifications_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  UNIQUE KEY `uk_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Login throttling (Phase 3): failed/successful sign-in attempts per email + IP
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_la_pair` (`email`,`ip_address`,`attempted_at`),
  KEY `idx_la_ip` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password reset tokens (Phase 11): only a SHA-256 hash of the token is stored; tokens expire and are single-use
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_reset_token` (`token_hash`),
  KEY `idx_reset_user` (`user_id`,`created_at`),
  KEY `idx_reset_ip` (`ip_address`,`created_at`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages sent through the public Contact form (Phase 11)
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(200) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `status` ENUM('new','read') NOT NULL DEFAULT 'new',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_contact_status` (`status`,`created_at`),
  KEY `idx_contact_ip` (`ip_address`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 9. SEED DATA — matches the Phase 1 sample content already on the site
-- =====================================================================

-- Admin (Kamran Sir) + a demo student
-- password for BOTH demo accounts is: Password123
-- hash below is password_hash('Password123', PASSWORD_DEFAULT)
INSERT INTO `users` (`id`,`full_name`,`email`,`phone`,`password_hash`,`role`) VALUES
(1,'Md. Kamran Ahmad','kamran@compassict.com','01700000000','$2y$10$EvBFFGsxZYtjbf/.RW4feuahk30bmRcD2wzrFfnIcrBKGx625nXsm','admin'),
(2,'Rifat Hasan','rifat@student.com','01800000000','$2y$10$EvBFFGsxZYtjbf/.RW4feuahk30bmRcD2wzrFfnIcrBKGx625nXsm','student');

INSERT INTO `admins` (`user_id`,`designation`,`bio`,`is_instructor`) VALUES
(1,'Instructor – Computer Science & Technology','Compass ICT with Kamran Sir-এর ইন্সট্রাক্টর।',1);

INSERT INTO `students` (`user_id`,`academic_level`,`institution`) VALUES
(2,'hsc','Govt. City College, Sylhet');

-- Categories
INSERT INTO `categories` (`id`,`name`,`slug`,`description`,`order_no`) VALUES
(1,'HSC','hsc','বোর্ড পরীক্ষা ও ভর্তি প্রস্তুতি',1),
(2,'Degree','degree','ডিগ্রি পাস কোর্স প্রস্তুতি',2),
(3,'Honours','honours','অনার্স বিষয়ভিত্তিক প্রস্তুতি',3);

-- Subjects
INSERT INTO `subjects` (`id`,`name`,`slug`,`category_id`) VALUES
(1,'ICT','ict',NULL),
(2,'English','english',NULL),
(3,'Bangla','bangla',NULL);

-- Courses (mirrors pages/courses.php sample rows)
INSERT INTO `courses`
(`id`,`title`,`slug`,`category_id`,`subject_id`,`instructor_id`,`short_description`,`course_type`,`duration_text`,`total_classes`,`live_classes`,`recorded_classes`,`total_exams`,`price`,`discount_price`,`has_live`,`has_recorded`,`status`) VALUES
(1,'HSC ICT ফুল কোর্স','hsc-ict-full-course',1,1,1,'লাইভ ক্লাস, প্র্যাকটিস এক্সাম ও প্রশ্ন ব্যাংকসহ সম্পূর্ণ প্যাকেজ','single','৬ মাস',80,50,30,35,4000.00,2499.00,1,1,'published'),
(2,'HSC English 1st & 2nd Paper','hsc-english-1st-2nd-paper',1,2,1,'রেকর্ডেড লেকচার ও নিয়মিত মডেল টেস্ট','single','৫ মাস',60,0,60,24,3200.00,1999.00,0,1,'published'),
(3,'HSC বাংলা ১ম ও ২য় পত্র','hsc-bangla-1st-2nd-paper',1,3,1,'সাহিত্য ও ব্যাকরণ বিশ্লেষণসহ সম্পূর্ণ কোর্স','single','৫ মাস',55,35,20,20,2800.00,1799.00,1,1,'published'),
(4,'HSC ICT + English কম্বো প্যাকেজ','hsc-ict-english-combo',1,1,1,'দুই বিষয়ের সমন্বিত কোর্স, সাশ্রয়ী মূল্যে','subject_package','৬ মাস',140,80,60,59,6500.00,3999.00,1,1,'published'),
(5,'Degree প্রোগ্রামিং ভাষা (ICT)','degree-programming-ict',2,1,1,'ডিগ্রি পর্যায়ের প্রোগ্রামিং বেসিক থেকে অ্যাডভান্সড','single','৪ মাস',45,0,45,18,2300.00,1499.00,0,1,'published'),
(6,'Degree Compulsory English','degree-compulsory-english',2,2,1,'ডিগ্রি আবশ্যিক ইংরেজি প্রস্তুতি','single','৩ মাস',36,0,36,14,2000.00,1299.00,0,1,'published'),
(7,'Honours কম্পিউটার সায়েন্স বেসিক','honours-cs-basic',3,1,1,'অনার্স ১ম বর্ষের কম্পিউটার সায়েন্স মৌলিক ধারণা','single','৬ মাস',70,45,25,30,4500.00,2999.00,1,1,'published'),
(8,'Honours বাংলা সাহিত্য পরিচিতি','honours-bangla-literature',3,3,1,'অনার্স বাংলা সাহিত্যের সংক্ষিপ্ত ও পূর্ণাঙ্গ বিশ্লেষণ','single','৫ মাস',50,0,50,22,3400.00,2199.00,0,1,'published'),
(9,'HSC ICT মডেল টেস্ট ব্যাচ','hsc-ict-model-test-batch',1,1,1,'শুধুমাত্র মডেল টেস্ট ও প্রশ্ন সমাধানভিত্তিক ব্যাচ','single','২ মাস',20,20,0,40,1500.00,999.00,1,0,'published');

-- Chapters + topics for HSC ICT (subject_id=1) used by both the course and the question bank
INSERT INTO `chapters` (`id`,`course_id`,`subject_id`,`title`,`order_no`) VALUES
(1,1,1,'অধ্যায় ১: তথ্য ও যোগাযোগ প্রযুক্তি',1),
(2,1,1,'অধ্যায় ২: কমিউনিকেশন সিস্টেম ও নেটওয়ার্কিং',2),
(3,1,1,'অধ্যায় ৩: সংখ্যা পদ্ধতি ও ডিজিটাল ডিভাইস',3),
(4,1,1,'অধ্যায় ৫: প্রোগ্রামিং ভাষা',4);

INSERT INTO `topics` (`id`,`chapter_id`,`title`,`order_no`) VALUES
(1,1,'বিশ্ব গ্রাম ও ডিজিটাল বাংলাদেশ',1),
(2,1,'তথ্য প্রযুক্তির ব্যবহার',2),
(3,2,'নেটওয়ার্ক টপোলজি',1),
(4,2,'ওয়্যারলেস যোগাযোগ',2),
(5,3,'বাইনারি, অক্টাল, হেক্সাডেসিমেল',1),
(6,4,'সি প্রোগ্রামিং বেসিক',1);

-- Sample lessons
INSERT INTO `lessons` (`course_id`,`chapter_id`,`topic_id`,`title`,`type`,`duration_minutes`,`is_free_preview`,`order_no`) VALUES
(1,1,1,'বিশ্ব গ্রাম ধারণা ও উদাহরণ','recorded',35,1,1),
(1,1,2,'তথ্য প্রযুক্তির ব্যবহারিক দিক','live',40,0,2),
(1,2,3,'নেটওয়ার্ক টপোলজি বিস্তারিত','recorded',45,0,3),
(1,4,6,'সি প্রোগ্রামিং: ভ্যারিয়েবল ও ডেটা টাইপ','live',50,0,4);

-- Packages (mirrors homepage package cards)
INSERT INTO `packages` (`id`,`name`,`type`,`description`,`price`,`discount_price`,`duration_text`,`is_popular`) VALUES
(1,'Single Subject','subject_package','একটি নির্দিষ্ট বিষয়ে সম্পূর্ণ প্রস্তুতি',1999.00,NULL,'/কোর্স',0),
(2,'Complete Academic Package','academic_package','একাডেমিক লেভেলের সবকয়টি বিষয় একসাথে',6500.00,5499.00,'/৬ মাস',1),
(3,'Monthly Subscription','monthly_subscription','প্রতি মাসে নবায়নযোগ্য সাবস্ক্রিপশন',999.00,NULL,'/মাস',0);

INSERT INTO `package_courses` (`package_id`,`course_id`) VALUES
(2,1),(2,2),(2,3);

-- Sample questions (HSC ICT, chapter 1) with options
INSERT INTO `questions` (`id`,`subject_id`,`chapter_id`,`topic_id`,`question_type`,`question_text`,`explanation`,`difficulty`,`marks`,`created_by`) VALUES
(1,1,1,1,'mcq','বিশ্ব গ্রাম ধারণাটি কার সাথে সম্পর্কিত?','মার্শাল ম্যাকলুহান সর্বপ্রথম \"Global Village\" ধারণাটি প্রবর্তন করেন।','easy',1.00,1),
(2,1,1,2,'mcq','তথ্য ও যোগাযোগ প্রযুক্তির (ICT) মূল উপাদান কয়টি?','ICT-এর মূল উপাদান তিনটি: হার্ডওয়্যার, সফটওয়্যার ও ডেটা কমিউনিকেশন।','medium',1.00,1),
(3,1,3,5,'mcq','(101101)২ এর দশমিক মান কত?','বাইনারি থেকে দশমিকে রূপান্তর করলে মান হয় ৪৫।','hard',1.00,1);

INSERT INTO `question_options` (`question_id`,`option_label`,`option_text`,`is_correct`,`order_no`) VALUES
(1,'A','মার্শাল ম্যাকলুহান',1,1),
(1,'B','বিল গেটস',0,2),
(1,'C','টিম বার্নার্স লি',0,3),
(1,'D','স্টিভ জবস',0,4),
(2,'A','দুইটি',0,1),
(2,'B','তিনটি',1,2),
(2,'C','চারটি',0,3),
(2,'D','পাঁচটি',0,4),
(3,'A','৪৩',0,1),
(3,'B','৪৪',0,2),
(3,'C','৪৫',1,3),
(3,'D','৪৬',0,4);

-- Sample exam built from the questions above
INSERT INTO `exams` (`id`,`title`,`course_id`,`subject_id`,`exam_type`,`total_marks`,`pass_marks`,`duration_minutes`,`is_free`,`status`,`created_by`) VALUES
(1,'HSC ICT — অধ্যায় ১ টপিক টেস্ট',1,1,'topic',3.00,1.50,15,1,'published',1);

INSERT INTO `exam_questions` (`exam_id`,`question_id`,`marks`,`order_no`) VALUES
(1,1,1.00,1),(1,2,1.00,2),(1,3,1.00,3);

-- More questions for a richer question bank (Phase 5)
INSERT INTO `questions` (`id`,`subject_id`,`chapter_id`,`topic_id`,`question_type`,`question_text`,`explanation`,`difficulty`,`marks`,`created_by`) VALUES
(4,1,2,3,'mcq','নিচের কোনটি নেটওয়ার্ক টপোলজি নয়?','Star, Ring, Bus, Mesh — এগুলো টপোলজি; RAM কোনো টপোলজি নয়।','easy',1.00,1),
(5,1,2,4,'mcq','ওয়াই-ফাই কোন ধরনের যোগাযোগ মাধ্যম?','ওয়াই-ফাই একটি ওয়্যারলেস (তারবিহীন) যোগাযোগ মাধ্যম।','easy',1.00,1),
(6,1,4,6,'mcq','C প্রোগ্রামিং-এ একটি লাইন শেষ করতে কোন চিহ্ন ব্যবহার হয়?','C ভাষায় প্রতিটি স্টেটমেন্ট সেমিকোলন (;) দিয়ে শেষ করতে হয়।','easy',1.00,1),
(7,1,4,6,'mcq','int, float, char — এগুলো কী নির্দেশ করে?','এগুলো C ভাষার ডেটা টাইপ, যা ভ্যারিয়েবলের ধরন নির্ধারণ করে।','medium',1.00,1),
(8,1,3,5,'cq','বাইনারি সংখ্যা পদ্ধতি ব্যাখ্যা করো এবং (১১০১)₂ কে দশমিকে রূপান্তর করো।','বাইনারি সংখ্যা পদ্ধতিতে মাত্র দুটি অঙ্ক থাকে— ০ এবং ১। (১১০১)₂ = ৮+৪+০+১ = ১৩।','medium',5.00,1),
(9,1,1,2,'mcq','ই-লার্নিং এর মূল সুবিধা কোনটি?','ই-লার্নিং-এ সময় ও স্থান নির্বিশেষে শেখার সুযোগ পাওয়া যায়, যা এর প্রধান সুবিধা।','easy',1.00,1);

INSERT INTO `question_options` (`question_id`,`option_label`,`option_text`,`is_correct`,`order_no`) VALUES
(4,'A','Star',0,1),(4,'B','RAM',1,2),(4,'C','Ring',0,3),(4,'D','Mesh',0,4),
(5,'A','ওয়্যারড',0,1),(5,'B','ওয়্যারলেস',1,2),(5,'C','অপটিক্যাল',0,3),(5,'D','কোনোটিই নয়',0,4),
(6,'A','কমা (,)',0,1),(6,'B','সেমিকোলন (;)',1,2),(6,'C','কোলন (:)',0,3),(6,'D','ড্যাশ (-)',0,4),
(7,'A','ফাংশনের নাম',0,1),(7,'B','ডেটা টাইপ',1,2),(7,'C','লুপের ধরন',0,3),(7,'D','অপারেটর',0,4),
(9,'A','যেকোনো সময়-স্থান থেকে শেখা যায়',1,1),(9,'B','খরচ বেশি',0,2),(9,'C','ইন্টারনেট লাগে না',0,3),(9,'D','শিক্ষকের প্রয়োজন নেই',0,4);

-- More exams covering different exam types (Phase 5)
INSERT INTO `exams` (`id`,`title`,`course_id`,`subject_id`,`exam_type`,`total_marks`,`pass_marks`,`duration_minutes`,`randomize_questions`,`randomize_options`,`is_free`,`status`,`created_by`) VALUES
(2,'HSC ICT অধ্যায় ২ — চ্যাপ্টার টেস্ট',1,1,'chapter',5.00,2.00,20,1,1,0,'published',1),
(3,'HSC ICT মডেল টেস্ট ০১ (ফ্রি)',NULL,1,'model',7.00,3.00,25,1,1,1,'published',1);

INSERT INTO `exam_questions` (`exam_id`,`question_id`,`marks`,`order_no`) VALUES
(2,4,1.00,1),(2,5,1.00,2),(2,8,3.00,3),
(3,1,1.00,1),(3,2,1.00,2),(3,3,1.00,3),(3,6,1.00,4),(3,7,1.00,5),(3,9,2.00,6);

-- Demo completed attempt history for the seed student (student_id = 1 / Rifat Hasan)
-- so dashboard, results and analytics have real data right after import.
-- (question_options ids below are the actual auto-increment ids from the inserts
--  above: q1 options = 1-4, q2 = 5-8, q3 = 9-12, q4 = 13-16, q5 = 17-20.)
INSERT INTO `attempts` (`id`,`exam_id`,`student_id`,`started_at`,`submitted_at`,`time_taken_seconds`,`status`) VALUES
(1,1,1,'2026-09-18 20:00:00','2026-09-18 20:11:00',660,'submitted'),
(2,2,1,'2026-09-24 21:00:00','2026-09-24 21:16:00',960,'submitted');

INSERT INTO `answers` (`attempt_id`,`question_id`,`selected_option_id`,`is_correct`,`marks_obtained`) VALUES
(1,1,1,1,1.00),   -- Q1: chose option A (id 1) = correct
(1,2,5,0,0.00),   -- Q2: chose option A (id 5) = wrong (correct is id 6)
(1,3,11,1,1.00);  -- Q3: chose option C (id 11) = correct

INSERT INTO `answers` (`attempt_id`,`question_id`,`selected_option_id`,`is_correct`,`marks_obtained`) VALUES
(2,4,NULL,NULL,0.00),  -- Q4: skipped
(2,5,18,1,1.00);       -- Q5: chose option B (id 18) = correct
INSERT INTO `answers` (`attempt_id`,`question_id`,`answer_text`,`marks_obtained`) VALUES
(2,8,'বাইনারি সংখ্যা পদ্ধতিতে ০ ও ১ ব্যবহৃত হয়; (১১০১)২ = ১৩।',0.00);  -- Q8 (CQ): pending manual grading

INSERT INTO `results` (`attempt_id`,`exam_id`,`student_id`,`total_marks`,`obtained_marks`,`correct_count`,`wrong_count`,`skipped_count`,`accuracy_percent`,`rank_position`,`pass_status`) VALUES
(1,1,1,3.00,2.00,2,1,0,66.67,1,'pass'),
(2,2,1,5.00,1.00,1,0,1,100.00,1,'fail');

-- Notices (mirrors homepage notice list)
INSERT INTO `notices` (`title`,`description`,`category`,`publish_date`,`created_by`) VALUES
('HSC ২০২৬ ব্যাচের ভর্তি কার্যক্রম শুরু হয়েছে','নতুন ব্যাচে সীমিত আসন, আজই এনরোল করুন।','admission','2026-09-20',1),
('সাপ্তাহিক মডেল টেস্ট — এই শুক্রবার রাত ৯টায়','সকল এনরোলড শিক্ষার্থীর জন্য বাধ্যতামূলক।','exam','2026-09-18',1),
('অক্টোবর মাসের নতুন ক্লাস রুটিন প্রকাশিত','ড্যাশবোর্ড থেকে রুটিন দেখে নিন।','routine','2026-09-15',1);

-- FAQs (mirrors homepage FAQ section)
INSERT INTO `faqs` (`question`,`answer`,`order_no`) VALUES
('কীভাবে এনরোল করব?','কোর্স পেজে গিয়ে পছন্দের কোর্স নির্বাচন করে \"Enroll Now\" বাটনে ক্লিক করে পেমেন্ট সম্পন্ন করলেই এনরোলমেন্ট সম্পূর্ণ হবে।',1),
('ক্লাসগুলো কি লাইভ নাকি রেকর্ডেড?','প্রতিটি কোর্সে নির্ধারিত সময়ে লাইভ ক্লাস হয় এবং ক্লাস শেষে তা রেকর্ডেড আকারে আপলোড করা হয়।',2),
('পরীক্ষা কীভাবে দেব?','ড্যাশবোর্ডের \"আমার পরীক্ষা\" থেকে নির্ধারিত সময়ে এক্সাম শুরু করা যাবে।',3),
('কতদিন কোর্স অ্যাক্সেস পাব?','প্রতিটি কোর্সের নির্দিষ্ট মেয়াদ কোর্স পেজে উল্লেখ থাকে।',4),
('রেকর্ডেড ক্লাস কি পরে দেখা যাবে?','হ্যাঁ, কোর্সের মেয়াদ থাকা অবস্থায় যেকোনো সময় দেখা যাবে।',5);

-- Demo enrollment + progress for the sample student (id=1 in students table)
INSERT INTO `enrollments` (`id`,`student_id`,`course_id`,`expiry_date`,`progress_percent`,`status`) VALUES
(1,1,1,'2027-03-20',65,'active');

-- More lessons for course 1 (HSC ICT) so the curriculum/course-view has real content
INSERT INTO `lessons` (`course_id`,`chapter_id`,`topic_id`,`title`,`type`,`duration_minutes`,`is_free_preview`,`order_no`) VALUES
(1,3,5,'সংখ্যা পদ্ধতি — বাইনারি থেকে হেক্সাডেসিমেল রূপান্তর','recorded',42,0,5),
(1,3,5,'ডিজিটাল ডিভাইস ও লজিক গেইট পরিচিতি','live',55,0,6);

-- Lessons for a couple of other published courses, so they are not empty shells
INSERT INTO `lessons` (`course_id`,`title`,`type`,`duration_minutes`,`is_free_preview`,`order_no`) VALUES
(2,'Parts of Speech — পরিচিতি ক্লাস (ফ্রি)','recorded',30,1,1),
(2,'Tense চেনার সহজ কৌশল','recorded',38,0,2),
(3,'বাংলা ১ম পত্র — গদ্য অংশ পরিচিতি (ফ্রি)','recorded',32,1,1);

-- Sample materials
INSERT INTO `materials` (`course_id`,`lesson_id`,`title`,`file_path`,`file_type`,`file_size_kb`) VALUES
(1,1,'অধ্যায় ১ — লেকচার শিট (PDF)','uploads/materials/hsc-ict-ch1-sheet.pdf','pdf',820),
(1,3,'নেটওয়ার্ক টপোলজি — সংক্ষিপ্ত নোট','uploads/materials/hsc-ict-ch2-notes.pdf','pdf',540),
(2,NULL,'HSC English — Grammar চিট শিট','uploads/materials/hsc-english-grammar-cheatsheet.pdf','pdf',410);

-- A second demo enrollment so student/courses.php shows more than one card
INSERT INTO `enrollments` (`student_id`,`course_id`,`expiry_date`,`progress_percent`,`status`,`last_activity_at`) VALUES
(1,2,'2027-03-20',20,'active','2026-09-26 19:00:00');

INSERT IGNORE INTO `settings` (`setting_key`,`setting_value`) VALUES
('facebook_url',''),
('youtube_url',''),
('telegram_url','');  -- full https:// links; empty = icon hidden in the footer

INSERT IGNORE INTO `settings` (`setting_key`,`setting_value`) VALUES
('instructor_bio',''),
('instructor_experience_years','');   -- fill in Admin → Settings; empty = hidden

-- Phase 8 demo data: one completed course (with certificate), reviews, a notification
UPDATE `enrollments` SET `progress_percent`=100, `status`='completed' WHERE `student_id`=1 AND `course_id`=2;
INSERT INTO `certificates` (`student_id`,`course_id`,`certificate_code`,`issued_date`) VALUES
(1,2,'CICT-2026-DEMO0001','2026-09-26');
INSERT INTO `reviews` (`student_id`,`course_id`,`rating`,`review_text`,`status`) VALUES
(1,2,5,'Grammar-এর ক্লাসগুলো খুব গোছানো, প্রতিটি টপিকের পর প্র্যাকটিস টেস্ট দেওয়ায় আত্মবিশ্বাস বেড়েছে।','approved'),
(1,1,4,'লাইভ ক্লাসে প্রশ্ন করলে সরাসরি উত্তর পাওয়া যায়, রেকর্ডিংও কাজে লাগে।','pending');
INSERT INTO `notifications` (`user_id`,`title`,`message`,`link`) VALUES
(2,'কোর্স সম্পন্ন — সার্টিফিকেট প্রস্তুত!','HSC English 1st & 2nd Paper','student/certificates.php');

-- Settings (site-wide key/value config)
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES
('site_name','Compass ICT with Kamran Sir'),
('site_tagline','আপনার শেখার সঠিক দিকনির্দেশনা'),
('contact_email','info@compassict.com'),
('contact_phone','01700000000'),
('bkash_number','01XXXXXXXXX'),
('nagad_number','01XXXXXXXXX'),
('payment_note','টাকা পাঠানোর পর প্রাপ্ত Transaction ID (TrxID) নিচে লিখুন। আমরা যাচাই করে সাধারণত কয়েক ঘণ্টার মধ্যে কোর্স চালু করে দিই।');
