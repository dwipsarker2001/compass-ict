-- Phase 4 migration: run ONLY if you already imported an earlier database.sql
USE `compass_ict`;

CREATE TABLE `lesson_progress` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `enrollment_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED NOT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `watched_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
  `completed_at` DATETIME DEFAULT NULL,
  UNIQUE KEY `uk_progress_enrollment_lesson` (`enrollment_id`,`lesson_id`),
  CONSTRAINT `fk_progress_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_progress_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `lessons`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
