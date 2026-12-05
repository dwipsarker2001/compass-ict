-- Phase 12 migration (REQUIRED if you imported any earlier database.sql):
-- the old lesson_progress table had different columns (enrollment_id) than the code uses (student_id),
-- so no lesson progress could ever be saved and the table is empty. It is safe to recreate.
USE `compass_ict`;

DROP TABLE IF EXISTS `lesson_progress`;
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
